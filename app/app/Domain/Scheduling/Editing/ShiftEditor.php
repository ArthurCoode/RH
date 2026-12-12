<?php

namespace App\Domain\Scheduling\Editing;

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Scheduling\Compliance\ComplianceReport;
use App\Domain\Scheduling\Compliance\ScheduleValidator;
use App\Domain\Scheduling\Compliance\UnitInputs;
use App\Domain\Scheduling\Compliance\WeekRules;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Enums\ShiftSource;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\ScheduleActionRefused;
use App\Support\BrazilianFormat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Edição manual da escala (F4-E2/E3):
 *
 * - preview(): o que a mudança quebraria, antes de gravar (o painel mostra na hora);
 * - apply(): grava numa transação, travando a escala; devolve como era antes (desfazer);
 * - riskyTargets(): ao arrastar, quais células quebrariam regra se o turno caísse ali.
 *
 * Todo turno mexido pelo gestor vira "manual" e fica travado: gerar de novo não o muda.
 * Mexer numa escala publicada a devolve a rascunho; a versão publicada continua valendo.
 */
final readonly class ShiftEditor
{
    private const int MIN_SHIFT_MINUTES = 30;

    public function __construct(
        private CurrentRuleSet $currentRuleSet,
        private ScheduleValidator $validator,
    ) {}

    public function context(Unit $unit, CarbonImmutable $weekStart, ?Schedule $schedule = null): WeekContext
    {
        $schedule ??= Schedule::query()
            ->where('unit_id', $unit->id)
            ->whereDate('week_start', $weekStart->toDateString())
            ->first();

        $shifts = [];
        if ($schedule !== null) {
            foreach (Shift::query()->where('schedule_id', $schedule->id)->get() as $shift) {
                $shifts[WeekContext::key($shift->employee_id, $shift->date->dayOfWeekIso)] = [
                    'start' => $shift->start_minute,
                    'end' => $shift->end_minute,
                    'break' => $shift->break_minutes,
                    'source' => $shift->source->value,
                    'pinned' => $shift->pinned,
                ];
            }
        }

        $ruleSet = $this->currentRuleSet->for($unit->company_id, $weekStart);

        return new WeekContext(
            $unit,
            $weekStart,
            $schedule,
            $ruleSet,
            WeekRules::fromRuleSet($ruleSet),
            BreakCalculator::for($ruleSet),
            UnitInputs::staff($unit->id, $weekStart),
            UnitInputs::demands($unit->id),
            $shifts,
            Employee::query()->active()->where('unit_id', $unit->id)->orderBy('name')->pluck('name', 'id')->all(),
        );
    }

    /**
     * @throws ScheduleActionRefused
     */
    public function preview(WeekContext $context, ShiftChange $change, bool $withGaps = false): EditPreview
    {
        [$changes, $swappedWith] = $this->resolve($context, $change);

        $previous = [];
        foreach (array_keys($changes) as $key) {
            $previous[$key] = $context->shifts[$key] ?? null;
        }

        return new EditPreview(
            $changes,
            $previous,
            $this->report($context, [], $withGaps),
            $this->report($context, $changes, $withGaps),
            $swappedWith,
        );
    }

    /**
     * Grava a mudança. A conferência é refeita aqui, com a escala travada: o que vale é o
     * estado do banco na hora de gravar, não o da tela.
     *
     * @throws ScheduleActionRefused
     */
    public function apply(Unit $unit, CarbonImmutable $weekStart, ShiftChange $change): EditPreview
    {
        return DB::transaction(function () use ($unit, $weekStart, $change): EditPreview {
            $schedule = Schedule::query()->firstOrCreate(
                ['unit_id' => $unit->id, 'week_start' => $weekStart->toDateString()],
                ['status' => ScheduleStatus::Draft],
            );
            $schedule = Schedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($schedule->runs()->where('status', RunStatus::Running->value)->exists()) {
                throw new ScheduleActionRefused('A escala está sendo gerada. Espere terminar para editar.');
            }

            $context = $this->context($unit, $weekStart, $schedule);
            $preview = $this->preview($context, $change);

            foreach ($preview->changes as $key => $value) {
                [$employeeId, $weekday] = WeekContext::split($key);
                $date = $weekStart->addDays($weekday - 1)->toDateString();

                Shift::query()->where('schedule_id', $schedule->id)->where('employee_id', $employeeId)->whereDate('date', $date)->delete();

                if ($value !== null) {
                    Shift::query()->create([
                        'schedule_id' => $schedule->id,
                        'employee_id' => $employeeId,
                        'date' => $date,
                        'start_minute' => $value['start'],
                        'end_minute' => $value['end'],
                        'break_minutes' => $value['break'],
                        'source' => ShiftSource::from($value['source']),
                        'pinned' => $value['pinned'],
                    ]);
                }
            }

            $schedule->forceFill([
                'status' => ScheduleStatus::Draft,
                'rule_set_id' => $schedule->rule_set_id ?? ($context->ruleSet->exists ? $context->ruleSet->id : null),
            ])->save();

            return $preview;
        });
    }

    /**
     * Células em que soltar o turno de fromEmployee/fromWeekday quebraria regra obrigatória.
     *
     * @return list<string> "pessoa-dia"
     */
    public function riskyTargets(WeekContext $context, int $fromEmployeeId, int $fromWeekday): array
    {
        if (! isset($context->shifts[WeekContext::key($fromEmployeeId, $fromWeekday)])) {
            return [];
        }

        $before = $this->report($context, [], false);
        $risky = [];

        foreach (array_keys($context->activeNames) as $employeeId) {
            for ($weekday = 1; $weekday <= 7; $weekday++) {
                if ($employeeId === $fromEmployeeId && $weekday === $fromWeekday) {
                    continue;
                }

                [$changes] = $this->resolve($context, ShiftChange::move($fromEmployeeId, $fromWeekday, $employeeId, $weekday));
                $preview = new EditPreview($changes, [], $before, $this->report($context, $changes, false));

                if ($preview->breaksRules()) {
                    $risky[] = WeekContext::key($employeeId, $weekday);
                }
            }
        }

        return $risky;
    }

    /**
     * Turno novo com o intervalo das regras, para um horário digitado.
     *
     * @return array{start: int, end: int, break: int, source: string, pinned: bool}
     */
    public function manualShift(WeekContext $context, int $start, int $end): array
    {
        return [
            'start' => $start,
            'end' => $end,
            'break' => $context->breaks->breakForSpan($end - $start),
            'source' => ShiftSource::Manual->value,
            'pinned' => true,
        ];
    }

    /**
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $changes
     */
    private function report(WeekContext $context, array $changes, bool $withGaps): ComplianceReport
    {
        return $this->validator->validate($context->rules, $context->staff, $context->demands, $context->plannedWith($changes), $withGaps);
    }

    /**
     * Traduz a mudança em "pessoa-dia → turno novo".
     *
     * @return array{0: array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>, 1: int|null}
     *
     * @throws ScheduleActionRefused
     */
    private function resolve(WeekContext $context, ShiftChange $change): array
    {
        if ($change->kind === ShiftChange::RESTORE) {
            foreach ($change->snapshot as $key => $value) {
                [$employeeId, $weekday] = WeekContext::split($key);
                $this->assertDay($weekday);
                if (! Employee::query()->whereKey($employeeId)->where('unit_id', $context->unit->id)->exists()) {
                    throw new ScheduleActionRefused('Não foi possível desfazer: a pessoa não está mais nesta unidade.');
                }
            }

            return [$change->snapshot, null];
        }

        $this->assertActive($context, $change->employeeId);
        $this->assertDay($change->weekday);
        $target = WeekContext::key($change->employeeId, $change->weekday);

        if ($change->kind === ShiftChange::REMOVE) {
            if (! isset($context->shifts[$target])) {
                throw new ScheduleActionRefused('Esse dia já é folga.');
            }

            return [[$target => null], null];
        }

        $from = $change->fromEmployeeId !== null && $change->fromWeekday !== null
            ? WeekContext::key($change->fromEmployeeId, $change->fromWeekday)
            : null;

        if ($change->kind === ShiftChange::MOVE) {
            if ($from === null || ! isset($context->shifts[$from])) {
                throw new ScheduleActionRefused('Esse turno não existe mais. Atualize a página.');
            }
            $start = $context->shifts[$from]['start'];
            $end = $context->shifts[$from]['end'];
        } else {
            $start = $change->start;
            $end = $change->end;
            if ($from !== null && ! isset($context->shifts[$from])) {
                throw new ScheduleActionRefused('Esse turno não existe mais. Atualize a página.');
            }
        }

        $this->assertTimes($start, $end);

        $changes = [];
        $swappedWith = null;

        if ($from !== null && $from !== $target) {
            $changes[$from] = null;

            // O destino já tinha turno: os dois trocam de lugar.
            if (isset($context->shifts[$target])) {
                $displaced = $context->shifts[$target];
                $changes[$from] = ['source' => ShiftSource::Manual->value, 'pinned' => true] + $displaced;
                $swappedWith = $change->employeeId;
            }
        }

        $changes[$target] = $this->manualShift($context, $start, $end);

        return [$changes, $swappedWith];
    }

    private function assertActive(WeekContext $context, int $employeeId): void
    {
        if (! isset($context->activeNames[$employeeId])) {
            throw new ScheduleActionRefused('Escolha uma pessoa ativa desta unidade.');
        }
    }

    private function assertDay(int $weekday): void
    {
        if ($weekday < 1 || $weekday > 7) {
            throw new ScheduleActionRefused('Escolha um dia da semana.');
        }
    }

    private function assertTimes(int $start, int $end): void
    {
        if ($start < 0 || $end > 24 * 60 || $start >= $end) {
            throw new ScheduleActionRefused('O fim precisa ser depois do início. Turnos que passam da meia-noite ainda não são aceitos.');
        }

        if ($end - $start < self::MIN_SHIFT_MINUTES) {
            throw new ScheduleActionRefused('O turno precisa ter pelo menos '.BrazilianFormat::duration(self::MIN_SHIFT_MINUTES).'.');
        }
    }
}

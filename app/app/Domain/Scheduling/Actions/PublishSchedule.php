<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Scheduling\Compliance\ScheduleValidator;
use App\Domain\Scheduling\Compliance\UnitInputs;
use App\Domain\Scheduling\Compliance\WeekRules;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleVersion;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\ScheduleActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Publica a escala (F4-E5): grava uma versão congelada dos turnos.
 *
 * Só publica sem regra obrigatória quebrada. A conferência é refeita aqui, com a escala
 * travada (não vale o que a tela mostrava). Faltar gente não impede: é decisão do gestor.
 * O hash (SHA-256 do conteúdo) permite provar depois que a versão não foi alterada.
 */
final readonly class PublishSchedule
{
    public function __construct(
        private CurrentRuleSet $currentRuleSet,
        private ScheduleValidator $validator,
    ) {}

    /**
     * @throws ScheduleActionRefused
     */
    public function handle(Schedule $schedule, ?User $publishedBy): ScheduleVersion
    {
        return DB::transaction(function () use ($schedule, $publishedBy): ScheduleVersion {
            $schedule = Schedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($schedule->runs()->where('status', RunStatus::Running->value)->exists()) {
                throw new ScheduleActionRefused('A escala está sendo gerada. Espere terminar para publicar.');
            }

            if ($schedule->status === ScheduleStatus::Published) {
                throw new ScheduleActionRefused('Esta versão já está publicada.');
            }

            $shifts = Shift::query()->where('schedule_id', $schedule->id)->orderBy('date')->orderBy('start_minute')->orderBy('employee_id')->get();

            if ($shifts->isEmpty()) {
                throw new ScheduleActionRefused('A escala está vazia. Gere ou monte os turnos antes de publicar.');
            }

            $weekStart = $schedule->week_start->toImmutable();
            $ruleSet = $this->currentRuleSet->for($schedule->company_id, $weekStart);
            $report = $this->validator->validate(
                WeekRules::fromRuleSet($ruleSet),
                UnitInputs::staff($schedule->unit_id, $weekStart),
                UnitInputs::demands($schedule->unit_id),
                UnitInputs::shifts($schedule),
                withGaps: false,
            );

            if ($report->hasViolations()) {
                throw new ScheduleActionRefused('Corrija as regras obrigatórias quebradas antes de publicar.');
            }

            $names = Employee::query()->whereIn('id', $shifts->pluck('employee_id'))->pluck('name', 'id');
            $content = array_values(array_map(fn (Shift $shift) => [
                'employeeId' => $shift->employee_id,
                'employeeName' => (string) ($names[$shift->employee_id] ?? ''),
                'date' => $shift->date->toDateString(),
                'start' => $shift->start_minute,
                'end' => $shift->end_minute,
                'breakMinutes' => $shift->break_minutes,
            ], $shifts->all()));

            $ruleSetId = $ruleSet->exists ? $ruleSet->id : null;
            $number = (int) $schedule->versions()->max('number') + 1;

            $version = $schedule->versions()->create([
                'number' => $number,
                'rule_set_id' => $ruleSetId,
                'shifts' => $content,
                'content_hash' => self::hash($schedule, $ruleSetId, $content),
                'published_by' => $publishedBy?->id,
                'published_at' => now(),
            ]);

            $schedule->forceFill(['status' => ScheduleStatus::Published, 'rule_set_id' => $ruleSetId])->save();

            return $version;
        });
    }

    /**
     * Hash do conteúdo em forma canônica (chaves em ordem): o Postgres reordena as chaves
     * do jsonb ao gravar, e a conferência precisa dar o mesmo resultado depois.
     *
     * @param  list<array<string, int|string>>  $content
     */
    public static function hash(Schedule $schedule, ?int $ruleSetId, array $content): string
    {
        $shifts = array_map(function (array $shift): array {
            ksort($shift);

            return $shift;
        }, $content);

        return hash('sha256', json_encode([
            'ruleSet' => $ruleSetId,
            'shifts' => $shifts,
            'unit' => $schedule->unit_id,
            'week' => $schedule->week_start->toDateString(),
        ], JSON_THROW_ON_ERROR));
    }
}

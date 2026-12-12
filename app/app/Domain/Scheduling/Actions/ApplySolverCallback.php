<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Enums\ShiftSource;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\Models\Shift;
use Illuminate\Support\Facades\DB;

/**
 * Aplica o que o serviço mandou:
 * - progress: guarda a solução parcial (a tela mostra a grade se montando);
 * - done: grava os turnos da escala, numa transação;
 * - failed: marca a falha.
 *
 * Roda com a empresa do run ativa (o controller cuida disso). Callback de um run que
 * já terminou é ignorado: a ordem de chegada não pode desfazer o resultado final.
 */
final class ApplySolverCallback
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(ScheduleRun $run, array $payload): void
    {
        $event = $payload['event'] ?? null;

        DB::transaction(function () use ($run, $payload, $event): void {
            $run = ScheduleRun::query()->lockForUpdate()->findOrFail($run->id);

            if (! $run->isActive()) {
                return;
            }

            match ($event) {
                'progress' => $this->progress($run, $payload),
                'done' => $this->done($run, $payload),
                'failed' => $run->forceFill([
                    'status' => RunStatus::Failed,
                    'error' => 'O gerador de escalas encontrou um erro. Tente de novo.',
                    'elapsed_ms' => $this->int($payload['elapsedMs'] ?? null),
                    'finished_at' => now(),
                ])->save(),
                default => null,
            };
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function progress(ScheduleRun $run, array $payload): void
    {
        $run->forceFill($this->scoreAndSnapshot($run, $payload) + [
            'progress_count' => $run->progress_count + 1,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function done(ScheduleRun $run, array $payload): void
    {
        $attributes = $this->scoreAndSnapshot($run, $payload);
        $schedule = $run->schedule;

        // Gerar de novo substitui tudo, menos os ajustes travados: esses foram enviados
        // ao serviço como fixos e voltam iguais, então ficam como estão.
        Shift::query()
            ->where('schedule_id', $schedule->id)
            ->where('pinned', false)
            ->delete();

        $pinnedDays = [];
        foreach (Shift::query()->where('schedule_id', $schedule->id)->get(['employee_id', 'date']) as $kept) {
            $pinnedDays[$kept->employee_id.'-'.$kept->date->dayOfWeekIso] = true;
        }

        foreach ($attributes['snapshot']['assignments'] as $assignment) {
            if (isset($pinnedDays[$assignment['employeeId'].'-'.$assignment['weekday']])) {
                continue;
            }

            Shift::query()->create([
                'schedule_id' => $schedule->id,
                'employee_id' => $assignment['employeeId'],
                'date' => $schedule->dateFor($assignment['weekday'])->toDateString(),
                'start_minute' => $assignment['start'],
                'end_minute' => $assignment['end'],
                'break_minutes' => $assignment['breakMinutes'],
                'source' => ShiftSource::Solver,
                'pinned' => false,
            ]);
        }

        $run->forceFill($attributes + [
            'status' => RunStatus::Done,
            'finished_at' => now(),
        ])->save();

        // Turnos novos: a escala volta a ser rascunho (a versão publicada continua valendo).
        $schedule->forceFill(['status' => ScheduleStatus::Draft])->save();
    }

    /**
     * Só aceita números inteiros e pessoas ativas da unidade da escala: o que vier
     * diferente disso é descartado.
     *
     * @param  array<string, mixed>  $payload
     * @return array{score_hard: int|null, score_medium: int|null, score_soft: int|null, elapsed_ms: int|null, snapshot: array{assignments: list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int}>, gaps: list<array{weekday: int, start: int, end: int, skillId: int|null, missing: int}>, hardViolations: list<array{constraint: string, count: int}>}}
     */
    private function scoreAndSnapshot(ScheduleRun $run, array $payload): array
    {
        $score = is_array($payload['score'] ?? null) ? $payload['score'] : [];
        $validEmployees = array_flip(Employee::query()
            ->where('unit_id', $run->schedule->unit_id)
            ->pluck('id')
            ->all());

        $assignments = [];
        $usedDays = [];

        foreach ($this->list($payload['assignments'] ?? null) as $item) {
            $employeeId = $this->int($item['employeeId'] ?? null);
            $weekday = $this->int($item['weekday'] ?? null);
            $start = $this->int($item['start'] ?? null);
            $end = $this->int($item['end'] ?? null);
            $break = $this->int($item['breakMinutes'] ?? null) ?? 0;

            if ($employeeId === null || ! isset($validEmployees[$employeeId])
                || $weekday === null || $weekday < 1 || $weekday > 7
                || $start === null || $end === null || $start < 0 || $end > 1440 || $start >= $end
                || $break < 0 || $break >= $end - $start
                || isset($usedDays[$employeeId.'-'.$weekday])) {
                continue;
            }

            $usedDays[$employeeId.'-'.$weekday] = true;
            $assignments[] = [
                'employeeId' => $employeeId,
                'weekday' => $weekday,
                'start' => $start,
                'end' => $end,
                'breakMinutes' => $break,
                'workMinutes' => $end - $start - $break,
            ];
        }

        $gaps = [];

        foreach ($this->list($payload['gaps'] ?? null) as $item) {
            $weekday = $this->int($item['weekday'] ?? null);
            $start = $this->int($item['start'] ?? null);
            $end = $this->int($item['end'] ?? null);
            $missing = $this->int($item['missing'] ?? null);

            if ($weekday === null || $start === null || $end === null || $missing === null || $missing < 1) {
                continue;
            }

            $gaps[] = [
                'weekday' => $weekday,
                'start' => $start,
                'end' => $end,
                'skillId' => $this->int($item['skillId'] ?? null),
                'missing' => $missing,
            ];
        }

        $violations = [];

        foreach ($this->list($payload['hardViolations'] ?? null) as $item) {
            $count = $this->int($item['count'] ?? null);

            if (is_string($item['constraint'] ?? null) && $count !== null && $count > 0) {
                $violations[] = ['constraint' => mb_substr($item['constraint'], 0, 60), 'count' => $count];
            }
        }

        return [
            'score_hard' => $this->int($score['hard'] ?? null),
            'score_medium' => $this->int($score['medium'] ?? null),
            'score_soft' => $this->int($score['soft'] ?? null),
            'elapsed_ms' => $this->int($payload['elapsedMs'] ?? null),
            'snapshot' => [
                'assignments' => $assignments,
                'gaps' => $gaps,
                'hardViolations' => $violations,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }

    private function int(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}

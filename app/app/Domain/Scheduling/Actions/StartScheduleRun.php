<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\UnitCoverage;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\SchedulingNotReady;
use App\Domain\Scheduling\Solver\SolverClient;
use App\Domain\Scheduling\Solver\SolverProblem;
use App\Domain\Scheduling\Solver\SolverUnavailable;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pede ao serviço uma escala para a unidade na semana.
 *
 * 1. Confere se dá para gerar (cobertura, equipe, nenhum run em andamento).
 * 2. Cria a escala da semana (se ainda não existe) e um run "running".
 * 3. Envia o problema. O serviço responde na hora e manda o resultado por callback.
 */
final readonly class StartScheduleRun
{
    public function __construct(
        private SolverClient $client,
        private SolverProblem $problem,
        private CurrentRuleSet $rules,
        private UnitCoverage $coverage,
        private ExpireStaleRuns $expireStaleRuns,
    ) {}

    /**
     * @throws SchedulingNotReady
     * @throws SolverUnavailable
     */
    public function handle(Unit $unit, CarbonImmutable $weekStart, ?User $requestedBy): ScheduleRun
    {
        if (! $this->coverage->exists($unit)) {
            throw SchedulingNotReady::noCoverage();
        }

        if (! Employee::query()->active()->where('unit_id', $unit->id)->exists()) {
            throw SchedulingNotReady::noEmployees();
        }

        $ruleSet = $this->rules->for($unit->company_id, $weekStart);

        [$schedule, $run] = DB::transaction(function () use ($unit, $weekStart, $ruleSet, $requestedBy): array {
            $schedule = Schedule::query()->firstOrCreate(
                ['unit_id' => $unit->id, 'week_start' => $weekStart->toDateString()],
                ['status' => 'draft'],
            );

            // Trava a escala: dois cliques ao mesmo tempo não disparam dois runs.
            $schedule = Schedule::query()->lockForUpdate()->findOrFail($schedule->id);
            $this->expireStaleRuns->handle($schedule);

            if ($schedule->runs()->where('status', RunStatus::Running->value)->exists()) {
                throw SchedulingNotReady::alreadyRunning();
            }

            $schedule->forceFill(['rule_set_id' => $ruleSet->exists ? $ruleSet->id : null])->save();

            $run = $schedule->runs()->create([
                'public_id' => (string) Str::uuid(),
                'requested_by' => $requestedBy?->id,
                'status' => RunStatus::Running,
                'started_at' => now(),
            ]);

            return [$schedule, $run];
        });

        try {
            $this->client->start($this->problem->build($schedule, $run, $ruleSet));
        } catch (SolverUnavailable $e) {
            $run->forceFill(['status' => RunStatus::Failed, 'error' => $e->getMessage(), 'finished_at' => now()])->save();

            throw $e;
        }

        return $run;
    }
}

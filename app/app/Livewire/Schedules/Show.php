<?php

namespace App\Livewire\Schedules;

use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Actions\ExpireStaleRuns;
use App\Domain\Scheduling\Actions\StartScheduleRun;
use App\Domain\Scheduling\Actions\StopScheduleRun;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\ScheduleBoard;
use App\Domain\Scheduling\ScheduleWeek;
use App\Domain\Scheduling\SchedulingNotReady;
use App\Domain\Scheduling\Solver\SolverSignature;
use App\Domain\Scheduling\Solver\SolverUnavailable;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Escala da semana de uma unidade: gerar, acompanhar a grade se montando e ver
 * onde faltou gente. Enquanto o gerador roda, a tela consulta o run a cada segundo
 * (wire:poll); o serviço Java grava o progresso pelo webhook.
 */
#[Title('Escala')]
class Show extends Component
{
    public Unit $unit;

    #[Url(as: 'semana')]
    public string $week = '';

    /** Run que a tela viu montando: para avisar quando terminar. */
    public ?int $watchingRunId = null;

    public function mount(Unit $unit): void
    {
        $this->authorize('viewAny', Schedule::class);
        $this->authorize('view', $unit);

        $this->unit = $unit;
        $this->week = ScheduleWeek::monday($this->week === '' ? null : $this->week)->toDateString();
        $latest = $this->latestRun();
        $this->watchingRunId = $latest !== null && $latest->isActive() ? $latest->id : null;
    }

    #[Computed]
    public function weekStart(): CarbonImmutable
    {
        return ScheduleWeek::monday($this->week);
    }

    #[Computed]
    public function schedule(): ?Schedule
    {
        return Schedule::query()
            ->where('unit_id', $this->unit->id)
            ->whereDate('week_start', $this->weekStart()->toDateString())
            ->first();
    }

    #[Computed]
    public function latestRun(): ?ScheduleRun
    {
        return $this->schedule()?->runs()->latest('id')->first();
    }

    #[Computed]
    public function lastDoneRun(): ?ScheduleRun
    {
        return $this->schedule()?->runs()->where('status', RunStatus::Done->value)->latest('id')->first();
    }

    #[Computed]
    public function ruleSet(): RuleSet
    {
        return app(CurrentRuleSet::class)->for($this->unit->company_id, $this->weekStart());
    }

    /**
     * @return array{coverage: bool, employees: int, solver: bool}
     */
    #[Computed]
    public function readiness(): array
    {
        return [
            'coverage' => CoverageNeed::query()->where('unit_id', $this->unit->id)->exists(),
            'employees' => Employee::query()->active()->where('unit_id', $this->unit->id)->count(),
            'solver' => SolverSignature::isConfigured(),
        ];
    }

    #[Computed]
    public function board(): ScheduleBoard
    {
        $openWeekdays = [];

        foreach (CoverageNeed::query()->where('unit_id', $this->unit->id)->get(['weekday']) as $need) {
            $openWeekdays[$need->weekday->value] = $need->weekday->value;
        }

        return ScheduleBoard::for(
            $this->weekStart(),
            $this->unit->id,
            $this->schedule(),
            $this->latestRun(),
            $this->lastDoneRun(),
            array_values($openWeekdays),
            $this->ruleSet(),
        );
    }

    public function previousWeek(): void
    {
        $this->goToWeek($this->weekStart()->subWeek());
    }

    public function nextWeek(): void
    {
        $this->goToWeek($this->weekStart()->addWeek());
    }

    public function generate(StartScheduleRun $start): void
    {
        $this->authorize('create', Schedule::class);
        $this->resetErrorBag();

        $user = auth()->user();

        try {
            $run = $start->handle($this->unit, $this->weekStart(), $user instanceof User ? $user : null);
        } catch (SchedulingNotReady|SolverUnavailable $e) {
            $this->addError('generate', $e->getMessage());
            $this->refresh();

            return;
        }

        $this->watchingRunId = $run->id;
        $this->refresh();
    }

    public function stop(StopScheduleRun $stop): void
    {
        $this->authorize('create', Schedule::class);

        $run = $this->latestRun();

        if ($run === null) {
            return;
        }

        try {
            $stop->handle($run);
        } catch (SolverUnavailable $e) {
            $this->addError('generate', $e->getMessage());
        }
    }

    /**
     * Chamado pelo wire:poll enquanto o gerador roda.
     */
    public function refreshRun(ExpireStaleRuns $expire): void
    {
        $schedule = $this->schedule();

        if ($schedule !== null) {
            $expire->handle($schedule);
        }

        $this->refresh();
        $run = $this->latestRun();

        if ($this->watchingRunId !== null && $run !== null && $run->id === $this->watchingRunId && ! $run->isActive()) {
            $this->watchingRunId = null;

            match ($run->status) {
                RunStatus::Done => Flux::toast(variant: 'success', text: 'Escala pronta.'),
                default => Flux::toast(variant: 'danger', text: $run->error ?? 'Não foi possível montar a escala.'),
            };
        }
    }

    public function render(): View
    {
        return view('livewire.schedules.show');
    }

    private function goToWeek(CarbonImmutable $monday): void
    {
        $this->week = $monday->toDateString();
        $this->watchingRunId = null;
        $this->resetErrorBag();
        $this->refresh();
        $latest = $this->latestRun();
        $this->watchingRunId = $latest !== null && $latest->isActive() ? $latest->id : null;
    }

    private function refresh(): void
    {
        unset($this->weekStart, $this->schedule, $this->latestRun, $this->lastDoneRun, $this->ruleSet, $this->readiness, $this->board);
    }
}

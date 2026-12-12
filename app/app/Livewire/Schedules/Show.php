<?php

namespace App\Livewire\Schedules;

use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Actions\ExpireStaleRuns;
use App\Domain\Scheduling\Actions\PublishSchedule;
use App\Domain\Scheduling\Actions\StartScheduleRun;
use App\Domain\Scheduling\Actions\StopScheduleRun;
use App\Domain\Scheduling\Actions\UnpinShifts;
use App\Domain\Scheduling\Compliance\ComplianceMessages;
use App\Domain\Scheduling\Editing\ShiftChange;
use App\Domain\Scheduling\Editing\ShiftEditor;
use App\Domain\Scheduling\Editing\WeekContext;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\Models\ScheduleVersion;
use App\Domain\Scheduling\ScheduleActionRefused;
use App\Domain\Scheduling\ScheduleBoard;
use App\Domain\Scheduling\ScheduleWeek;
use App\Domain\Scheduling\SchedulingNotReady;
use App\Domain\Scheduling\Solver\SolverSignature;
use App\Domain\Scheduling\Solver\SolverUnavailable;
use App\Models\User;
use App\Support\BrazilianFormat;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Escala da semana de uma unidade:
 * - gerar e acompanhar a grade se montando (wire:poll enquanto o serviço Java trabalha);
 * - ajustar à mão: tocar num turno abre o painel de edição, com a conferência das regras
 *   antes de salvar; no computador, arrastar o turno para outra célula (F4-E2/E3);
 * - conferir (regras, cobertura, avisos) e publicar uma versão congelada (F4-E5).
 *
 * As regras de edição e publicação ficam no domínio (ShiftEditor, PublishSchedule); aqui
 * só o estado da tela.
 */
#[Title('Escala')]
class Show extends Component
{
    public Unit $unit;

    #[Url(as: 'semana')]
    public string $week = '';

    /** Run que a tela viu montando: para avisar quando terminar. */
    public ?int $watchingRunId = null;

    // ---- Painel de edição (os ids originais vêm do servidor e não mudam pelo navegador)

    public bool $editorOpen = false;

    #[Locked]
    public ?int $editingEmployeeId = null;

    #[Locked]
    public ?int $editingWeekday = null;

    public string $formEmployee = '';

    public string $formWeekday = '';

    public string $formStart = '';

    public string $formEnd = '';

    // ---- Desfazer a última mudança e o aviso depois de arrastar

    /** @var array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null> */
    #[Locked]
    public array $undo = [];

    #[Locked]
    public string $undoLabel = '';

    /** @var list<string> */
    #[Locked]
    public array $moveAlert = [];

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

    /**
     * Pessoas que podem receber turno (ativas da unidade), para o painel.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function people(): array
    {
        return Employee::query()->active()->where('unit_id', $this->unit->id)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * Conferência ao vivo do que está no painel, antes de salvar.
     *
     * @return array{error: string|null, violations: list<string>, warnings: list<string>, swap: string|null, summary: string|null}
     */
    #[Computed]
    public function editorPreview(): array
    {
        $empty = ['error' => null, 'violations' => [], 'warnings' => [], 'swap' => null, 'summary' => null];

        if (! $this->editorOpen) {
            return $empty;
        }

        try {
            $editor = app(ShiftEditor::class);
            $context = $editor->context($this->unit, $this->weekStart());
            $preview = $editor->preview($context, $this->formChange());
        } catch (ScheduleActionRefused $e) {
            return ['error' => $e->getMessage()] + $empty;
        }

        $messages = new ComplianceMessages($this->people());
        $target = $preview->changes[WeekContext::key((int) $this->formEmployee, (int) $this->formWeekday)] ?? null;

        return [
            'error' => null,
            'violations' => array_map(fn ($finding) => $messages->finding($finding), $preview->newViolations()),
            'warnings' => array_map(fn ($finding) => $messages->finding($finding), $preview->newWarnings()),
            'swap' => $preview->swappedWith !== null
                ? ($this->people()[$preview->swappedWith] ?? 'A pessoa').' já tem turno nesse dia: os dois turnos trocam de lugar.'
                : null,
            'summary' => $target === null ? null : BrazilianFormat::duration($target['end'] - $target['start'] - $target['break']).' de trabalho'
                .($target['break'] > 0 ? ' + '.BrazilianFormat::duration($target['break']).' de intervalo' : ', sem intervalo obrigatório'),
        ];
    }

    /**
     * Abre o painel no turno (ou na folga) de uma pessoa num dia.
     */
    public function edit(int $employeeId, int $weekday): void
    {
        $this->authorize('create', Schedule::class);

        if ($this->latestRun()?->isActive() || ! isset($this->people()[$employeeId]) || $weekday < 1 || $weekday > 7) {
            return;
        }

        $context = app(ShiftEditor::class)->context($this->unit, $this->weekStart());
        $current = $context->shifts[WeekContext::key($employeeId, $weekday)] ?? null;
        [$start, $end] = $current !== null ? [$current['start'], $current['end']] : $this->defaultTimes($context, $weekday);

        $this->editingEmployeeId = $current !== null ? $employeeId : null;
        $this->editingWeekday = $current !== null ? $weekday : null;
        $this->formEmployee = (string) $employeeId;
        $this->formWeekday = (string) $weekday;
        $this->formStart = BrazilianFormat::minutesToTime($start);
        $this->formEnd = BrazilianFormat::minutesToTime($end);
        $this->resetErrorBag();
        $this->editorOpen = true;
    }

    public function saveShift(ShiftEditor $editor): void
    {
        $this->authorize('create', Schedule::class);

        try {
            $change = $this->formChange();
        } catch (ScheduleActionRefused $e) {
            $this->addError('editor', $e->getMessage());

            return;
        }

        if ($this->applyChange($editor, $change, 'Turno salvo.', 'editor')) {
            $this->editorOpen = false;
        }
    }

    public function removeShift(ShiftEditor $editor): void
    {
        $this->authorize('create', Schedule::class);

        if ($this->editingEmployeeId === null || $this->editingWeekday === null) {
            return;
        }

        if ($this->applyChange($editor, ShiftChange::remove($this->editingEmployeeId, $this->editingWeekday), 'Agora é folga.', 'editor')) {
            $this->editorOpen = false;
        }
    }

    /**
     * Arrastar e soltar. Se a mudança quebrar regra, grava assim mesmo (é rascunho) e
     * mostra o aviso na hora, com o botão de desfazer.
     */
    public function move(ShiftEditor $editor, int $fromEmployeeId, int $fromWeekday, int $toEmployeeId, int $toWeekday): void
    {
        $this->authorize('create', Schedule::class);

        if ($fromEmployeeId === $toEmployeeId && $fromWeekday === $toWeekday) {
            return;
        }

        $this->applyChange($editor, ShiftChange::move($fromEmployeeId, $fromWeekday, $toEmployeeId, $toWeekday), 'Turno movido.', 'board');
    }

    /**
     * Ao começar a arrastar: células onde soltar quebraria regra obrigatória.
     *
     * @return list<string>
     */
    #[Renderless]
    public function riskyTargets(ShiftEditor $editor, int $fromEmployeeId, int $fromWeekday): array
    {
        $this->authorize('create', Schedule::class);

        return $editor->riskyTargets($editor->context($this->unit, $this->weekStart()), $fromEmployeeId, $fromWeekday);
    }

    public function undoLast(ShiftEditor $editor): void
    {
        $this->authorize('create', Schedule::class);

        if ($this->undo === []) {
            return;
        }

        $snapshot = $this->undo;
        $this->undo = [];
        $this->undoLabel = '';

        if ($this->applyChange($editor, ShiftChange::restore($snapshot), 'Mudança desfeita.', 'board', keepUndo: false)) {
            $this->moveAlert = [];
        }
    }

    public function unpinAll(UnpinShifts $unpin): void
    {
        $schedule = $this->schedule();

        if ($schedule === null) {
            return;
        }

        $this->authorize('update', $schedule);
        $count = $unpin->handle($schedule);
        $this->refresh();

        Flux::toast(text: $count === 1 ? '1 ajuste destravado.' : "{$count} ajustes destravados.");
    }

    public function publish(PublishSchedule $publish): void
    {
        $schedule = $this->schedule();

        if ($schedule === null) {
            return;
        }

        $this->authorize('publish', $schedule);
        $user = auth()->user();

        try {
            $version = $publish->handle($schedule, $user instanceof User ? $user : null);
        } catch (ScheduleActionRefused $e) {
            $this->addError('publish', $e->getMessage());

            return;
        }

        $this->undo = [];
        $this->undoLabel = '';
        $this->refresh();
        Flux::toast(variant: 'success', text: 'Escala publicada (versão '.$version->number.').');
    }

    /**
     * Versões publicadas, da mais nova para a mais antiga.
     *
     * @return list<array{number: int, when: string, who: string, shifts: int, hash: string}>
     */
    #[Computed]
    public function versions(): array
    {
        $schedule = $this->schedule();

        if ($schedule === null) {
            return [];
        }

        return array_values(array_map(fn (ScheduleVersion $version) => [
            'number' => $version->number,
            'when' => $version->published_at->timezone(config('app.timezone'))->format('d/m/Y \à\s H:i'),
            'who' => $version->publisher->name ?? 'Usuário removido',
            'shifts' => count($version->shifts),
            'hash' => substr($version->content_hash, 0, 12),
        ], $schedule->versions()->with('publisher:id,name')->orderByDesc('number')->get()->all()));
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

    /**
     * @throws ScheduleActionRefused
     */
    private function formChange(): ShiftChange
    {
        $employeeId = filter_var($this->formEmployee, FILTER_VALIDATE_INT);
        $weekday = filter_var($this->formWeekday, FILTER_VALIDATE_INT);
        $start = BrazilianFormat::parseTimeToMinutes($this->formStart);
        $end = BrazilianFormat::parseTimeToMinutes($this->formEnd);

        if ($employeeId === false || $weekday === false) {
            throw new ScheduleActionRefused('Escolha a pessoa e o dia.');
        }

        if ($start === null || $end === null) {
            throw new ScheduleActionRefused('Informe o início e o fim, por exemplo 08:00 e 17:00.');
        }

        return ShiftChange::save($employeeId, $weekday, $start, $end, $this->editingEmployeeId, $this->editingWeekday);
    }

    /**
     * Horário sugerido para um turno novo: da abertura daquele dia, uma jornada normal
     * com intervalo, sem passar do fechamento.
     *
     * @return array{0: int, 1: int}
     */
    private function defaultTimes(WeekContext $context, int $weekday): array
    {
        $open = null;
        $close = null;

        foreach ($context->demands as $demand) {
            if ($demand->weekday === $weekday) {
                $open = min($open ?? $demand->start, $demand->start);
                $close = max($close ?? $demand->end, $demand->end);
            }
        }

        $open ??= 8 * 60;
        $close ??= 18 * 60;
        $work = $context->rules->dailyNormalMaxMinutes;
        $end = min($close, $open + $work + $context->breaks->breakForWork($work));

        return [$open, max($end, $open + 60)];
    }

    /**
     * Grava a mudança, guarda o "desfazer" e mostra o que ela quebrou.
     */
    private function applyChange(ShiftEditor $editor, ShiftChange $change, string $done, string $errorKey, bool $keepUndo = true): bool
    {
        $this->resetErrorBag();

        try {
            $preview = $editor->apply($this->unit, $this->weekStart(), $change);
        } catch (ScheduleActionRefused $e) {
            $this->addError($errorKey, $e->getMessage());
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return false;
        }

        if ($keepUndo) {
            $this->undo = $preview->previous;
            $this->undoLabel = $done;
        }

        $messages = new ComplianceMessages($this->people());
        $this->moveAlert = array_map(fn ($finding) => $messages->finding($finding), $preview->newViolations());
        $this->refresh();

        Flux::toast(
            variant: $this->moveAlert === [] ? 'success' : 'warning',
            text: $this->moveAlert === [] ? $done : $done.' Atenção: isso quebra regra obrigatória.',
        );

        return true;
    }

    private function goToWeek(CarbonImmutable $monday): void
    {
        $this->week = $monday->toDateString();
        $this->watchingRunId = null;
        $this->undo = [];
        $this->undoLabel = '';
        $this->moveAlert = [];
        $this->editorOpen = false;
        $this->resetErrorBag();
        $this->refresh();
        $latest = $this->latestRun();
        $this->watchingRunId = $latest !== null && $latest->isActive() ? $latest->id : null;
    }

    private function refresh(): void
    {
        unset($this->weekStart, $this->schedule, $this->latestRun, $this->lastDoneRun, $this->ruleSet, $this->readiness, $this->board, $this->versions, $this->editorPreview);
    }
}

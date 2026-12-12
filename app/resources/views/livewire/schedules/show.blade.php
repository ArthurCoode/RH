@php
    use App\Domain\Scheduling\Enums\RunStatus;
    use App\Support\BrazilianFormat;

    $run = $this->latestRun;
    $running = $run?->isActive() ?? false;
    $board = $this->board;
    $readiness = $this->readiness;
    $ready = $readiness['coverage'] && $readiness['employees'] > 0 && $readiness['solver'];
    $weekStart = $this->weekStart;
    $weekEnd = $weekStart->addDays(6);
    $days = $board->days();
    $rows = $board->rows();
    $gapMessages = $board->gapMessages();
    $violationMessages = $board->violationMessages();
    $limitSeconds = (int) config('jornada.scheduling.spent_seconds');
    $elapsed = $running ? min($limitSeconds, (int) $run->started_at->diffInSeconds(now())) : 0;
    $missingMinutes = $run !== null && $run->score_medium !== null ? abs($run->score_medium) : null;
    $hardBroken = $run !== null && $run->score_hard !== null && $run->score_hard < 0;
    $hasSchedule = $board->hasShifts();
@endphp

<section class="mx-auto w-full max-w-7xl space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:link :href="route('units.index')" wire:navigate class="text-sm">&larr; Unidades</flux:link>
            <flux:heading size="xl" level="1" class="mt-2">Escala · {{ $unit->name }}</flux:heading>
            <flux:subheading>Semana de {{ $weekStart->format('d/m') }} a {{ $weekEnd->format('d/m/Y') }}</flux:subheading>
        </div>

        <div class="flex items-center gap-1" role="group" aria-label="Escolher a semana">
            <button type="button" wire:click="previousWeek" @disabled($running) class="rh-press grid size-10 place-items-center rounded-lg border border-line bg-surface text-ink hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700 disabled:opacity-50" aria-label="Semana anterior">
                <flux:icon.chevron-left variant="micro" />
            </button>
            <span class="min-w-36 px-2 text-center text-sm font-medium tabular-nums text-ink" aria-live="polite">{{ $weekStart->format('d/m') }} – {{ $weekEnd->format('d/m') }}</span>
            <button type="button" wire:click="nextWeek" @disabled($running) class="rh-press grid size-10 place-items-center rounded-lg border border-line bg-surface text-ink hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700 disabled:opacity-50" aria-label="Próxima semana">
                <flux:icon.chevron-right variant="micro" />
            </button>
        </div>
    </header>

    <livewire:tutorial
        name="escala"
        title="Como gerar a escala"
        :steps="[
            'Escolha a semana nas setas ao lado do título.',
            'Clique em “Gerar escala”. O sistema testa milhares de combinações por até '.$limitSeconds.' segundos, e você vê a grade se montando.',
            'Cada pessoa ganha turnos dentro do horário da loja, com intervalo e duas folgas, respeitando quem não pode em certos horários.',
            'Se faltar gente em algum horário, aparece em amarelo, com o dia e a hora. A edição manual chega na próxima etapa.',
        ]"
    />

    {{-- O que falta para gerar --}}
    @unless ($ready)
        <div class="space-y-3">
            @unless ($readiness['coverage'])
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warning/30 bg-warning-soft p-4 text-sm text-ink">
                    <span class="flex items-center gap-2"><flux:icon.clock variant="mini" class="text-warning" /> Falta informar quando a unidade abre e quantas pessoas cada horário precisa.</span>
                    <flux:button size="sm" :href="route('units.coverage', $unit)" wire:navigate>Informar horário</flux:button>
                </div>
            @endunless
            @if ($readiness['employees'] === 0)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-warning/30 bg-warning-soft p-4 text-sm text-ink">
                    <span class="flex items-center gap-2"><flux:icon.user-group variant="mini" class="text-warning" /> Nenhuma pessoa ativa nesta unidade.</span>
                    <flux:button size="sm" :href="route('employees.import')" wire:navigate>Cadastrar equipe</flux:button>
                </div>
            @endif
            @unless ($readiness['solver'])
                <div class="flex items-center gap-2 rounded-2xl border border-line bg-surface p-4 text-sm text-ink-muted">
                    <flux:icon.wrench-screwdriver variant="mini" />
                    O gerador de escalas ainda não foi configurado neste ambiente.
                </div>
            @endunless
        </div>
    @endunless

    {{-- Painel de ação e status --}}
    <div
        class="rounded-2xl border border-line bg-surface p-5 sm:p-6"
        @if ($running) wire:poll.1s="refreshRun" @endif
    >
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0 flex-1" aria-live="polite">
                @if ($running)
                    <p class="flex items-center gap-2 font-semibold text-ink">
                        <flux:icon.arrow-path variant="mini" class="animate-spin text-forest-700 motion-reduce:animate-none" />
                        Montando a escala… {{ $elapsed }} s
                    </p>
                    <p class="mt-1 text-sm text-ink-muted">
                        @if ($run->progress_count === 0)
                            Preparando as combinações.
                        @else
                            {{ $hardBroken ? 'Ainda há regras obrigatórias quebradas.' : 'Todas as regras obrigatórias respeitadas.' }}
                            {{ $missingMinutes ? 'Faltando cobrir '.BrazilianFormat::duration((int) $missingMinutes).' de pessoa.' : 'Cobertura completa.' }}
                        @endif
                    </p>
                    <div class="mt-3 h-1.5 w-full max-w-md overflow-hidden rounded-full bg-forest-50" role="progressbar" aria-label="Tempo de busca" aria-valuemin="0" aria-valuemax="{{ $limitSeconds }}" aria-valuenow="{{ $elapsed }}">
                        <div class="h-full rounded-full bg-forest-600 transition-[width] duration-1000 ease-linear motion-reduce:transition-none" style="width: {{ $limitSeconds > 0 ? round($elapsed / $limitSeconds * 100) : 0 }}%"></div>
                    </div>
                @elseif ($run?->status === RunStatus::Failed)
                    <p class="flex items-center gap-2 font-semibold text-danger">
                        <flux:icon.exclamation-circle variant="mini" /> Não foi possível montar a escala.
                    </p>
                    <p class="mt-1 text-sm text-ink-muted">{{ $run->error }}</p>
                @elseif ($hasSchedule)
                    @if ($violationMessages === [] && $gapMessages === [])
                        <p class="flex items-center gap-2 font-semibold text-ink">
                            <flux:icon.check-badge variant="mini" class="text-success" /> Escala pronta: regras obrigatórias respeitadas e cobertura completa.
                        </p>
                    @else
                        <p class="flex items-center gap-2 font-semibold text-ink">
                            <flux:icon.exclamation-triangle variant="mini" class="text-warning" /> Escala montada com pendências. Veja abaixo.
                        </p>
                    @endif
                    @if ($this->lastDoneRun?->finished_at)
                        <p class="mt-1 text-sm text-ink-muted">Gerada em {{ $this->lastDoneRun->finished_at->timezone(config('app.timezone'))->format('d/m \à\s H:i') }}{{ $this->lastDoneRun->elapsed_ms ? ', em '.max(1, intdiv($this->lastDoneRun->elapsed_ms, 1000)).' s' : '' }}. Gerar de novo substitui esta versão.</p>
                    @endif
                @else
                    <p class="font-semibold text-ink">Nenhuma escala para esta semana ainda.</p>
                    <p class="mt-1 text-sm text-ink-muted">Leva até {{ $limitSeconds }} segundos. Você acompanha a grade se montando.</p>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @if ($running)
                    <flux:button wire:click="stop" icon="stop">Parar e usar a melhor</flux:button>
                @else
                    <flux:button variant="primary" wire:click="generate" icon="sparkles" :disabled="! $ready">
                        {{ $hasSchedule ? 'Gerar de novo' : 'Gerar escala' }}
                    </flux:button>
                @endif
            </div>
        </div>

        <flux:error name="generate" class="mt-3" />
    </div>

    {{-- Pendências --}}
    @if ($violationMessages !== [] || $gapMessages !== [])
        <div class="grid gap-4 md:grid-cols-2">
            @if ($violationMessages !== [])
                <section class="rounded-2xl border border-danger/30 bg-danger-soft p-5" aria-labelledby="regras-quebradas">
                    <h2 id="regras-quebradas" class="flex items-center gap-2 font-semibold text-ink">
                        <flux:icon.shield-exclamation variant="mini" class="text-danger" /> Regras obrigatórias quebradas
                    </h2>
                    <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-ink">
                        @foreach ($violationMessages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($gapMessages !== [])
                <section class="rounded-2xl border border-warning/30 bg-warning-soft p-5" aria-labelledby="faltou-gente">
                    <h2 id="faltou-gente" class="flex items-center gap-2 font-semibold text-ink">
                        <flux:icon.user-minus variant="mini" class="text-warning" /> Onde faltou gente
                    </h2>
                    <ul class="mt-2 max-h-48 list-disc space-y-1 overflow-y-auto ps-5 text-sm text-ink">
                        @foreach ($gapMessages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-xs text-ink-muted">Com a equipe atual não dá para cobrir esses horários sem quebrar regras. Contrate, ajuste o horário ou reveja a cobertura.</p>
                </section>
            @endif
        </div>
    @endif

    {{-- Grade --}}
    @if ($rows !== [])
        <div @class(['overflow-hidden rounded-2xl border border-line bg-surface transition-opacity', 'opacity-60' => $running && $run->progress_count === 0])>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] border-collapse text-sm">
                    <caption class="sr-only">Turnos da semana por pessoa</caption>
                    <thead>
                        <tr class="border-b border-line bg-paper text-left">
                            <th scope="col" class="sticky left-0 z-10 bg-paper px-4 py-3 font-semibold text-ink">Pessoa</th>
                            @foreach ($days as $day)
                                <th scope="col" @class(['px-2 py-3 text-center font-semibold', 'text-ink' => $day['open'], 'text-ink-muted' => ! $day['open']])>
                                    <span class="block">{{ $day['short'] }} <span class="font-normal text-ink-muted tabular-nums">{{ $day['date'] }}</span></span>
                                    @if (! $day['open'])
                                        <span class="mt-0.5 block text-xs font-normal">fechado</span>
                                    @elseif ($day['gaps'] > 0)
                                        <span class="mt-0.5 inline-flex items-center gap-1 rounded-full bg-warning-soft px-2 py-0.5 text-xs font-medium text-ink">
                                            <flux:icon.exclamation-triangle variant="micro" class="text-warning" /> falta gente
                                        </span>
                                    @elseif ($hasSchedule)
                                        <span class="mt-0.5 inline-flex items-center gap-1 text-xs font-normal text-success">
                                            <flux:icon.check variant="micro" /> coberto
                                        </span>
                                    @endif
                                </th>
                            @endforeach
                            <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Semana</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            <tr wire:key="row-{{ $row['id'] }}">
                                <th scope="row" class="sticky left-0 z-10 bg-surface px-4 py-3 text-left font-medium text-ink">
                                    <span class="block max-w-44 truncate">{{ $row['name'] }}</span>
                                    @if ($row['role'])
                                        <span class="block max-w-44 truncate text-xs font-normal text-ink-muted">{{ $row['role'] }}</span>
                                    @endif
                                </th>
                                @foreach ($days as $day)
                                    @php $cell = $row['cells'][$day['weekday']]; @endphp
                                    <td class="px-1.5 py-2 text-center align-middle">
                                        @if ($cell)
                                            <div wire:key="cell-{{ $row['id'] }}-{{ $day['weekday'] }}-{{ $cell['key'] }}" @class([
                                                'rh-rise rounded-lg px-2 py-1.5 ring-1',
                                                'bg-forest-50 ring-forest-100' => ! $cell['alert'],
                                                'bg-danger-soft ring-2 ring-danger/60' => $cell['alert'],
                                            ])>
                                                <span class="flex items-center justify-center gap-1 font-semibold tabular-nums text-forest-900">
                                                    @if ($cell['alert'])
                                                        <flux:icon.exclamation-triangle variant="micro" class="shrink-0 text-danger" />
                                                        <span class="sr-only">Quebra regra obrigatória:</span>
                                                    @endif
                                                    {{ $cell['time'] }}
                                                </span>
                                                <span class="block text-xs text-ink-muted">{{ $cell['detail'] }}</span>
                                            </div>
                                        @elseif ($hasSchedule && $day['open'])
                                            <span wire:key="off-{{ $row['id'] }}-{{ $day['weekday'] }}" class="text-xs font-medium text-ink-muted">Folga</span>
                                        @else
                                            <span class="text-ink-muted/50" aria-hidden="true">·</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-4 py-3 text-right tabular-nums">
                                    <span class="block font-semibold text-ink">{{ $row['week'] }}</span>
                                    @if ($row['overtime'])
                                        <span class="block text-xs font-medium text-warning">+{{ $row['overtime'] }} extra</span>
                                    @endif
                                    @if ($hasSchedule)
                                        <span @class(['block text-xs', 'font-semibold text-danger' => $row['weekAlert'], 'text-ink-muted' => ! $row['weekAlert']])>
                                            {{ $row['daysOff'] }} {{ $row['daysOff'] === 1 ? 'folga' : 'folgas' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="text-xs text-ink-muted">Os horários incluem o intervalo obrigatório. Turnos que passam da meia-noite ainda não são gerados.</p>
    @endif
</section>

@php
    use App\Domain\Diagnostics\Weekday;
    use App\Domain\Scheduling\Enums\RunStatus;
    use App\Domain\Scheduling\Enums\ScheduleStatus;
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
    $panel = $board->panel();
    $gapMessages = array_column($panel['gaps'], 'message');
    $violationMessages = array_column($panel['violations'], 'message');
    $limitSeconds = (int) config('jornada.scheduling.spent_seconds');
    $elapsed = $running ? min($limitSeconds, (int) $run->started_at->diffInSeconds(now())) : 0;
    $missingMinutes = $run !== null && $run->score_medium !== null ? abs($run->score_medium) : null;
    $hardBroken = $run !== null && $run->score_hard !== null && $run->score_hard < 0;
    $hasSchedule = $board->hasShifts();
    $schedule = $this->schedule;
    $versions = $this->versions;
    $published = $schedule?->status === ScheduleStatus::Published;
    $pinnedCount = $board->pinnedCount();
    $canEdit = ! $running;
    $canPublish = $hasSchedule && ! $running && ! $published && $violationMessages === [];
@endphp

<section
    class="mx-auto w-full max-w-7xl space-y-6"
    x-data="{
        focus: null,
        dragging: null,
        risky: [],
        over: null,
        highlight(target) {
            this.focus = target;
            const element = document.getElementById(target);
            if (! element) return;
            const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            element.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center', inline: 'center' });
            element.querySelector('button')?.focus({ preventScroll: true });
        },
        async startDrag(event, employee, day) {
            this.dragging = { employee, day };
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', employee + '-' + day);
            this.risky = await $wire.riskyTargets(employee, day);
        },
        endDrag() { this.dragging = null; this.risky = []; this.over = null; },
        drop(employee, day) {
            if (! this.dragging) return;
            const from = this.dragging;
            this.endDrag();
            if (from.employee === employee && from.day === day) return;
            $wire.move(from.employee, from.day, employee, day);
        },
    }"
>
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
        title="Como montar e publicar a escala"
        :steps="[
            'Escolha a semana nas setas e clique em “Gerar escala”. Em até '.$limitSeconds.' segundos você vê a grade se montando.',
            'Toque num turno para mudar horário, pessoa ou dia, ou para virar folga. Antes de salvar, o sistema avisa se alguma regra quebra. No computador, dá para arrastar o turno.',
            'Turno ajustado à mão fica travado (cadeado): gerar de novo completa o resto sem mexer nele.',
            'Quando não houver regra obrigatória quebrada, clique em “Publicar”. A versão publicada não muda; mexer depois cria um rascunho novo.',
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
                    <p class="mb-1">
                        @if ($published)
                            <flux:badge color="green" size="sm" icon="check-badge">Publicada · versão {{ $versions[0]['number'] ?? 1 }}</flux:badge>
                        @elseif ($versions !== [])
                            <flux:badge color="amber" size="sm">Rascunho · a versão {{ $versions[0]['number'] }} publicada continua valendo</flux:badge>
                        @else
                            <flux:badge size="sm">Rascunho</flux:badge>
                        @endif
                    </p>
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
                        <p class="mt-1 text-sm text-ink-muted">Gerada em {{ $this->lastDoneRun->finished_at->timezone(config('app.timezone'))->format('d/m \à\s H:i') }}{{ $this->lastDoneRun->elapsed_ms ? ', em '.max(1, intdiv($this->lastDoneRun->elapsed_ms, 1000)).' s' : '' }}.</p>
                    @endif
                    @if ($pinnedCount > 0)
                        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-sm text-ink-muted">
                            <span class="inline-flex items-center gap-1"><flux:icon.lock-closed variant="micro" /> {{ $pinnedCount === 1 ? '1 ajuste travado' : $pinnedCount.' ajustes travados' }}: gerar de novo mantém.</span>
                            <button type="button" wire:click="unpinAll" class="font-medium text-forest-800 underline underline-offset-4 hover:text-forest-900 focus-visible:outline-2 focus-visible:outline-forest-700">Destravar tudo</button>
                        </p>
                    @endif
                @else
                    <p class="font-semibold text-ink">Nenhuma escala para esta semana ainda.</p>
                    <p class="mt-1 text-sm text-ink-muted">Leva até {{ $limitSeconds }} segundos. Você acompanha a grade se montando. Se preferir, toque numa célula da grade para montar à mão.</p>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @if ($running)
                    <flux:button wire:click="stop" icon="stop">Parar e usar a melhor</flux:button>
                @else
                    <flux:button :variant="$hasSchedule ? 'filled' : 'primary'" wire:click="generate" icon="sparkles" :disabled="! $ready">
                        {{ ! $hasSchedule ? 'Gerar escala' : ($pinnedCount > 0 ? 'Gerar de novo mantendo ajustes' : 'Gerar de novo') }}
                    </flux:button>
                    @if ($hasSchedule)
                        <flux:button variant="primary" wire:click="publish" icon="paper-airplane" :disabled="! $canPublish">
                            {{ $published ? 'Publicada' : 'Publicar' }}
                        </flux:button>
                    @endif
                @endif
            </div>
        </div>

        @if ($hasSchedule && ! $running && ! $published && $violationMessages !== [])
            <p class="mt-3 text-sm text-ink-muted">Para publicar, corrija as regras obrigatórias quebradas (em vermelho).</p>
        @endif
        <flux:error name="generate" class="mt-3" />
        <flux:error name="publish" class="mt-3" />
    </div>

    {{-- Desfazer e aviso logo depois de uma mudança --}}
    @if ($moveAlert !== [])
        <div wire:key="move-alert-{{ md5(implode('|', $moveAlert)) }}" class="rh-rise rounded-2xl border border-danger/40 bg-danger-soft p-4 text-sm text-ink" role="alert">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="flex items-center gap-2 font-semibold"><flux:icon.shield-exclamation variant="mini" class="text-danger" /> Essa mudança quebra regra obrigatória</p>
                    <ul class="mt-1 list-disc space-y-0.5 ps-5">
                        @foreach ($moveAlert as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
                @if ($undo !== [])
                    <flux:button size="sm" wire:click="undoLast" icon="arrow-uturn-left">Desfazer</flux:button>
                @endif
            </div>
        </div>
    @elseif ($undo !== [])
        <div wire:key="undo-bar" class="rh-rise flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface px-4 py-3 text-sm text-ink" role="status">
            <span class="flex items-center gap-2"><flux:icon.check-circle variant="mini" class="text-success" /> {{ $undoLabel }}</span>
            <flux:button size="sm" variant="ghost" wire:click="undoLast" icon="arrow-uturn-left">Desfazer</flux:button>
        </div>
    @endif
    <flux:error name="board" />

    {{-- Conferência: regras obrigatórias, onde falta gente, avisos --}}
    @if ($panel['violations'] !== [] || $panel['gaps'] !== [] || $panel['warnings'] !== [])
        <div class="grid gap-4 lg:grid-cols-3" aria-label="Conferência da escala">
            @foreach ([
                ['key' => 'violations', 'id' => 'regras-quebradas', 'title' => 'Regras obrigatórias quebradas', 'hint' => 'Impedem publicar. Toque num item para ver o turno.', 'icon' => 'shield-exclamation', 'box' => 'border-danger/30 bg-danger-soft', 'tint' => 'text-danger'],
                ['key' => 'gaps', 'id' => 'faltou-gente', 'title' => 'Onde falta gente', 'hint' => 'Não impede publicar. Contrate, ajuste turnos ou reveja a cobertura.', 'icon' => 'user-minus', 'box' => 'border-warning/30 bg-warning-soft', 'tint' => 'text-warning'],
                ['key' => 'warnings', 'id' => 'avisos', 'title' => 'Avisos', 'hint' => 'Hora extra e preferências. Você decide.', 'icon' => 'information-circle', 'box' => 'border-line bg-surface', 'tint' => 'text-forest-700'],
            ] as $block)
                @if ($panel[$block['key']] !== [])
                    <section wire:key="panel-{{ $block['key'] }}" class="rounded-2xl border p-5 {{ $block['box'] }}" aria-labelledby="{{ $block['id'] }}">
                        <h2 id="{{ $block['id'] }}" class="flex items-center gap-2 font-semibold text-ink">
                            <flux:icon :name="$block['icon']" variant="mini" class="{{ $block['tint'] }}" />
                            {{ $block['title'] }}
                            <span class="ms-auto rounded-full bg-surface/80 px-2 text-xs font-semibold tabular-nums">{{ count($panel[$block['key']]) }}</span>
                        </h2>
                        <ul class="mt-2 max-h-56 space-y-1 overflow-y-auto text-sm text-ink">
                            @foreach ($panel[$block['key']] as $item)
                                <li>
                                    @if ($item['target'])
                                        <button type="button" x-on:click="highlight('{{ $item['target'] }}')" class="w-full rounded-md px-2 py-1 text-left hover:bg-surface/70 focus-visible:outline-2 focus-visible:outline-forest-700">{{ $item['message'] }}</button>
                                    @else
                                        <span class="block px-2 py-1">{{ $item['message'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs text-ink-muted">{{ $block['hint'] }}</p>
                    </section>
                @endif
            @endforeach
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
                                <th scope="col" id="day-{{ $day['weekday'] }}" @class(['px-2 py-3 text-center font-semibold transition-colors', 'text-ink' => $day['open'], 'text-ink-muted' => ! $day['open']]) x-bind:class="focus === 'day-{{ $day['weekday'] }}' && 'bg-warning-soft'">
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
                                <th scope="row" id="row-{{ $row['id'] }}" class="sticky left-0 z-10 bg-surface px-4 py-3 text-left font-medium text-ink transition-colors" x-bind:class="focus === 'row-{{ $row['id'] }}' && 'bg-danger-soft'">
                                    <span class="block max-w-44 truncate">{{ $row['name'] }}</span>
                                    @if ($row['role'])
                                        <span class="block max-w-44 truncate text-xs font-normal text-ink-muted">{{ $row['role'] }}</span>
                                    @endif
                                </th>
                                @foreach ($days as $day)
                                    @php
                                        $cell = $row['cells'][$day['weekday']];
                                        $cellKey = $row['id'].'-'.$day['weekday'];
                                        $dayName = mb_strtolower(Weekday::from($day['weekday'])->label());
                                    @endphp
                                    <td
                                        id="cell-{{ $cellKey }}"
                                        class="px-1.5 py-2 text-center align-middle transition-colors"
                                        @if ($canEdit)
                                            x-on:dragover.prevent="dragging && (over = '{{ $cellKey }}')"
                                            x-on:dragleave="over === '{{ $cellKey }}' && (over = null)"
                                            x-on:drop.prevent="drop({{ $row['id'] }}, {{ $day['weekday'] }})"
                                            x-bind:class="{
                                                'bg-danger-soft': dragging && risky.includes('{{ $cellKey }}'),
                                                'outline-2 outline-dashed -outline-offset-4 outline-forest-600': over === '{{ $cellKey }}',
                                                'bg-forest-50/60': focus === 'cell-{{ $cellKey }}',
                                            }"
                                        @endif
                                    >
                                        @if ($cell)
                                            <button
                                                type="button"
                                                wire:key="cell-{{ $cellKey }}-{{ $cell['key'] }}"
                                                @if ($canEdit)
                                                    wire:click="edit({{ $row['id'] }}, {{ $day['weekday'] }})"
                                                    draggable="true"
                                                    x-on:dragstart="startDrag($event, {{ $row['id'] }}, {{ $day['weekday'] }})"
                                                    x-on:dragend="endDrag()"
                                                @else
                                                    disabled
                                                @endif
                                                aria-label="{{ $row['name'] }}, {{ $dayName }}: {{ $cell['label'] }}{{ $cell['alert'] ? ', quebra regra obrigatória' : '' }}{{ $cell['pinned'] ? ', ajuste travado' : '' }}. Editar"
                                                @class([
                                                    'rh-rise rh-press w-full rounded-lg px-2 py-1.5 ring-1 enabled:cursor-pointer enabled:hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700',
                                                    'bg-forest-50 ring-forest-100' => ! $cell['alert'],
                                                    'bg-danger-soft ring-2 ring-danger/60' => $cell['alert'],
                                                ])
                                                x-bind:class="focus === 'cell-{{ $cellKey }}' && 'ring-4 ring-ink/70'"
                                            >
                                                <span class="flex items-center justify-center gap-1 font-semibold tabular-nums text-forest-900">
                                                    @if ($cell['alert'])
                                                        <flux:icon.exclamation-triangle variant="micro" class="shrink-0 text-danger" />
                                                    @endif
                                                    {{ $cell['time'] }}
                                                    @if ($cell['pinned'])
                                                        <flux:icon.lock-closed variant="micro" class="shrink-0 text-ink-muted" />
                                                    @endif
                                                </span>
                                                <span class="block text-xs text-ink-muted">{{ $cell['detail'] }}</span>
                                            </button>
                                        @elseif ($canEdit)
                                            <button
                                                type="button"
                                                wire:key="off-{{ $cellKey }}"
                                                wire:click="edit({{ $row['id'] }}, {{ $day['weekday'] }})"
                                                aria-label="{{ $row['name'] }}, {{ $dayName }}: {{ $hasSchedule && $day['open'] ? 'folga' : 'sem turno' }}. Criar turno"
                                                class="group grid min-h-11 w-full place-items-center rounded-lg text-xs font-medium text-ink-muted hover:bg-forest-50 hover:text-forest-800 focus-visible:outline-2 focus-visible:outline-forest-700"
                                            >
                                                <span class="group-hover:hidden group-focus-visible:hidden">{{ $hasSchedule && $day['open'] ? 'Folga' : '·' }}</span>
                                                <span class="hidden items-center gap-1 group-hover:inline-flex group-focus-visible:inline-flex"><flux:icon.plus variant="micro" /> Turno</span>
                                            </button>
                                        @elseif ($hasSchedule && $day['open'])
                                            <span wire:key="off-{{ $cellKey }}" class="text-xs font-medium text-ink-muted">Folga</span>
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
        <p class="text-xs text-ink-muted">
            Os horários incluem o intervalo obrigatório. Toque num turno para editar{{ $canEdit ? '; no computador, arraste para outra célula (vermelho: ali quebraria regra)' : '' }}.
            Turnos que passam da meia-noite ainda não são aceitos.
        </p>
    @endif

    {{-- Versões publicadas --}}
    @if ($versions !== [])
        <section class="rounded-2xl border border-line bg-surface p-5" aria-labelledby="versoes">
            <h2 id="versoes" class="flex items-center gap-2 font-semibold text-ink"><flux:icon.archive-box variant="mini" class="text-forest-700" /> Versões publicadas</h2>
            <ol class="mt-3 divide-y divide-line text-sm">
                @foreach ($versions as $version)
                    <li wire:key="version-{{ $version['number'] }}" class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="font-medium text-ink">Versão {{ $version['number'] }}{{ $loop->first ? ' · valendo' : '' }}</span>
                        <span class="text-ink-muted">{{ $version['when'] }} por {{ $version['who'] }} · {{ $version['shifts'] }} turnos · <span class="font-mono text-xs" title="Código de conferência do conteúdo">{{ $version['hash'] }}</span></span>
                    </li>
                @endforeach
            </ol>
            <p class="mt-2 text-xs text-ink-muted">Versões publicadas não mudam. O código de conferência prova que o conteúdo é o mesmo da publicação.</p>
        </section>
    @endif

    {{-- Painel de edição --}}
    <flux:modal name="editar-turno" flyout wire:model.self="editorOpen" class="w-full max-w-md">
        @if ($editorOpen)
            @php $preview = $this->editorPreview; @endphp
            <form wire:submit="saveShift" class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ $editingEmployeeId === null ? 'Novo turno' : 'Editar turno' }}</flux:heading>
                    <flux:subheading>O intervalo obrigatório é calculado pelas regras. Ajuste salvo fica travado.</flux:subheading>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="formEmployee" label="Pessoa" class="sm:col-span-2">
                        @foreach ($this->people as $id => $name)
                            <flux:select.option value="{{ $id }}" wire:key="person-{{ $id }}">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model.live="formWeekday" label="Dia" class="sm:col-span-2">
                        @foreach (Weekday::cases() as $weekday)
                            <flux:select.option value="{{ $weekday->value }}" wire:key="weekday-{{ $weekday->value }}">{{ $weekday->label() }}, {{ $weekStart->addDays($weekday->value - 1)->format('d/m') }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input type="time" step="900" wire:model.live.debounce.400ms="formStart" label="Início" />
                    <flux:input type="time" step="900" wire:model.live.debounce.400ms="formEnd" label="Fim" />
                </div>

                <div class="space-y-2" aria-live="polite">
                    @if ($preview['error'])
                        <p class="rounded-lg border border-warning/30 bg-warning-soft p-3 text-sm text-ink" role="alert">{{ $preview['error'] }}</p>
                    @else
                        @if ($preview['summary'])
                            <p class="text-sm text-ink-muted">{{ $preview['summary'] }}.</p>
                        @endif
                        @if ($preview['swap'])
                            <p class="flex gap-2 rounded-lg bg-forest-50 p-3 text-sm text-ink"><flux:icon.arrows-right-left variant="mini" class="shrink-0 text-forest-700" /> {{ $preview['swap'] }}</p>
                        @endif
                        @if ($preview['violations'] !== [])
                            <div class="rh-rise rounded-lg border border-danger/40 bg-danger-soft p-3 text-sm text-ink" role="alert">
                                <p class="flex items-center gap-2 font-semibold"><flux:icon.shield-exclamation variant="mini" class="text-danger" /> Isso quebra regra obrigatória</p>
                                <ul class="mt-1 list-disc space-y-0.5 ps-5">
                                    @foreach ($preview['violations'] as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                                <p class="mt-2 text-xs text-ink-muted">Dá para salvar como rascunho, mas a escala não pode ser publicada assim.</p>
                            </div>
                        @else
                            <p class="flex items-center gap-2 text-sm font-medium text-success"><flux:icon.check-circle variant="mini" /> Nenhuma regra obrigatória quebrada.</p>
                        @endif
                        @if ($preview['warnings'] !== [])
                            <ul class="space-y-0.5 rounded-lg bg-warning-soft p-3 text-sm text-ink">
                                @foreach ($preview['warnings'] as $message)
                                    <li class="flex gap-2"><flux:icon.information-circle variant="micro" class="mt-0.5 shrink-0 text-warning" /> {{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                    <flux:error name="editor" />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <flux:button type="submit" variant="primary" :disabled="(bool) $preview['error']">
                        {{ $preview['violations'] !== [] ? 'Salvar mesmo assim' : 'Salvar turno' }}
                    </flux:button>
                    @if ($editingEmployeeId !== null)
                        <flux:button type="button" variant="ghost" wire:click="removeShift" icon="moon">Virar folga</flux:button>
                    @endif
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">Cancelar</flux:button>
                    </flux:modal.close>
                </div>
            </form>
        @endif
    </flux:modal>
</section>

@php
    use App\Domain\Diagnostics\ScenarioKind;
    use App\Support\BrazilianFormat as Fmt;

    use App\Livewire\Diagnostic\Calculator;

    $result = $this->diagnosis['result'];
    $error = $this->diagnosis['error'];
    $detailed = $mode === Calculator::MODE_DETAILED;

    $inputBase = 'block w-full rounded-lg border border-line bg-surface px-3 py-2 text-ink tabular-nums shadow-xs transition-colors placeholder:text-ink-muted/60 hover:border-forest-200 focus:border-forest-600 focus:outline-none focus:ring-2 focus:ring-forest-600/25';
    $questionTitle = 'flex items-center gap-3 font-display text-lg font-bold text-ink';
    $stepBadge = 'grid size-7 shrink-0 place-items-center rounded-full bg-forest-700 font-sans text-sm font-semibold text-white';
    $linkButton = 'rh-press inline-flex items-center gap-1 rounded-md px-2 py-1 text-sm font-medium text-forest-700 hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700';
@endphp

<div>
    {{-- Abertura --}}
    <section class="mx-auto max-w-6xl px-4 pb-8 pt-12 sm:px-6 sm:pt-16">
        <p class="rh-rise inline-flex items-center gap-2 rounded-full border border-forest-200 bg-forest-50 px-3 py-1 text-sm font-medium text-forest-800">
            <span class="size-1.5 rounded-full bg-cta" aria-hidden="true"></span>
            EC 141/2026 · calculadora grátis, sem cadastro
        </p>
        <h1 class="rh-rise mt-5 max-w-3xl font-display text-4xl font-extrabold leading-[1.05] tracking-tight text-forest-900 sm:text-5xl" style="animation-delay: 60ms">
            Quantos funcionários você precisa na escala 5x2?
        </h1>
        <p class="rh-rise mt-4 max-w-2xl text-lg text-ink-muted" style="animation-delay: 120ms">
            Responda 4 perguntas e veja na hora quantas pessoas faltam e quanto custa resolver.
        </p>
    </section>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:items-start">
        {{-- Formulário --}}
        <form class="space-y-8 rounded-2xl border border-line bg-surface p-5 sm:p-7 lg:col-span-7" wire:submit.prevent aria-label="Dados do diagnóstico">
            @unless ($detailed)
            {{-- Modo rápido: 3 perguntas sobre o funcionamento --}}
            <fieldset wire:key="q-days" class="space-y-3">
                <legend class="{{ $questionTitle }}"><span class="{{ $stepBadge }}">1</span> Em quais dias você abre?</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($weekdays as $weekday)
                        @php $isOpenDay = in_array($weekday->value, $openDays, true); @endphp
                        <button type="button" wire:key="chip-{{ $weekday->value }}" wire:click="toggleOpenDay({{ $weekday->value }})" aria-pressed="{{ $isOpenDay ? 'true' : 'false' }}" aria-label="{{ $weekday->label() }}"
                            @class([
                                'rh-press min-w-14 rounded-lg border px-3 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700',
                                'border-forest-700 bg-forest-700 text-white' => $isOpenDay,
                                'border-line bg-surface text-ink-muted hover:border-forest-200' => ! $isOpenDay,
                            ])>
                            {{ mb_substr($weekday->label(), 0, 3) }}
                        </button>
                    @endforeach
                </div>
            </fieldset>

            <fieldset wire:key="q-hours" class="space-y-3">
                <legend class="{{ $questionTitle }}"><span class="{{ $stepBadge }}">2</span> Que horas abre e fecha?</legend>
                <div class="grid max-w-sm grid-cols-2 gap-3">
                    <label class="text-sm font-medium text-ink-muted">
                        <span class="mb-1 block">Abre às</span>
                        <input type="time" step="900" class="{{ $inputBase }}" wire:model.live.debounce.500ms="opensAt" />
                    </label>
                    <label class="text-sm font-medium text-ink-muted">
                        <span class="mb-1 block">Fecha às</span>
                        <input type="time" step="900" class="{{ $inputBase }}" wire:model.live.debounce.500ms="closesAt" />
                    </label>
                </div>
            </fieldset>

            <fieldset wire:key="q-people" class="space-y-3">
                <legend class="{{ $questionTitle }}"><span class="{{ $stepBadge }}">3</span> Quantas pessoas precisam estar trabalhando ao mesmo tempo?</legend>
                <input type="number" min="1" max="100" inputmode="numeric" class="{{ $inputBase }} max-w-32" wire:model.live.debounce.400ms="peopleAtOnce" aria-describedby="pessoas-ajuda" aria-label="Pessoas trabalhando ao mesmo tempo" />
                <p id="pessoas-ajuda" class="text-sm text-ink-muted">Pense no horário mais movimentado.</p>
            </fieldset>

            <p class="text-sm text-ink-muted">
                O horário muda conforme o dia ou a hora?
                <button type="button" wire:click="useDetailedMode" class="{{ $linkButton }}">
                    Detalhar por dia e faixa <flux:icon.arrow-right variant="micro" />
                </button>
            </p>
            @else
            {{-- Modo detalhado: grade por dia e faixa --}}
            <fieldset wire:key="q-grid" class="space-y-4">
                <legend class="{{ $questionTitle }}"><span class="{{ $stepBadge }}">1</span> Horário e pessoas por faixa</legend>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm text-ink-muted">
                        Para cada dia, quantas pessoas precisam estar trabalhando <em>ao mesmo tempo</em> em cada faixa.
                    </p>
                    <button type="button" wire:click="useSimpleMode" class="{{ $linkButton }}">
                        <flux:icon.arrow-left variant="micro" /> Voltar ao modo rápido
                    </button>
                </div>

                <ul class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
                    @foreach ($weekdays as $weekday)
                        @php
                            $day = $weekday->value;
                            $isOpen = (bool) ($week[$day]['open'] ?? false);
                        @endphp
                        <li wire:key="day-{{ $day }}" class="p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="flex cursor-pointer items-center gap-3 font-semibold">
                                    <input type="checkbox" class="size-4 rounded accent-forest-700" wire:model.live="week.{{ $day }}.open" />
                                    {{ $weekday->label() }}
                                </label>
                                @unless ($isOpen)
                                    <span class="text-sm text-ink-muted">Fechado</span>
                                @endunless
                                @if ($isOpen && $weekday === \App\Domain\Diagnostics\Weekday::Monday)
                                    <button type="button" wire:click="copyMondayToOpenDays" class="rh-press rounded-md px-2 py-1 text-sm font-medium text-forest-700 hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700">
                                        Copiar para os dias abertos
                                    </button>
                                @endif
                            </div>

                            @if ($isOpen)
                                <div class="mt-3 space-y-2">
                                    @foreach (($week[$day]['bands'] ?? []) as $i => $band)
                                        <div wire:key="band-{{ $day }}-{{ $i }}" class="rh-rise grid grid-cols-[1fr_1fr_5.5rem_auto] items-end gap-2">
                                            <label class="text-xs font-medium text-ink-muted">
                                                <span class="mb-1 block">Das</span>
                                                <input type="time" step="900" class="{{ $inputBase }}" wire:model.live.debounce.500ms="week.{{ $day }}.bands.{{ $i }}.start" aria-label="{{ $weekday->label() }}, faixa {{ $i + 1 }}: início" />
                                            </label>
                                            <label class="text-xs font-medium text-ink-muted">
                                                <span class="mb-1 block">Até</span>
                                                <input type="time" step="900" class="{{ $inputBase }}" wire:model.live.debounce.500ms="week.{{ $day }}.bands.{{ $i }}.end" aria-label="{{ $weekday->label() }}, faixa {{ $i + 1 }}: fim" />
                                            </label>
                                            <label class="text-xs font-medium text-ink-muted">
                                                <span class="mb-1 block">Pessoas</span>
                                                <input type="number" min="1" max="100" inputmode="numeric" class="{{ $inputBase }}" wire:model.live.debounce.400ms="week.{{ $day }}.bands.{{ $i }}.people" aria-label="{{ $weekday->label() }}, faixa {{ $i + 1 }}: pessoas" />
                                            </label>
                                            <button type="button" wire:click="removeBand({{ $day }}, {{ $i }})" class="rh-press grid size-10 place-items-center rounded-lg text-ink-muted hover:bg-danger-soft hover:text-danger focus-visible:outline-2 focus-visible:outline-danger" aria-label="Remover faixa {{ $i + 1 }} de {{ $weekday->label() }}">
                                                <flux:icon.x-mark variant="micro" />
                                            </button>
                                        </div>
                                    @endforeach

                                    @if (count($week[$day]['bands'] ?? []) < \App\Livewire\Diagnostic\Calculator::MAX_BANDS_PER_DAY)
                                        <button type="button" wire:click="addBand({{ $day }})" class="rh-press mt-1 inline-flex items-center gap-1 rounded-md px-2 py-1 text-sm font-medium text-forest-700 hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700">
                                            <flux:icon.plus variant="micro" /> Adicionar faixa
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </fieldset>
            @endunless

            {{-- Equipe --}}
            <fieldset wire:key="q-team" class="space-y-3">
                <legend class="{{ $questionTitle }}"><span class="{{ $stepBadge }}">{{ $detailed ? 2 : 4 }}</span> Quantos funcionários você tem hoje?</legend>
                <input type="number" min="0" max="1000" inputmode="numeric" class="{{ $inputBase }} max-w-32" wire:model.live.debounce.400ms="employees" aria-label="Funcionários hoje" />
            </fieldset>

            {{-- Custos: opcional, com valores padrão. wire:ignore.self mantém aberto/fechado entre atualizações. --}}
            <details wire:ignore.self class="group rounded-xl border border-line bg-paper/60">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">
                    <span>
                        <span class="font-semibold text-ink">Ajustar salário e encargos</span>
                        <span class="block text-ink-muted">Usando salário médio de R$ {{ $salary }} e {{ $chargesPercent }}% de encargos</span>
                    </span>
                    <flux:icon.chevron-down variant="micro" class="shrink-0 text-ink-muted transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                </summary>
                <div class="space-y-3 border-t border-line px-4 py-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-medium">
                        <span class="mb-1.5 block">Salário médio</span>
                        <span class="relative block">
                            <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-ink-muted" aria-hidden="true">R$</span>
                            <input type="text" inputmode="decimal" autocomplete="off" class="{{ $inputBase }} pl-10" wire:model.live.debounce.500ms="salary" />
                        </span>
                    </label>
                    <label class="text-sm font-medium">
                        <span class="mb-1.5 block">Encargos sobre a folha</span>
                        <span class="relative block">
                            <input type="number" min="0" max="150" inputmode="numeric" class="{{ $inputBase }} pr-8" wire:model.live.debounce.400ms="chargesPercent" aria-describedby="encargos-ajuda" />
                            <span class="pointer-events-none absolute inset-y-0 right-3 grid place-items-center text-ink-muted" aria-hidden="true">%</span>
                        </span>
                    </label>
                </div>
                <p id="encargos-ajuda" class="text-sm text-ink-muted">
                    Encargos: cerca de 30% no Simples Nacional e 70% no Lucro Presumido ou Real. Seu contador sabe o número exato.
                </p>
                </div>
            </details>
        </form>

        {{-- Resultado: comanda de balcão --}}
        <aside class="lg:sticky lg:top-6 lg:col-span-5" aria-labelledby="resultado-titulo">
            <div class="relative overflow-hidden rounded-2xl border border-line bg-surface shadow-[0_1px_0_#e4dfd6,0_12px_32px_-16px_rgba(15,92,77,0.25)] transition-opacity duration-200" wire:loading.class="opacity-70">
                <div class="bg-forest-700 px-6 py-4 text-white">
                    <h2 id="resultado-titulo" class="font-display text-lg font-bold">Seu diagnóstico</h2>
                    <p class="text-sm text-forest-100">Atualiza enquanto você preenche</p>
                </div>

                {{-- Etapa da lei: 42h vale agora; 40h é a etapa final. --}}
                <fieldset class="flex items-center justify-between gap-3 border-b border-line bg-forest-50 px-6 py-3">
                    <legend class="sr-only">Etapa da lei</legend>
                    <span class="text-sm font-medium text-forest-900" aria-hidden="true">Jornada semanal</span>
                    <div class="inline-flex rounded-lg border border-forest-200 bg-surface p-0.5">
                        @foreach ($stages as $stageOption)
                            <label wire:key="stage-{{ $stageOption->value }}" class="cursor-pointer rounded-md px-3 py-1 text-sm font-semibold text-ink-muted has-checked:bg-forest-700 has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-forest-700">
                                <input type="radio" class="sr-only" name="stage" value="{{ $stageOption->value }}" wire:model.live="stage" />
                                {{ $stageOption->value }} <span class="font-normal">{{ $stageOption === \App\Domain\Diagnostics\LawStage::FortyTwoHours ? 'agora' : 'depois' }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="space-y-5 p-6" aria-live="polite">
                    @if ($error)
                        <div wire:key="error" class="rh-rise rounded-lg border border-warning/30 bg-warning-soft p-4 text-sm text-ink" role="alert">
                            <p class="font-semibold">Falta um detalhe</p>
                            <p class="mt-1">{{ $error }}</p>
                        </div>
                    @elseif ($result->isCovered())
                        <div wire:key="covered-{{ $result->requiredEmployees }}" class="rh-rise">
                            <p class="inline-flex items-center gap-1.5 rounded-full bg-success-soft px-2.5 py-0.5 text-sm font-semibold text-success">
                                <flux:icon.check-circle variant="micro" /> Equipe suficiente
                            </p>
                            <p class="mt-3 font-display text-3xl font-extrabold leading-tight text-forest-900">Sua equipe cobre a 5x2</p>
                            <p class="mt-2 text-ink-muted">
                                Você precisa de pelo menos <strong class="text-ink">{{ $result->requiredEmployees }}</strong>
                                {{ $result->requiredEmployees === 1 ? 'pessoa' : 'pessoas' }} e tem {{ $result->currentEmployees }}.
                                O próximo passo é montar a escala com duas folgas para cada um.
                            </p>
                        </div>
                    @else
                        <div wire:key="hires-{{ $result->hiresNeeded }}-{{ $result->requiredEmployees }}" class="rh-rise">
                            <p class="text-sm font-medium uppercase tracking-wide text-ink-muted">Faltam pelo menos</p>
                            <p class="mt-1 font-display text-6xl font-extrabold leading-none tabular-nums text-forest-900">
                                {{ $result->hiresNeeded }}
                                <span class="text-2xl font-bold">{{ $result->hiresNeeded === 1 ? 'pessoa' : 'pessoas' }}</span>
                            </p>
                            <p class="mt-3 text-ink-muted">
                                Você precisa de <strong class="text-ink">{{ $result->requiredEmployees }}</strong> e tem
                                <strong class="text-ink">{{ $result->currentEmployees }}</strong>. Veja as saídas:
                            </p>
                        </div>

                        <ul class="space-y-3 border-t border-dashed border-line pt-5">
                            @foreach ($result->scenarios() as $scenario)
                                @php
                                    [$title, $detail] = match ($scenario->kind) {
                                        ScenarioKind::Hire => ['Contratar', 'Contratar '.$scenario->quantity.' '.($scenario->quantity === 1 ? 'pessoa' : 'pessoas')],
                                        ScenarioKind::Overtime => ['Hora extra', Fmt::duration($scenario->quantity).' de extra por semana'],
                                        ScenarioKind::ReduceHours => ['Reduzir horário', 'Fechar '.Fmt::duration($scenario->quantity).' a menos por semana'],
                                    };
                                @endphp
                                <li wire:key="scenario-{{ $scenario->kind->value }}-{{ $scenario->quantity }}-{{ $scenario->viable ? 1 : 0 }}" class="rh-rise rounded-xl border p-4 {{ $scenario->viable ? 'border-line' : 'border-danger/20 bg-danger-soft/50' }}">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <h3 class="font-semibold">{{ $title }}</h3>
                                        @if ($scenario->viable && $scenario->kind !== ScenarioKind::ReduceHours)
                                            <p class="text-right font-semibold tabular-nums">
                                                {{ Fmt::money($scenario->monthlyCostCents ?? 0) }}<span class="text-sm font-normal text-ink-muted">/mês</span>
                                            </p>
                                        @elseif (! $scenario->viable)
                                            <span class="rounded-full bg-danger-soft px-2 py-0.5 text-xs font-semibold text-danger">Inviável</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-ink-muted">
                                        {{ $scenario->viable ? $detail : $scenario->reason?->message() }}
                                    </p>
                                    @if ($scenario->viable && $scenario->kind === ScenarioKind::ReduceHours)
                                        <p class="mt-1 text-xs text-ink-muted">Sem custo de folha, mas com perda de horário de atendimento.</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($result)
                        <p class="text-xs text-ink-muted">
                            Estimativa para planejamento, com valores provisórios. Confirme encargos e regras com seu contador.
                        </p>
                    @endif

                    <a href="{{ route('register') }}" class="rh-press flex w-full items-center justify-center gap-2 rounded-xl bg-cta px-5 py-3.5 font-semibold text-ink shadow-sm hover:bg-cta-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">
                        Quer a escala pronta? Gere grátis
                        <flux:icon.arrow-right variant="micro" />
                    </a>
                </div>

                {{-- Lead --}}
                <div class="border-t border-dashed border-line bg-paper/60 p-6">
                    @if ($leadSent)
                        <p wire:key="lead-ok" class="rh-rise flex items-start gap-2 text-sm text-success" role="status">
                            <flux:icon.check-circle variant="mini" class="shrink-0" />
                            Diagnóstico guardado. Vamos falar com você sobre a sua escala 5x2.
                        </p>
                    @else
                        <details wire:ignore.self @if ($errors->hasAny(['email', 'consent'])) open @endif class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-forest-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">
                            Guardar este diagnóstico pelo e-mail
                            <flux:icon.chevron-down variant="micro" class="shrink-0 transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                        </summary>
                        <form wire:submit="saveLead" class="mt-3 space-y-3" novalidate>
                            <label class="block text-sm font-medium">
                                <span class="sr-only">Seu e-mail</span>
                                <input type="email" autocomplete="email" placeholder="seu@email.com.br" class="{{ $inputBase }}" wire:model="email" aria-describedby="lead-erro" />
                            </label>

                            {{-- Armadilha para robôs: fora da tela e fora da navegação por teclado. --}}
                            <div class="absolute -left-[9999px]" aria-hidden="true">
                                <label>Site <input type="text" tabindex="-1" autocomplete="off" wire:model="website" /></label>
                            </div>

                            <label class="flex items-start gap-2 text-xs text-ink-muted">
                                <input type="checkbox" class="mt-0.5 size-4 shrink-0 rounded accent-forest-700" wire:model="consent" />
                                <span>{{ \App\Domain\Diagnostics\Models\DiagnosticLead::CONSENT_TEXT }}</span>
                            </label>

                            <div id="lead-erro" class="text-sm text-danger">
                                @error('email') <p>{{ $message }}</p> @enderror
                                @error('consent') <p>{{ $message }}</p> @enderror
                            </div>

                            <button type="submit" class="rh-press w-full rounded-lg border border-forest-700 px-4 py-2.5 text-sm font-semibold text-forest-700 hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700 disabled:opacity-60" wire:loading.attr="disabled" wire:target="saveLead">
                                <span wire:loading.remove wire:target="saveLead">Guardar diagnóstico</span>
                                <span wire:loading wire:target="saveLead">Guardando…</span>
                            </button>
                        </form>
                        </details>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    {{-- Perguntas frequentes --}}
    <section class="mx-auto mt-20 max-w-3xl px-4 sm:px-6" aria-labelledby="faq-titulo">
        <h2 id="faq-titulo" class="font-display text-2xl font-bold text-forest-900">Perguntas frequentes</h2>
        <div class="mt-6 divide-y divide-line rounded-xl border border-line bg-surface">
            @foreach ($faq as $item)
                <details wire:ignore.self class="group p-5" wire:key="faq-{{ $loop->index }}">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-forest-700">
                        {{ $item['q'] }}
                        <flux:icon.chevron-down variant="micro" class="shrink-0 text-ink-muted transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                    </summary>
                    <p class="mt-3 text-ink-muted">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
</div>

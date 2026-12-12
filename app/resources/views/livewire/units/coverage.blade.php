@php
    use App\Domain\Coverage\UnitCoverage;
    use App\Livewire\Units\Coverage;

    $detailed = $mode === Coverage::MODE_DETAILED;
    $summary = $this->summary;
    $required = $summary['required'];
    $registered = $summary['registered'];
    $missing = $required === null ? 0 : max(0, $required - $registered);
    $canEdit = auth()->user()->can('update', $unit);

    $inputBase = 'block w-full rounded-lg border border-line bg-surface px-3 py-2 text-ink tabular-nums shadow-xs transition-colors placeholder:text-ink-muted/60 hover:border-forest-200 focus:border-forest-600 focus:outline-none focus:ring-2 focus:ring-forest-600/25';
    $questionTitle = 'flex items-center gap-3 font-display text-lg font-bold text-ink';
    $stepBadge = 'grid size-7 shrink-0 place-items-center rounded-full bg-forest-700 font-sans text-sm font-semibold text-white';
    $linkButton = 'rh-press inline-flex items-center gap-1 rounded-md px-2 py-1 text-sm font-medium text-forest-700 hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700';
@endphp

<section class="mx-auto w-full max-w-6xl space-y-6">
    <header>
        <flux:link :href="route('units.index')" wire:navigate class="text-sm">&larr; Unidades</flux:link>
        <flux:heading size="xl" level="1" class="mt-2">Horário e cobertura</flux:heading>
        <flux:subheading>{{ $unit->name }}: quando abre e quantas pessoas cada horário precisa.</flux:subheading>
    </header>

    <livewire:tutorial
        name="cobertura"
        title="Como preencher o horário"
        :steps="[
            'Marque os dias e o horário em que a unidade abre.',
            'Diga quantas pessoas precisam trabalhar ao mesmo tempo, pensando no horário mais cheio.',
            'O movimento muda ao longo do dia? Use “Detalhar por dia e faixa” (ex.: 2 de manhã, 4 no almoço).',
            'Ao lado aparece quantas pessoas a escala 5x2 exige. Salve quando estiver certo.',
        ]"
    />

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        <form wire:submit="save" class="space-y-8 rounded-2xl border border-line bg-surface p-5 sm:p-7 lg:col-span-8" aria-label="Horário e cobertura da unidade">
            <fieldset @disabled(! $canEdit) class="space-y-8">
                @include('livewire.partials.coverage-editor', ['maxBands' => Coverage::MAX_BANDS_PER_DAY])

                {{-- Competências obrigatórias (opcional) --}}
                <fieldset class="space-y-3 border-t border-line pt-6">
                    <legend class="font-semibold text-ink">Precisa de alguém que saiba algo específico? <span class="font-normal text-ink-muted">(opcional)</span></legend>
                    <p class="text-sm text-ink-muted">Ex.: sempre que a loja estiver aberta, pelo menos 1 pessoa que saiba fazer caixa.</p>

                    @foreach ($skillNeeds as $i => $need)
                        <div wire:key="skill-need-{{ $i }}" class="rh-rise flex flex-wrap items-end gap-2">
                            <label class="text-xs font-medium text-ink-muted">
                                <span class="mb-1 block">Pelo menos</span>
                                <input type="number" min="1" max="100" inputmode="numeric" class="{{ $inputBase }} w-20" wire:model.live.debounce.400ms="skillNeeds.{{ $i }}.people" aria-label="Pessoas com a competência {{ $i + 1 }}" />
                            </label>
                            <label class="min-w-48 flex-1 text-xs font-medium text-ink-muted">
                                <span class="mb-1 block">pessoa(s) com a competência</span>
                                <input type="text" list="coverage-skill-options" maxlength="60" class="{{ $inputBase }}" placeholder="ex.: Caixa" wire:model.live.debounce.500ms="skillNeeds.{{ $i }}.skill" aria-label="Competência {{ $i + 1 }}" />
                            </label>
                            <button type="button" wire:click="removeSkillNeed({{ $i }})" class="rh-press grid size-10 place-items-center rounded-lg text-ink-muted hover:bg-danger-soft hover:text-danger focus-visible:outline-2 focus-visible:outline-danger" aria-label="Remover competência {{ $i + 1 }}">
                                <flux:icon.x-mark variant="micro" />
                            </button>
                        </div>
                    @endforeach

                    <datalist id="coverage-skill-options">
                        @foreach ($this->skillOptions as $option)
                            <option value="{{ $option }}"></option>
                        @endforeach
                    </datalist>

                    @if (count($skillNeeds) < UnitCoverage::MAX_SKILL_NEEDS)
                        <button type="button" wire:click="addSkillNeed" class="{{ $linkButton }}">
                            <flux:icon.plus variant="micro" /> Adicionar competência obrigatória
                        </button>
                    @endif
                </fieldset>
            </fieldset>

            <flux:error name="coverage" />

            @if ($canEdit)
                <div class="flex justify-end border-t border-line pt-5">
                    <flux:button type="submit" variant="primary">Salvar horário</flux:button>
                </div>
            @endif
        </form>

        {{-- Conta ao vivo --}}
        <aside class="space-y-4 lg:sticky lg:top-6 lg:col-span-4" aria-labelledby="conta-titulo">
            <div class="overflow-hidden rounded-2xl border border-line bg-surface transition-opacity" wire:loading.class="opacity-70">
                <div class="bg-forest-700 px-5 py-4 text-white">
                    <h2 id="conta-titulo" class="font-display text-lg font-bold">Tamanho da equipe</h2>
                    <p class="text-sm text-forest-100">Quantas pessoas você precisa ter contratadas, na escala 5x2</p>
                </div>

                <div class="space-y-4 p-5" aria-live="polite">
                    @if ($summary['error'])
                        <p class="rounded-lg border border-warning/30 bg-warning-soft p-3 text-sm text-ink" role="alert">{{ $summary['error'] }}</p>
                    @else
                        <p class="text-ink">
                            @if ($summary['atOnce'] !== null)
                                Para ter {{ $summary['atOnce'] }} {{ $summary['atOnce'] === 1 ? 'pessoa' : 'pessoas' }} na loja ao mesmo tempo, a equipe precisa de pelo menos
                            @else
                                Para cobrir este horário, a equipe precisa de pelo menos
                            @endif
                            <strong class="font-display text-3xl font-extrabold text-forest-800">{{ $required }}</strong>
                            {{ $required === 1 ? 'pessoa' : 'pessoas' }}.
                        </p>
                        <p class="text-sm text-ink-muted">
                            A loja aberta soma {{ \App\Support\BrazilianFormat::duration($summary['weeklyMinutes']) }} de trabalho por semana.
                            Cada pessoa faz no máximo {{ \App\Support\BrazilianFormat::duration($summary['weeklyMax']) }} ({{ $dailyLimit }} por dia, {{ $summary['workDays'] }} dias) e folga {{ 7 - $summary['workDays'] }}.
                            Por isso a equipe é maior que o número de pessoas ao mesmo tempo. Esse número não precisa mudar.
                        </p>
                        <p class="text-sm text-ink-muted">
                            {{ $registered === 0 ? 'Nenhuma pessoa ativa cadastrada' : trans_choice(':count pessoa ativa cadastrada|:count pessoas ativas cadastradas', $registered, ['count' => $registered]) }} nesta unidade.
                        </p>

                        @if ($missing > 0)
                            <div class="flex gap-2 rounded-lg bg-warning-soft p-3 text-sm text-ink">
                                <flux:icon.exclamation-triangle variant="mini" class="shrink-0 text-warning" />
                                <span>Faltam {{ trans_choice(':count pessoa|:count pessoas', $missing, ['count' => $missing]) }} para fechar a escala sem hora extra.</span>
                            </div>
                        @else
                            <div class="flex gap-2 rounded-lg bg-success-soft p-3 text-sm text-ink">
                                <flux:icon.check-circle variant="mini" class="shrink-0 text-success" />
                                <span>A equipe cadastrada é suficiente para este horário.</span>
                            </div>
                        @endif

                        @foreach ($summary['skills'] as $skill)
                            <p @class(['flex gap-2 text-sm', 'text-ink' => $skill['available'] >= $skill['people'], 'text-warning' => $skill['available'] < $skill['people']])>
                                @if ($skill['available'] >= $skill['people'])
                                    <flux:icon.check variant="micro" class="mt-0.5 shrink-0 text-success" />
                                @else
                                    <flux:icon.exclamation-triangle variant="micro" class="mt-0.5 shrink-0" />
                                @endif
                                {{ $skill['name'] }}: {{ trans_choice(':count pessoa sabe|:count pessoas sabem', $skill['available'], ['count' => $skill['available']]) }}
                            </p>
                        @endforeach
                    @endif

                    <flux:button size="sm" icon="user-group" :href="route('employees.index')" wire:navigate class="w-full">Ver equipe</flux:button>
                </div>
            </div>
            <p class="px-1 text-xs text-ink-muted">É um piso: o gerador de escalas confirma o número exato considerando o encaixe dos turnos.</p>
        </aside>
    </div>
</section>

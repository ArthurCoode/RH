{{--
    Editor de horário e cobertura da semana (trait App\Livewire\Concerns\EditsWeeklyCoverage).
    Usado no Diagnóstico 5x2 e na cobertura da unidade.

    Espera: $detailed, $weekdays, $openDays, $week, $maxBands e as classes
    $inputBase, $questionTitle, $stepBadge e $linkButton.
--}}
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
    <legend class="{{ $questionTitle }}"><span class="{{ $stepBadge }}">3</span> Quantas pessoas ficam na loja ao mesmo tempo, no horário mais cheio?</legend>
    <input type="number" min="1" max="100" inputmode="numeric" class="{{ $inputBase }} max-w-32" wire:model.live.debounce.400ms="peopleAtOnce" aria-describedby="pessoas-ajuda pessoas-conta" aria-label="Pessoas trabalhando ao mesmo tempo" />
    <p id="pessoas-ajuda" class="text-sm text-ink-muted">Não é o total da equipe. Ex.: 3 pessoas no balcão ao mesmo tempo.</p>
    @php $peopleHelp = $peopleHelp ?? ['explanation' => null, 'warning' => null]; @endphp
    <div id="pessoas-conta" aria-live="polite" class="space-y-2">
        @if ($peopleHelp['warning'])
            <p wire:key="people-warning" class="rh-rise flex gap-2 rounded-lg border border-warning/30 bg-warning-soft p-3 text-sm text-ink" role="alert">
                <flux:icon.exclamation-triangle variant="mini" class="shrink-0 text-warning" />
                <span>{{ $peopleHelp['warning'] }}</span>
            </p>
        @endif
        @if ($peopleHelp['explanation'])
            <p class="flex gap-2 rounded-lg bg-forest-50 p-3 text-sm text-ink">
                <flux:icon.information-circle variant="mini" class="shrink-0 text-forest-700" />
                <span>{{ $peopleHelp['explanation'] }}</span>
            </p>
        @endif
    </div>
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

                        @if (count($week[$day]['bands'] ?? []) < $maxBands)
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

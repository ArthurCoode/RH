@php
    use App\Domain\Employees\Enums\AvailabilityKind;

    $inputBase = 'block w-full rounded-lg border border-line bg-surface px-3 py-2 text-ink tabular-nums shadow-xs focus:border-forest-600 focus:outline-none focus:ring-2 focus:ring-forest-600/25';
@endphp

<section class="mx-auto w-full max-w-4xl space-y-6">
    <header>
        <flux:link :href="route('employees.index')" wire:navigate class="text-sm">&larr; Equipe</flux:link>
        <flux:heading size="xl" level="1" class="mt-2">Disponibilidade de {{ $employee->name }}</flux:heading>
        <flux:subheading>Marque só as exceções. Sem nada marcado, a pessoa pode trabalhar em qualquer horário da loja.</flux:subheading>
    </header>

    <livewire:tutorial
        name="disponibilidade"
        title="Como marcar a disponibilidade"
        :steps="[
            'Escolha o tipo: “Não pode” é respeitado sempre (aula, outro emprego). “Prefere” é atendido quando possível.',
            'Toque nos dias e diga se vale o dia todo ou só um período.',
            'Clique em adicionar. Para mudar, remova o período e marque de novo.',
        ]"
    />

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Adicionar --}}
        <form wire:submit="add" class="space-y-5 rounded-2xl border border-line bg-surface p-5 sm:p-6 lg:col-span-2">
            <fieldset class="space-y-2">
                <legend class="text-sm font-semibold text-ink">Tipo</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($kinds as $option)
                        <label wire:key="kind-{{ $option->value }}" @class([
                            'cursor-pointer rounded-lg border px-3 py-2 text-center text-sm font-semibold transition-colors has-focus-visible:outline-2 has-focus-visible:outline-forest-700',
                            'border-danger bg-danger-soft text-danger' => $kind === $option->value && $option === AvailabilityKind::Unavailable,
                            'border-forest-700 bg-forest-50 text-forest-800' => $kind === $option->value && $option === AvailabilityKind::Preferred,
                            'border-line text-ink-muted hover:border-forest-200' => $kind !== $option->value,
                        ])>
                            <input type="radio" class="sr-only" value="{{ $option->value }}" wire:model.live="kind" />
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="space-y-2">
                <legend class="text-sm font-semibold text-ink">Dias</legend>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($weekdays as $weekday)
                        @php $isSelected = in_array($weekday->value, $selected, true); @endphp
                        <button type="button" wire:key="day-{{ $weekday->value }}" wire:click="toggleDay({{ $weekday->value }})" aria-pressed="{{ $isSelected ? 'true' : 'false' }}" aria-label="{{ $weekday->label() }}" @class([
                            'rh-press min-w-12 rounded-lg border px-2.5 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700',
                            'border-forest-700 bg-forest-700 text-white' => $isSelected,
                            'border-line bg-surface text-ink-muted hover:border-forest-200' => ! $isSelected,
                        ])>{{ mb_substr($weekday->label(), 0, 3) }}</button>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-sm font-semibold text-ink">Período</legend>
                <flux:switch wire:model.live="allDay" label="O dia todo" align="left" />
                @unless ($allDay)
                    <div class="rh-rise grid grid-cols-2 gap-3">
                        <label class="text-sm font-medium text-ink-muted">
                            <span class="mb-1 block">Das</span>
                            <input type="time" step="900" class="{{ $inputBase }}" wire:model="startsAt" />
                        </label>
                        <label class="text-sm font-medium text-ink-muted">
                            <span class="mb-1 block">Até</span>
                            <input type="time" step="900" class="{{ $inputBase }}" wire:model="endsAt" />
                        </label>
                    </div>
                @endunless
            </fieldset>

            <flux:error name="period" />

            <flux:button type="submit" variant="primary" icon="plus" class="w-full">Adicionar</flux:button>
        </form>

        {{-- Semana --}}
        <div class="overflow-hidden rounded-2xl border border-line bg-surface lg:col-span-3">
            <h2 class="border-b border-line px-5 py-3 font-semibold text-ink">Semana de {{ \Illuminate\Support\Str::before($employee->name, ' ') }}</h2>
            <ul class="divide-y divide-line">
                @foreach ($weekdays as $weekday)
                    @php $items = $this->byDay[$weekday->value] ?? []; @endphp
                    <li wire:key="week-{{ $weekday->value }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                        <span class="w-20 shrink-0 text-sm font-semibold text-ink">{{ $weekday->label() }}</span>
                        @if ($items === [])
                            <span class="text-sm text-ink-muted">Livre</span>
                        @else
                            <ul class="flex flex-wrap gap-1.5">
                                @foreach ($items as $item)
                                    <li wire:key="item-{{ $item->id }}" @class([
                                        'inline-flex items-center gap-1 rounded-full py-0.5 ps-2.5 pe-1 text-sm font-medium',
                                        'bg-danger-soft text-danger' => $item->kind === AvailabilityKind::Unavailable,
                                        'bg-forest-50 text-forest-800' => $item->kind === AvailabilityKind::Preferred,
                                    ])>
                                        {{ $item->kind->label() }} {{ $item->periodLabel() }}
                                        <button type="button" wire:click="remove({{ $item->id }})" class="grid size-5 place-items-center rounded-full hover:bg-white/70 focus-visible:outline-2 focus-visible:outline-forest-700" aria-label="Remover: {{ $weekday->label() }}, {{ $item->kind->label() }} {{ $item->periodLabel() }}">
                                            <flux:icon.x-mark variant="micro" class="size-3.5" />
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

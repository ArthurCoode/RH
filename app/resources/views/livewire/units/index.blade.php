<section class="w-full max-w-3xl space-y-8">
    <div>
        <flux:heading size="xl" level="1">{{ __('Units') }}</flux:heading>
        <flux:subheading>{{ __('Stores, branches or service points of your business.') }}</flux:subheading>
    </div>

    <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200" data-test="units-list">
        @forelse ($this->units as $unit)
            <li wire:key="unit-{{ $unit->id }}" class="flex items-center justify-between px-4 py-3">
                <span class="font-medium">{{ $unit->name }}</span>
                <div class="flex flex-wrap items-center justify-end gap-1">
                    @can('viewAny', \App\Domain\Scheduling\Models\Schedule::class)
                        <flux:button size="sm" variant="ghost" icon="calendar-days" :href="route('schedules.show', $unit)" wire:navigate>
                            Escala
                        </flux:button>
                    @endcan
                    <flux:button size="sm" variant="ghost" icon="clock" :href="route('units.coverage', $unit)" wire:navigate>
                        Horário e cobertura
                    </flux:button>
                    <flux:button size="sm" variant="ghost" :href="route('units.edit', $unit)" wire:navigate>
                        {{ __('Edit') }}
                    </flux:button>
                </div>
            </li>
        @empty
            <li class="px-4 py-6 text-center text-sm text-zinc-500">{{ __('No units yet.') }}</li>
        @endforelse
    </ul>

    @can('create', \App\Domain\Companies\Models\Unit::class)
        <form wire:submit="create" class="flex items-end gap-3">
            <flux:input wire:model="name" :label="__('New unit')" :placeholder="__('e.g. Downtown store')" class="flex-1" />
            <flux:button type="submit" variant="primary">{{ __('Add') }}</flux:button>
        </form>
    @endcan
</section>

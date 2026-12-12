<section class="w-full max-w-xl space-y-6">
    <div>
        <flux:link :href="route('units.index')" wire:navigate class="text-sm">&larr; {{ __('Units') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-2">{{ $unit->name }}</flux:heading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="name" :label="__('Name')" required :disabled="auth()->user()->cannot('update', $unit)" />

        @can('update', $unit)
            <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
        @endcan
    </form>
</section>

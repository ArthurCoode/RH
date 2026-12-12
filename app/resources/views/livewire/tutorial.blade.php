<div>
    @if ($open)
        <section wire:key="tutorial-open" class="rh-rise relative rounded-2xl border border-forest-200 bg-forest-50 p-5 sm:p-6" aria-labelledby="tutorial-{{ $name }}">
            <div class="flex items-start justify-between gap-4">
                <h2 id="tutorial-{{ $name }}" class="flex items-center gap-2 font-display text-lg font-bold text-forest-900">
                    <flux:icon.light-bulb variant="mini" class="text-cta-hover" />
                    {{ $title }}
                </h2>
                <button type="button" wire:click="dismiss" class="rh-press grid size-8 shrink-0 place-items-center rounded-lg text-forest-800 hover:bg-forest-100 focus-visible:outline-2 focus-visible:outline-forest-700" aria-label="Fechar o tutorial">
                    <flux:icon.x-mark variant="micro" />
                </button>
            </div>

            <ol class="mt-4 grid gap-3 sm:grid-cols-2 {{ count($steps) > 3 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
                @foreach ($steps as $i => $step)
                    <li class="flex gap-3 rounded-xl bg-surface p-4 text-sm text-ink">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-forest-700 text-xs font-semibold text-white" aria-hidden="true">{{ $i + 1 }}</span>
                        <span>{{ $step }}</span>
                    </li>
                @endforeach
            </ol>

            <div class="mt-4 flex justify-end">
                <button type="button" wire:click="dismiss" class="rh-press rounded-lg bg-forest-700 px-4 py-2 text-sm font-semibold text-white hover:bg-forest-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">
                    Entendi
                </button>
            </div>
        </section>
    @else
        <button type="button" wire:key="tutorial-closed" wire:click="reopen" class="rh-press inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm font-medium text-forest-700 hover:bg-forest-50 focus-visible:outline-2 focus-visible:outline-forest-700">
            <flux:icon.question-mark-circle variant="micro" />
            Como funciona?
        </button>
    @endif
</div>

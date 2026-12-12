@php
    $steps = (new \App\Domain\Onboarding\SetupChecklist)->steps();
    $ready = \App\Domain\Onboarding\SetupChecklist::isReady($steps);
    $doneCount = count(array_filter($steps, fn ($step) => $step->done));
    $next = collect($steps)->first(fn ($step) => ! $step->done && $step->available);
    $company = app(\App\Domain\Companies\Tenancy\CurrentCompany::class)->get();
    $canManage = auth()->user()->can('create', \App\Domain\Employees\Models\Employee::class);
    $firstName = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <header>
            <p class="text-sm font-medium text-ink-muted">{{ $company->displayName() }}</p>
            <h1 class="mt-1 font-display text-3xl font-extrabold tracking-tight text-forest-900">Olá, {{ $firstName }}!</h1>
        </header>

        <livewire:tutorial
            name="painel"
            title="Como o RH na Mão funciona"
            :steps="[
                'Diga quando a loja abre e quantas pessoas cada horário precisa.',
                'Cadastre sua equipe. Dá para colar a lista direto da planilha.',
                'Clique em gerar: a escala sai com duas folgas para cada pessoa e dentro das regras.',
                'Publique. Cada funcionário vê a própria escala no celular.',
            ]"
        />

        @if ($ready)
            <div class="rh-rise flex gap-3 rounded-2xl border border-success/30 bg-success-soft p-5 text-ink" role="status">
                <flux:icon.check-badge class="shrink-0 text-success" />
                <div>
                    <p class="font-semibold">Tudo configurado.</p>
                    <p class="mt-0.5 text-sm text-ink-muted">Horário, equipe e primeira escala prontos. Gere as próximas semanas pela tela de escala.</p>
                </div>
            </div>
        @elseif ($next === $steps[count($steps) - 1] && $canManage)
            <div class="rh-rise flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-forest-200 bg-forest-50 p-5 text-ink" role="status">
                <div class="flex gap-3">
                    <flux:icon.sparkles class="shrink-0 text-forest-700" />
                    <div>
                        <p class="font-semibold">Tudo pronto para a primeira escala.</p>
                        <p class="mt-0.5 text-sm text-ink-muted">Horário, cobertura e equipe estão cadastrados. Falta só gerar.</p>
                    </div>
                </div>
                <a href="{{ route('schedules.index') }}" wire:navigate class="rh-press rounded-lg bg-forest-700 px-4 py-2 text-sm font-semibold text-white hover:bg-forest-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">Gerar escala</a>
            </div>
        @endif

        <section class="rounded-2xl border border-line bg-surface" aria-labelledby="primeiros-passos">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line p-5 sm:p-6">
                <div>
                    <h2 id="primeiros-passos" class="font-display text-xl font-bold text-ink">Primeiros passos</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ $doneCount }} de {{ count($steps) }} concluídos</p>
                </div>
                <div class="h-2 w-full max-w-48 overflow-hidden rounded-full bg-forest-50" role="progressbar" aria-label="Progresso da configuração" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ $doneCount }}">
                    <div class="h-full rounded-full bg-forest-600 transition-[width] duration-500 motion-reduce:transition-none" style="width: {{ round($doneCount / count($steps) * 100) }}%"></div>
                </div>
            </div>

            <ol class="divide-y divide-line">
                @foreach ($steps as $i => $step)
                    @php $isNext = $next === $step; @endphp
                    <li @class(['flex items-start gap-4 p-5 sm:px-6', 'bg-forest-50/60' => $isNext])>
                        @if ($step->done)
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-success-soft text-success">
                                <flux:icon.check variant="micro" />
                                <span class="sr-only">Concluído:</span>
                            </span>
                        @else
                            <span @class([
                                'grid size-8 shrink-0 place-items-center rounded-full border text-sm font-semibold',
                                'border-forest-700 bg-forest-700 text-white' => $isNext,
                                'border-line text-ink-muted' => ! $isNext,
                            ])>{{ $i + 1 }}</span>
                        @endif

                        <div class="min-w-0 flex-1">
                            <p @class(['font-semibold', 'text-ink-muted line-through decoration-line' => $step->done, 'text-ink' => ! $step->done])>
                                {{ $step->title }}
                            </p>
                            <p class="mt-0.5 text-sm text-ink-muted">{{ $step->description }}</p>
                        </div>

                        @if ($step->available && $step->href && $canManage)
                            <a href="{{ $step->href }}" wire:navigate @class([
                                'rh-press shrink-0 rounded-lg px-3 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700',
                                'bg-forest-700 text-white hover:bg-forest-800' => $isNext,
                                'text-forest-700 hover:bg-forest-50' => ! $isNext,
                            ])>{{ $step->action }}</a>
                        @elseif (! $step->available)
                            <span class="shrink-0 rounded-full bg-paper px-2.5 py-1 text-xs font-semibold text-ink-muted">Em breve</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts::app>

@php
    use App\Support\BrazilianFormat as Fmt;

    $ruleSet = $this->ruleSet;
    $current = $ruleSet->currentStage();
    $parameters = $ruleSet->parameters();
@endphp

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout heading="Regras de jornada" subheading="Os números que o RH na Mão usa para montar e conferir as escalas.">
        <div class="my-6 space-y-6">
            @if ($ruleSet->reviewed_at === null)
                <flux:callout variant="warning" icon="exclamation-triangle" heading="Padrão provisório">
                    <flux:callout.text>
                        Estas regras ainda não foram revisadas por advogado trabalhista ou contador.
                        Confira com o seu contador antes de usar as escalas para valer.
                    </flux:callout.text>
                </flux:callout>
            @endif

            <dl class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface text-sm">
                <div class="flex justify-between gap-4 px-4 py-3">
                    <dt class="text-ink-muted">Jornada semanal em vigor</dt>
                    <dd class="font-semibold text-ink">{{ Fmt::duration($parameters->weeklyMaxMinutes) }}</dd>
                </div>
                <div class="flex justify-between gap-4 px-4 py-3">
                    <dt class="text-ink-muted">Dias de trabalho por semana</dt>
                    <dd class="font-semibold text-ink">{{ $parameters->workDaysPerWeek }} (escala 5x2)</dd>
                </div>
                <div class="flex justify-between gap-4 px-4 py-3">
                    <dt class="text-ink-muted">Jornada normal por dia</dt>
                    <dd class="font-semibold text-ink">até {{ Fmt::duration($parameters->dailyNormalMaxMinutes) }}</dd>
                </div>
                <div class="flex justify-between gap-4 px-4 py-3">
                    <dt class="text-ink-muted">Hora extra por dia</dt>
                    <dd class="font-semibold text-ink">até {{ Fmt::duration($parameters->dailyOvertimeMaxMinutes) }}</dd>
                </div>
                <div class="flex justify-between gap-4 px-4 py-3">
                    <dt class="text-ink-muted">Adicional de hora extra</dt>
                    <dd class="font-semibold text-ink">{{ $parameters->overtimePremiumPercent }}%</dd>
                </div>
                <div class="flex justify-between gap-4 px-4 py-3">
                    <dt class="text-ink-muted">Descanso entre um dia e o seguinte</dt>
                    <dd class="font-semibold text-ink">mínimo {{ Fmt::duration($ruleSet->interShiftRestMinutes()) }}</dd>
                </div>
                @foreach ($ruleSet->breaks() as $break)
                    <div class="flex justify-between gap-4 px-4 py-3">
                        <dt class="text-ink-muted">Intervalo para jornada acima de {{ Fmt::duration($break['above_minutes']) }}</dt>
                        <dd class="font-semibold text-ink">{{ Fmt::duration($break['break_minutes']) }}</dd>
                    </div>
                @endforeach
            </dl>

            <div>
                <h3 class="text-sm font-semibold text-ink">Etapas da redução da jornada</h3>
                <ul class="mt-2 space-y-1 text-sm text-ink-muted">
                    @foreach ($stages as $stage)
                        <li class="flex items-center gap-2">
                            @if ($stage === $current)
                                <span class="rounded-full bg-forest-50 px-2 py-0.5 text-xs font-semibold text-forest-800">Em vigor</span>
                            @else
                                <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-semibold text-ink-muted">Próxima</span>
                            @endif
                            {{ $stage->label() }}: até {{ Fmt::duration($ruleSet->parameters($stage)->dailyNormalMaxMinutes) }} por dia
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="text-xs text-ink-muted">
                Fonte: {{ $ruleSet->source }}.
                {{ $ruleSet->isSystemDefault() ? 'Padrão do sistema' : 'Ajuste da sua empresa' }}@if ($ruleSet->version > 0), versão {{ $ruleSet->version }}, vigente desde {{ $ruleSet->valid_from->format('d/m/Y') }}@endif.
                @if ($ruleSet->reviewed_at) Revisado em {{ $ruleSet->reviewed_at->format('d/m/Y') }}. @endif
            </p>
        </div>
    </x-settings.layout>
</section>

@php
    use App\Domain\Employees\Import\ImportPreview;
    use App\Domain\Employees\Import\SheetParser;
    use App\Livewire\Employees\Import;
    use App\Support\BrazilianFormat as Fmt;

    $inPreview = $step === Import::STEP_PREVIEW;
    $placeholder = "Nome\tCargo\tHoras por semana\tCompetências\nMaria da Silva\tAtendente\t42\tCaixa, Abertura\nJoão Souza\tRepositor\t36\tEstoque";
@endphp

<section class="mx-auto w-full max-w-5xl space-y-6">
    <header>
        <flux:link :href="route('employees.index')" wire:navigate class="text-sm">&larr; Equipe</flux:link>
        <flux:heading size="xl" level="1" class="mt-2">Colar da planilha</flux:heading>
        <flux:subheading>Traga a equipe toda de uma vez, direto do Excel ou do Google Planilhas.</flux:subheading>
    </header>

    <livewire:tutorial
        name="importacao"
        title="Como importar sua equipe"
        :steps="[
            'Na planilha, selecione as linhas com nome, cargo, horas por semana e competências. Só o nome é obrigatório.',
            'Copie (Ctrl+C) e cole aqui (Ctrl+V). Pode incluir a linha de títulos.',
            'Confira a prévia: linhas com problema aparecem marcadas e não entram.',
            'Clique em importar. Depois dá para editar qualquer pessoa.',
        ]"
    />

    {{-- Etapas --}}
    <ol class="flex items-center gap-3 text-sm font-medium" aria-label="Etapas da importação">
        <li @class(['flex items-center gap-2', 'text-forest-800' => ! $inPreview, 'text-ink-muted' => $inPreview])>
            <span @class(['grid size-6 place-items-center rounded-full text-xs font-semibold', 'bg-forest-700 text-white' => ! $inPreview, 'bg-success-soft text-success' => $inPreview])>
                @if ($inPreview) <flux:icon.check variant="micro" class="size-3.5" /> @else 1 @endif
            </span>
            Colar
        </li>
        <li aria-hidden="true" class="h-px w-8 bg-line"></li>
        <li @class(['flex items-center gap-2', 'text-forest-800' => $inPreview, 'text-ink-muted' => ! $inPreview]) @if ($inPreview) aria-current="step" @endif>
            <span @class(['grid size-6 place-items-center rounded-full text-xs font-semibold', 'bg-forest-700 text-white' => $inPreview, 'border border-line' => ! $inPreview])>2</span>
            Conferir e importar
        </li>
    </ol>

    @unless ($inPreview)
        <div class="grid gap-6 lg:grid-cols-3">
            <form wire:submit="showPreview" class="space-y-4 rounded-2xl border border-line bg-surface p-5 sm:p-6 lg:col-span-2">
                <flux:field>
                    <flux:label>Cole aqui as linhas da planilha</flux:label>
                    <flux:textarea
                        wire:model="text"
                        rows="10"
                        class="font-mono text-sm"
                        :placeholder="$placeholder"
                        spellcheck="false"
                    />
                    <flux:error name="text" />
                </flux:field>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-sm font-medium text-forest-700 hover:bg-forest-50 focus-within:outline-2 focus-within:outline-forest-700">
                        <flux:icon.arrow-up-tray variant="micro" />
                        <span>ou envie um arquivo CSV</span>
                        <input type="file" accept=".csv,text/csv,text/plain" wire:model="file" class="sr-only" />
                    </label>
                    <flux:button type="submit" variant="primary" icon-trailing="arrow-right">Ver prévia</flux:button>
                </div>
                <div wire:loading wire:target="file" class="text-sm text-ink-muted">Lendo o arquivo...</div>
                <flux:error name="file" />
            </form>

            <aside class="space-y-3 rounded-2xl border border-line bg-paper p-5 text-sm text-ink-muted">
                <h2 class="font-semibold text-ink">Colunas aceitas</h2>
                <ol class="list-inside list-decimal space-y-1">
                    @foreach (SheetParser::TEMPLATE_HEADER as $column)
                        <li>{{ $column }}@if ($loop->first) <span class="font-semibold text-ink">(obrigatório)</span>@endif</li>
                    @endforeach
                </ol>
                <p>Sem a coluna de horas, usamos {{ Fmt::duration($this->defaultWeeklyMinutes) }} por semana. Competências podem vir separadas por vírgula.</p>
                <flux:button size="sm" icon="arrow-down-tray" :href="route('employees.template')">Baixar modelo (CSV)</flux:button>
            </aside>
        </div>
    @else
        @php
            $preview = $this->preview;
            $rows = $preview['rows'];
            $validCount = count(array_filter($rows, fn ($row) => $row->isValid()));
            $errorCount = count($rows) - $validCount;
            $duplicateCount = count(array_filter($rows, fn ($row) => $row->isValid() && $row->duplicate !== null));
            $toImport = $skipDuplicates ? $validCount - $duplicateCount : $validCount;
        @endphp

        @if ($preview['error'])
            <flux:callout variant="danger" icon="exclamation-triangle" heading="{{ $preview['error'] }}" />
            <flux:button wire:click="backToInput" icon="arrow-left">Voltar e corrigir</flux:button>
        @else
            {{-- Resumo --}}
            <div class="grid gap-3 sm:grid-cols-3" aria-live="polite">
                <div class="rounded-xl border border-line bg-surface p-4">
                    <p class="text-sm text-ink-muted">Prontas para importar</p>
                    <p class="font-display text-2xl font-bold text-success">{{ $validCount }}</p>
                </div>
                <div class="rounded-xl border border-line bg-surface p-4">
                    <p class="text-sm text-ink-muted">Com problema (não entram)</p>
                    <p @class(['font-display text-2xl font-bold', 'text-danger' => $errorCount > 0, 'text-ink-muted' => $errorCount === 0])>{{ $errorCount }}</p>
                </div>
                <div class="rounded-xl border border-line bg-surface p-4">
                    <p class="text-sm text-ink-muted">Nome repetido</p>
                    <p @class(['font-display text-2xl font-bold', 'text-warning' => $duplicateCount > 0, 'text-ink-muted' => $duplicateCount === 0])>{{ $duplicateCount }}</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <caption class="sr-only">Prévia da importação</caption>
                    <thead class="border-b border-line bg-paper text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Linha</th>
                            <th scope="col" class="px-4 py-3">Nome</th>
                            <th scope="col" class="px-4 py-3">Cargo</th>
                            <th scope="col" class="px-4 py-3">Horas</th>
                            <th scope="col" class="px-4 py-3">Competências</th>
                            <th scope="col" class="px-4 py-3">Situação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            <tr wire:key="row-{{ $row->row->line }}" @class(['bg-danger-soft/50' => ! $row->isValid(), 'bg-warning-soft/50' => $row->isValid() && $row->duplicate])>
                                <td class="px-4 py-3 tabular-nums text-ink-muted">{{ $row->row->line }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $row->row->name !== '' ? $row->row->name : '—' }}</td>
                                <td class="px-4 py-3">{{ $row->row->roleTitle !== '' ? $row->row->roleTitle : '—' }}</td>
                                <td class="px-4 py-3 tabular-nums">
                                    @if ($row->draft)
                                        {{ Fmt::duration($row->draft->weeklyMinutes) }}@if ($row->usedDefaultHours) <span class="text-ink-muted">(padrão)</span>@endif
                                    @else
                                        {{ $row->row->weeklyHours !== '' ? $row->row->weeklyHours : '—' }}
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $row->row->skills !== [] ? implode(', ', $row->row->skills) : '—' }}</td>
                                <td class="px-4 py-3">
                                    @if (! $row->isValid())
                                        <span class="inline-flex items-start gap-1.5 text-danger">
                                            <flux:icon.x-circle variant="micro" class="mt-0.5 shrink-0" />
                                            <span>{{ implode(' ', $row->errors) }}</span>
                                        </span>
                                    @elseif ($row->duplicate === ImportPreview::DUPLICATE_EXISTING)
                                        <span class="inline-flex items-start gap-1.5 text-warning">
                                            <flux:icon.exclamation-triangle variant="micro" class="mt-0.5 shrink-0" />
                                            Já está na equipe
                                        </span>
                                    @elseif ($row->duplicate === ImportPreview::DUPLICATE_IN_SHEET)
                                        <span class="inline-flex items-start gap-1.5 text-warning">
                                            <flux:icon.exclamation-triangle variant="micro" class="mt-0.5 shrink-0" />
                                            Repetido na planilha
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-success">
                                            <flux:icon.check-circle variant="micro" /> Pronta
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form wire:submit="import" class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-line bg-surface p-5">
                <div class="flex flex-wrap items-end gap-5">
                    @if ($this->units->count() > 1)
                        <flux:select wire:model="unitId" label="Unidade" class="min-w-48">
                            @foreach ($this->units as $unit)
                                <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif
                    @if ($duplicateCount > 0)
                        <flux:checkbox wire:model.live="skipDuplicates" label="Pular nomes repetidos" />
                    @endif
                    <flux:error name="unitId" />
                </div>

                <div class="flex gap-2">
                    <flux:button type="button" wire:click="backToInput" variant="ghost" icon="arrow-left">Voltar</flux:button>
                    <flux:button type="submit" variant="primary" :disabled="$toImport === 0">
                        {{ $toImport === 0 ? 'Nada para importar' : trans_choice('Importar :count pessoa|Importar :count pessoas', $toImport, ['count' => $toImport]) }}
                    </flux:button>
                </div>
            </form>
        @endif
    @endunless
</section>

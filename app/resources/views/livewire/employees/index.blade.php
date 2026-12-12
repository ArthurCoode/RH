@php
    use App\Livewire\Employees\Index;
    use App\Support\BrazilianFormat as Fmt;

    $hasFilters = $search !== '' || $status !== Index::STATUS_ACTIVE || $unitFilter !== '' || $skillFilter !== '';
    $multipleUnits = $this->units->count() > 1;
@endphp

<section class="mx-auto w-full max-w-5xl space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">Equipe</flux:heading>
            <flux:subheading>Quem trabalha em cada unidade e o que cada pessoa sabe fazer.</flux:subheading>
        </div>

        @can('create', \App\Domain\Employees\Models\Employee::class)
            <div class="flex flex-wrap gap-2">
                <flux:button icon="table-cells" :href="route('employees.import')" wire:navigate>Colar da planilha</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="create">Adicionar pessoa</flux:button>
            </div>
        @endcan
    </header>

    @if ($this->totalCount === 0)
        {{-- Estado vazio: os dois caminhos para começar --}}
        <div class="rounded-2xl border border-dashed border-forest-200 bg-surface p-8 text-center sm:p-12">
            <span class="mx-auto grid size-12 place-items-center rounded-full bg-forest-50 text-forest-700">
                <flux:icon.user-group />
            </span>
            <h2 class="mt-4 font-display text-xl font-bold text-ink">Sua equipe ainda está vazia</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">
                Tem a lista numa planilha? Copie as linhas e cole aqui: leva menos de um minuto.
                Se forem poucas pessoas, adicione uma a uma.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-2">
                <flux:button variant="primary" icon="table-cells" :href="route('employees.import')" wire:navigate>Colar da planilha</flux:button>
                <flux:button icon="plus" wire:click="create">Adicionar uma pessoa</flux:button>
            </div>
        </div>
    @else
        {{-- Busca e filtros --}}
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-56 flex-1">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Buscar por nome ou cargo" aria-label="Buscar por nome ou cargo" clearable />
            </div>
            <flux:select wire:model.live="status" aria-label="Situação" class="max-w-40">
                <flux:select.option value="{{ Index::STATUS_ACTIVE }}">Ativos</flux:select.option>
                <flux:select.option value="{{ Index::STATUS_INACTIVE }}">Desativados</flux:select.option>
                <flux:select.option value="todos">Todos</flux:select.option>
            </flux:select>
            @if ($multipleUnits)
                <flux:select wire:model.live="unitFilter" aria-label="Unidade" class="max-w-48">
                    <flux:select.option value="">Todas as unidades</flux:select.option>
                    @foreach ($this->units as $unit)
                        <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
            @if ($this->skillOptions->isNotEmpty())
                <flux:select wire:model.live="skillFilter" aria-label="Competência" class="max-w-48">
                    <flux:select.option value="">Todas as competências</flux:select.option>
                    @foreach ($this->skillOptions as $skill)
                        <flux:select.option value="{{ $skill->id }}">{{ $skill->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        <div class="relative">
            <div wire:loading.delay.class="opacity-60" wire:target="search,status,unitFilter,skillFilter,clearFilters,deactivate,reactivate" class="overflow-hidden rounded-2xl border border-line bg-surface transition-opacity">
                <p class="border-b border-line px-5 py-3 text-sm text-ink-muted" aria-live="polite">
                    {{ trans_choice(':count pessoa|:count pessoas', $this->employees->count(), ['count' => $this->employees->count()]) }}
                    @if ($hasFilters)
                        · <button type="button" wire:click="clearFilters" class="font-medium text-forest-700 underline-offset-2 hover:underline">limpar filtros</button>
                    @endif
                </p>

                <ul class="divide-y divide-line" data-test="employees-list">
                    @forelse ($this->employees as $employee)
                        <li wire:key="employee-{{ $employee->id }}" @class(['flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4', 'bg-paper/70' => ! $employee->active])>
                            <flux:avatar :name="$employee->name" size="sm" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-ink">
                                    {{ $employee->name }}
                                    @unless ($employee->active)
                                        <span class="ms-1 rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-semibold text-ink-muted">Desativado</span>
                                    @endunless
                                </p>
                                <p class="text-sm text-ink-muted">
                                    {{ $employee->role_title ?? 'Sem cargo' }}
                                    · {{ Fmt::duration($employee->contract_weekly_minutes) }}/semana
                                    @if ($multipleUnits) · {{ $employee->unit->name }} @endif
                                </p>
                                @if ($employee->skills->isNotEmpty())
                                    <ul class="mt-2 flex flex-wrap gap-1.5" aria-label="Competências">
                                        @foreach ($employee->skills as $skill)
                                            <li class="rounded-full bg-forest-50 px-2.5 py-0.5 text-xs font-medium text-forest-800">{{ $skill->name }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            @can('update', $employee)
                                <div class="flex shrink-0 items-center gap-1">
                                    @if ($employee->active)
                                        <flux:button size="sm" variant="ghost" icon="calendar-days" :href="route('employees.availability', $employee)" wire:navigate>Disponibilidade</flux:button>
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $employee->id }})">Editar</flux:button>
                                        <flux:dropdown position="bottom" align="end">
                                            <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Mais ações para {{ $employee->name }}" />
                                            <flux:menu>
                                                <flux:menu.item icon="user-minus" wire:click="deactivate({{ $employee->id }})">Desativar</flux:menu.item>
                                            </flux:menu>
                                        </flux:dropdown>
                                    @else
                                        <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="reactivate({{ $employee->id }})">Reativar</flux:button>
                                    @endif
                                </div>
                            @endcan
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-ink-muted">
                            Ninguém encontrado com esses filtros.
                            <button type="button" wire:click="clearFilters" class="font-medium text-forest-700 underline-offset-2 hover:underline">Limpar filtros</button>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    {{-- Painel lateral: criar ou editar --}}
    <flux:modal name="employee-form" variant="flyout" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Editar pessoa' : 'Adicionar pessoa' }}</flux:heading>
                <flux:text class="mt-1">Só o nome e as horas são obrigatórios.</flux:text>
            </div>

            <flux:input wire:model="name" label="Nome" placeholder="ex.: Maria da Silva" autocomplete="off" required />
            <flux:input wire:model="roleTitle" label="Cargo" placeholder="ex.: Atendente" autocomplete="off" />

            @if ($multipleUnits)
                <flux:select wire:model="unitId" label="Unidade">
                    @foreach ($this->units as $unit)
                        <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <flux:error name="unitId" />
            @endif

            <flux:input wire:model="weeklyHours" label="Horas por semana (contrato)" inputmode="decimal" description="Ex.: 42, 36 ou 36:30. Meio período também vale." required class="max-w-40" />

            {{-- Competências: etiquetas criadas ao digitar --}}
            <flux:field>
                <flux:label>Competências</flux:label>
                <flux:description>O que a pessoa sabe fazer. Digite e tecle Enter.</flux:description>
                @if ($skills !== [])
                    <ul class="flex flex-wrap gap-1.5">
                        @foreach ($skills as $i => $skill)
                            <li wire:key="skill-chip-{{ $i }}-{{ $skill }}" class="inline-flex items-center gap-1 rounded-full bg-forest-50 py-0.5 ps-2.5 pe-1 text-sm font-medium text-forest-800">
                                {{ $skill }}
                                <button type="button" wire:click="removeSkill({{ $i }})" class="grid size-5 place-items-center rounded-full hover:bg-forest-100 focus-visible:outline-2 focus-visible:outline-forest-700" aria-label="Remover {{ $skill }}">
                                    <flux:icon.x-mark variant="micro" class="size-3.5" />
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="flex gap-2">
                    <flux:input wire:model="skillInput" wire:keydown.enter.prevent="addSkill" list="skill-suggestions" placeholder="ex.: Caixa" autocomplete="off" aria-label="Nova competência" />
                    <flux:button type="button" wire:click="addSkill" icon="plus" aria-label="Adicionar competência" />
                </div>
                <datalist id="skill-suggestions">
                    @foreach ($this->skillOptions as $option)
                        <option value="{{ $option->name }}"></option>
                    @endforeach
                </datalist>
                <flux:error name="skills" />
            </flux:field>

            <details class="group rounded-xl border border-line" @if ($salary !== '' || $hiredOn !== '') open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-ink focus-visible:outline-2 focus-visible:outline-forest-700">
                    Salário e admissão (opcional)
                    <flux:icon.chevron-down variant="micro" class="text-ink-muted transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                </summary>
                <div class="space-y-4 border-t border-line px-4 py-4">
                    <flux:input wire:model="salary" label="Salário mensal" inputmode="decimal" placeholder="2.500,00" description="Usado só para estimar custos. Fica visível para donos e gerentes." />
                    <flux:input wire:model="hiredOn" type="date" label="Data de admissão" />
                </div>
            </details>

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $editingId ? 'Salvar alterações' : 'Adicionar' }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>

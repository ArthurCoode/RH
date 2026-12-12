<?php

namespace App\Livewire\Units;

use App\Domain\Companies\Models\Unit;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('Editar unidade')]
class Edit extends Component
{
    public Unit $unit;

    #[Validate('required|string|min:2|max:120')]
    public string $name = '';

    /**
     * $unit chega pelo route model binding, já filtrado pela empresa ativa:
     * a unidade de outra empresa nem é encontrada (404).
     */
    public function mount(Unit $unit): void
    {
        $this->authorize('view', $unit);

        $this->unit = $unit;
        $this->name = $unit->name;
    }

    public function save(): void
    {
        $this->authorize('update', $this->unit);

        $this->validate();

        $this->unit->update(['name' => trim($this->name)]);

        Flux::toast(variant: 'success', text: __('Unit updated.'));
    }

    public function render(): View
    {
        return view('livewire.units.edit');
    }
}

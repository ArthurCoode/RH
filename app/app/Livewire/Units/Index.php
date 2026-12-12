<?php

namespace App\Livewire\Units;

use App\Domain\Companies\Models\Unit;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('Unidades')]
class Index extends Component
{
    #[Validate('required|string|min:2|max:120')]
    public string $name = '';

    /**
     * Unidades da empresa ativa: o filtro por empresa vem do CompanyScope.
     *
     * @return Collection<int, Unit>
     */
    #[Computed]
    public function units(): Collection
    {
        return Unit::query()->orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('create', Unit::class);

        $this->validate();

        Unit::query()->create([
            'name' => trim($this->name),
            'timezone' => Unit::DEFAULT_TIMEZONE,
        ]);

        $this->reset('name');
        unset($this->units);

        Flux::toast(variant: 'success', text: __('Unit created.'));
    }

    public function render(): View
    {
        return view('livewire.units.index');
    }
}

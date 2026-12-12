<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Tutorial curto ("Como funciona") para as telas mais trabalhosas.
 *
 * Uso: <livewire:tutorial name="painel" title="..." :steps="['...', '...']" />
 *
 * Fechado, vira um botão discreto para reabrir. O estado fica salvo no usuário,
 * então vale em qualquer aparelho. Use só onde a tela realmente pede ajuda.
 */
class Tutorial extends Component
{
    #[Locked]
    public string $name = '';

    #[Locked]
    public string $title = '';

    /** @var list<string> */
    #[Locked]
    public array $steps = [];

    public bool $open = true;

    public function mount(): void
    {
        $this->open = ! $this->user()->hasDismissedTutorial($this->name);
    }

    public function dismiss(): void
    {
        $this->user()->dismissTutorial($this->name);
        $this->open = false;
    }

    public function reopen(): void
    {
        $this->user()->reopenTutorial($this->name);
        $this->open = true;
    }

    public function render(): View
    {
        return view('livewire.tutorial');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

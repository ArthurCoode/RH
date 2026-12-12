<?php

namespace App\Livewire\Settings;

use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Rules\Models\RuleSet;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Regras em uso": só leitura. A empresa vê quais números o sistema aplica,
 * de onde vêm e desde quando valem.
 */
#[Title('Regras de jornada')]
class Rules extends Component
{
    #[Computed]
    public function ruleSet(): RuleSet
    {
        return app(CurrentRuleSet::class)->for(app(CurrentCompany::class)->id());
    }

    public function render(): View
    {
        return view('livewire.settings.rules', [
            'stages' => LawStage::cases(),
        ]);
    }
}

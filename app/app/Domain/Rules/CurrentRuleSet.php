<?php

namespace App\Domain\Rules;

use App\Domain\Rules\Models\RuleSet;
use Carbon\CarbonInterface;

/**
 * Qual versão de regras vale para uma empresa numa data:
 * 1. a versão própria da empresa (contador ajustou), se houver;
 * 2. senão, o padrão do sistema publicado;
 * 3. senão (banco ainda sem versão publicada), o padrão do config, sem salvar.
 */
final class CurrentRuleSet
{
    public function for(?int $companyId, ?CarbonInterface $on = null): RuleSet
    {
        $on ??= now();

        $query = RuleSet::query()
            ->whereDate('valid_from', '<=', $on)
            ->orderByDesc('valid_from')
            ->orderByDesc('version');

        if ($companyId !== null) {
            $own = (clone $query)->where('company_id', $companyId)->first();

            if ($own !== null) {
                return $own;
            }
        }

        return (clone $query)->whereNull('company_id')->first() ?? $this->unpublishedDefault();
    }

    private function unpublishedDefault(): RuleSet
    {
        return new RuleSet([
            'company_id' => null,
            'version' => 0,
            'valid_from' => now()->startOfDay(),
            'rules' => DefaultRules::fromConfig(),
            'source' => DefaultRules::source(),
            'reviewed_at' => DefaultRules::reviewedAt(),
        ]);
    }
}

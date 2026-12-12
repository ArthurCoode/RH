<?php

namespace App\Domain\Rules;

use App\Domain\Rules\Models\RuleSet;
use Illuminate\Support\Facades\DB;

/**
 * Publica o config/jornada.php como nova versão do padrão do sistema.
 * Idempotente: se nada mudou desde a última versão, não cria outra.
 */
final class PublishDefaultRuleSet
{
    /**
     * @return array{rule_set: RuleSet, created: bool}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $latest = RuleSet::query()->whereNull('company_id')->orderByDesc('version')->lockForUpdate()->first();
            $rules = DefaultRules::fromConfig();

            if ($latest !== null
                && $latest->rules == $rules
                && $latest->source === DefaultRules::source()
                && $latest->reviewed_at?->toDateString() === DefaultRules::reviewedAt()) {
                return ['rule_set' => $latest, 'created' => false];
            }

            $ruleSet = RuleSet::query()->create([
                'company_id' => null,
                'version' => ($latest->version ?? 0) + 1,
                'valid_from' => now()->toDateString(),
                'rules' => $rules,
                'source' => DefaultRules::source(),
                'reviewed_at' => DefaultRules::reviewedAt(),
            ]);

            return ['rule_set' => $ruleSet, 'created' => true];
        });
    }
}

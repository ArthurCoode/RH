<?php

namespace App\Domain\Rules\Models;

use App\Domain\Diagnostics\DiagnosticParameters;
use App\Domain\Diagnostics\LawStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Versão das regras de jornada. company_id NULL = padrão do sistema.
 *
 * Não usa BelongsToCompany de propósito: o padrão do sistema não pertence a
 * nenhuma empresa. Quem busca regras usa CurrentRuleSet, que filtra por empresa.
 *
 * @property int $id
 * @property int|null $company_id
 * @property int $version
 * @property Carbon $valid_from
 * @property array<string, mixed> $rules
 * @property string $source
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'version', 'valid_from', 'rules', 'source', 'reviewed_at'])]
class RuleSet extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'valid_from' => 'date',
            'rules' => 'array',
            'reviewed_at' => 'date',
        ];
    }

    /**
     * Versões não são editadas: mudar uma regra cria uma versão nova.
     */
    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Uma versão de regras não pode ser alterada. Publique uma nova versão.');
        });
    }

    public function isSystemDefault(): bool
    {
        return $this->company_id === null;
    }

    public function currentStage(): LawStage
    {
        $stage = $this->rules['current_stage'] ?? null;

        return LawStage::tryFrom(is_string($stage) ? $stage : '') ?? LawStage::FortyTwoHours;
    }

    public function parameters(?LawStage $stage = null): DiagnosticParameters
    {
        $stage ??= $this->currentStage();
        $stageRules = $this->rules['stages'][$stage->value] ?? [];

        return new DiagnosticParameters(
            weeklyMaxMinutes: (int) ($stageRules['weekly_max_minutes'] ?? 0),
            dailyNormalMaxMinutes: (int) ($stageRules['daily_normal_max_minutes'] ?? 0),
            workDaysPerWeek: (int) ($this->rules['work_days_per_week'] ?? 0),
            dailyOvertimeMaxMinutes: (int) ($this->rules['daily_overtime_max_minutes'] ?? 0),
            overtimePremiumPercent: (int) ($this->rules['overtime_premium_percent'] ?? 0),
        );
    }
}

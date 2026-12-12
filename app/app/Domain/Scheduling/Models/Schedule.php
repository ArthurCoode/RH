<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Rules\Models\RuleSet;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Policies\SchedulePolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Escala de uma semana (segunda a domingo) de uma unidade.
 * status: rascunho ou publicada (igual à última versão em schedule_versions).
 *
 * @property int $id
 * @property int $company_id
 * @property int $unit_id
 * @property Carbon $week_start
 * @property int|null $rule_set_id
 * @property ScheduleStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Unit $unit
 * @property-read RuleSet|null $ruleSet
 * @property-read ScheduleRun|null $latestRun
 * @property-read ScheduleVersion|null $latestVersion
 */
#[Fillable(['unit_id', 'week_start', 'rule_set_id', 'status'])]
#[UsePolicy(SchedulePolicy::class)]
class Schedule extends Model
{
    use BelongsToCompany;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'status' => ScheduleStatus::class,
        ];
    }

    /**
     * Data de um dia da semana da escala (1 = segunda ... 7 = domingo).
     */
    public function dateFor(int $weekday): CarbonInterface
    {
        return $this->week_start->copy()->addDays($weekday - 1);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<RuleSet, $this>
     */
    public function ruleSet(): BelongsTo
    {
        return $this->belongsTo(RuleSet::class);
    }

    /**
     * @return HasMany<ScheduleRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(ScheduleRun::class);
    }

    /**
     * @return HasOne<ScheduleRun, $this>
     */
    public function latestRun(): HasOne
    {
        return $this->hasOne(ScheduleRun::class)->latestOfMany('id');
    }

    /**
     * @return HasMany<ScheduleVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ScheduleVersion::class);
    }

    /**
     * @return HasOne<ScheduleVersion, $this>
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(ScheduleVersion::class)->latestOfMany('number');
    }

    /**
     * @return HasMany<Shift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }
}

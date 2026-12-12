<?php

namespace App\Domain\Coverage\Models;

use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Models\Skill;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mínimo de pessoas numa faixa de um dia. Sem skill_id: total de pessoas.
 * Com skill_id: quantas dessas pessoas precisam ter a competência.
 *
 * @property int $id
 * @property int $company_id
 * @property int $unit_id
 * @property Weekday $weekday
 * @property int $start_minute
 * @property int $end_minute
 * @property int|null $skill_id
 * @property int $min_people
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Skill|null $skill
 */
#[Fillable(['unit_id', 'weekday', 'start_minute', 'end_minute', 'skill_id', 'min_people'])]
class CoverageNeed extends Model
{
    use BelongsToCompany;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => Weekday::class,
            'start_minute' => 'integer',
            'end_minute' => 'integer',
            'skill_id' => 'integer',
            'min_people' => 'integer',
        ];
    }

    public function toBand(): CoverageBand
    {
        return new CoverageBand($this->weekday, $this->start_minute, $this->end_minute, $this->min_people);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Skill, $this>
     */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}

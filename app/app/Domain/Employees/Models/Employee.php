<?php

namespace App\Domain\Employees\Models;

use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Employees\Policies\EmployeePolicy;
use App\Models\User;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Funcionário de uma unidade. Nunca é apagado pela tela: é desativado, para
 * que escalas e históricos antigos continuem apontando para ele.
 *
 * @property int $id
 * @property int $company_id
 * @property int $unit_id
 * @property int|null $user_id
 * @property string $name
 * @property string|null $role_title
 * @property int $contract_weekly_minutes
 * @property int|null $monthly_salary_cents
 * @property Carbon|null $hired_on
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Unit $unit
 * @property-read Collection<int, Skill> $skills
 * @property-read Collection<int, Availability> $availabilities
 */
#[Fillable(['unit_id', 'name', 'role_title', 'contract_weekly_minutes', 'monthly_salary_cents', 'hired_on', 'active'])]
#[UseFactory(EmployeeFactory::class)]
#[UsePolicy(EmployeePolicy::class)]
class Employee extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const int MAX_WEEKLY_MINUTES = 44 * 60;

    public const int MIN_WEEKLY_MINUTES = 60;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contract_weekly_minutes' => 'integer',
            'monthly_salary_cents' => 'integer',
            'hired_on' => 'date',
            'active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('name');
    }

    /**
     * @return HasMany<Availability, $this>
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class)->orderBy('weekday')->orderBy('start_minute');
    }
}

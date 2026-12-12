<?php

namespace App\Domain\Companies\Models;

use App\Domain\Companies\Policies\UnitPolicy;
use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Models\Employee;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Loja, filial ou ponto de atendimento de uma empresa.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $timezone
 * @property array<string, mixed>|null $opening_hours
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'timezone', 'opening_hours'])]
#[UseFactory(UnitFactory::class)]
#[UsePolicy(UnitPolicy::class)]
class Unit extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    public const string DEFAULT_TIMEZONE = 'America/Sao_Paulo';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
        ];
    }

    /**
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * @return HasMany<CoverageNeed, $this>
     */
    public function coverageNeeds(): HasMany
    {
        return $this->hasMany(CoverageNeed::class);
    }
}

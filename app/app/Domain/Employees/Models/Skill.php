<?php

namespace App\Domain\Employees\Models;

use App\Domain\Companies\Tenancy\BelongsToCompany;
use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * O que a pessoa sabe fazer: caixa, abertura, cozinha... Criada ao digitar.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name'])]
#[UseFactory(SkillFactory::class)]
class Skill extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<SkillFactory> */
    use HasFactory;

    public const int MAX_LENGTH = 60;

    public const int MAX_PER_EMPLOYEE = 10;

    /**
     * " caixa  rápido " → "Caixa rápido".
     */
    public static function normalizeName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
    }

    /**
     * Encontra a competência da empresa ativa sem diferenciar maiúsculas, ou a cria.
     */
    public static function findOrCreateByName(string $name): self
    {
        $name = self::normalizeName($name);

        return self::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
            ?? self::query()->create(['name' => $name]);
    }

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    public static function idsForNames(array $names): array
    {
        $ids = [];

        foreach ($names as $name) {
            if (self::normalizeName($name) !== '') {
                $ids[] = self::findOrCreateByName($name)->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return BelongsToMany<Employee, $this>
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class);
    }
}

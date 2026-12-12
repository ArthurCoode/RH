<?php

namespace Database\Factories;

use App\Domain\Companies\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Sempre informe a empresa: Unit::factory()->for($company)->create().
 * Sem empresa explícita, usa a empresa ativa (ou lança MissingCompanyContext).
 *
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Loja '.fake()->unique()->city(),
            'timezone' => Unit::DEFAULT_TIMEZONE,
        ];
    }
}

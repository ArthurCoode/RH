<?php

namespace Database\Factories;

use App\Domain\Companies\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'legal_name' => $name.' Ltda',
            'trade_name' => $name,
            'cnpj' => fake()->unique()->numerify('##############'),
            'plan' => 'free',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Domain\Employees\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Informe a empresa: Skill::factory()->for($company)->create().
 *
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    protected $model = Skill::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Caixa', 'Abertura', 'Fechamento', 'Cozinha', 'Estoque', 'Atendimento']),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Informe a unidade: Employee::factory()->for($unit)->create().
 * A empresa vem da unidade.
 *
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role_title' => fake()->randomElement(['Atendente', 'Caixa', 'Repositor', 'Padeiro']),
            'contract_weekly_minutes' => 42 * 60,
            'monthly_salary_cents' => null,
            'hired_on' => null,
            'active' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Employee $employee): void {
            if ($employee->getAttribute('company_id') === null && $employee->getAttribute('unit_id') !== null) {
                $employee->company_id = Unit::withoutGlobalScopes()->findOrFail($employee->unit_id)->company_id;
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}

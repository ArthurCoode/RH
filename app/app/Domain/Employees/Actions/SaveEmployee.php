<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\EmployeeDraft;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use Illuminate\Support\Facades\DB;

/**
 * Cria ou atualiza um funcionário da empresa ativa, com as competências.
 * Competência nova é criada na hora (etiqueta criada ao digitar).
 */
final class SaveEmployee
{
    public function handle(EmployeeDraft $draft, Unit $unit, ?Employee $employee = null): Employee
    {
        return DB::transaction(function () use ($draft, $unit, $employee): Employee {
            $employee ??= new Employee(['active' => true]);

            $employee->fill([
                'unit_id' => $unit->id,
                'name' => $draft->name,
                'role_title' => $draft->roleTitle,
                'contract_weekly_minutes' => $draft->weeklyMinutes,
                'monthly_salary_cents' => $draft->salaryCents,
                'hired_on' => $draft->hiredOn,
            ])->save();

            $employee->skills()->sync(Skill::idsForNames($draft->skills));

            return $employee;
        });
    }
}

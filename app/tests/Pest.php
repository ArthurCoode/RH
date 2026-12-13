<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Coverage\SkillNeed;
use App\Domain\Coverage\UnitCoverage;
use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

function configureSolver(): string
{
    $secret = str_repeat('k', 48);

    config([
        'services.solver.url' => 'http://solver.test',
        'services.solver.secret' => $secret,
        'services.solver.callback_url' => null,
    ]);

    return $secret;
}

/**
 * @return array{owner: User, company: Company, unit: Unit, employees: Collection<int, Employee>}
 */
function companyReadyToSchedule(int $people = 4): array
{
    $owner = User::factory()->create();
    $company = app(RegisterCompanyOwner::class)->handle($owner, 'Padaria');
    app(CurrentCompany::class)->set($company);

    $unit = Unit::query()->firstOrFail();
    $caixa = Skill::findOrCreateByName('Caixa');

    $bands = [];
    foreach (range(1, 6) as $day) {
        $bands[] = new CoverageBand(Weekday::from($day), 420, 1140, 2);
    }
    app(UnitCoverage::class)->save($unit, $bands, [new SkillNeed($caixa->id, 1)]);

    $employees = collect(range(1, $people))->map(fn (int $i) => Employee::factory()->for($unit)->create([
        'name' => "Pessoa {$i}",
        'contract_weekly_minutes' => 2520,
    ]));
    $employees->first()?->skills()->attach($caixa->id);

    return ['owner' => $owner, 'company' => $company, 'unit' => $unit, 'employees' => $employees];
}

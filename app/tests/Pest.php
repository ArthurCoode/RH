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

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Liga o serviço de escalas nos testes (o HTTP é sempre falso: Http::fake).
 */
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
 * Empresa com uma unidade pronta para gerar escala: segunda a sábado das 07:00 às 19:00
 * com 2 pessoas (1 no caixa) e $people pessoas ativas.
 *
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

<?php

namespace Database\Seeders;

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Membership;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Coverage\SkillNeed;
use App\Domain\Coverage\UnitCoverage;
use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Actions\SaveEmployee;
use App\Domain\Employees\EmployeeDraft;
use App\Domain\Employees\Models\Skill;
use App\Domain\Rules\PublishDefaultRuleSet;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados de DESENVOLVIMENTO. Nunca rodar em produção.
 *
 * Contas (senha de todas: "password", padrão do UserFactory):
 * - dono@padaria.test      dono da "Padaria Demo" (2 unidades; a "Loja Centro" já tem
 *                          horário, cobertura e 6 funcionários)
 * - funcionario@padaria.test  funcionário da "Padaria Demo"
 * - dono@mercado.test      dono do "Mercado Demo" (outra empresa, para testar isolamento)
 */
class DatabaseSeeder extends Seeder
{
    public function run(RegisterCompanyOwner $registerCompanyOwner, CurrentCompany $currentCompany, PublishDefaultRuleSet $publishRules): void
    {
        $publishRules->handle();

        $bakeryOwner = User::factory()->create(['name' => 'Dona da Padaria', 'email' => 'dono@padaria.test']);
        $bakery = $registerCompanyOwner->handle($bakeryOwner, 'Padaria Demo');
        $currentCompany->runAs($bakery, fn () => $this->seedBakeryTeam(Unit::query()->create(['name' => 'Loja Centro'])));

        $employee = User::factory()->create(['name' => 'Funcionário da Padaria', 'email' => 'funcionario@padaria.test']);
        Membership::query()->create([
            'user_id' => $employee->id,
            'company_id' => $bakery->id,
            'role' => MembershipRole::Employee,
        ]);

        $marketOwner = User::factory()->create(['name' => 'Dono do Mercado', 'email' => 'dono@mercado.test']);
        $market = $registerCompanyOwner->handle($marketOwner, 'Mercado Demo');
        $currentCompany->runAs($market, fn () => Unit::query()->create(['name' => 'Mercado Bairro Alto']));

        $this->command->info(sprintf('Empresas: %d. Senha das contas demo: "password".', Company::query()->count()));
    }

    /**
     * Segunda a sábado, das 7h às 19h, com 3 pessoas ao mesmo tempo e sempre alguém no caixa.
     */
    private function seedBakeryTeam(Unit $unit): void
    {
        $bands = array_map(
            fn (Weekday $day) => new CoverageBand($day, 7 * 60, 19 * 60, 3),
            array_filter(Weekday::cases(), fn (Weekday $day) => $day !== Weekday::Sunday),
        );

        $caixa = Skill::findOrCreateByName('Caixa');
        app(UnitCoverage::class)->save($unit, $bands, [new SkillNeed($caixa->id, 1)]);

        $team = [
            ['Ana Paula Ribeiro', 'Gerente de loja', '42', ['Caixa', 'Abertura']],
            ['Bruno Carvalho', 'Padeiro', '42', ['Forno', 'Abertura']],
            ['Carla Mendes', 'Atendente', '42', ['Caixa']],
            ['Diego Fernandes', 'Atendente', '36', ['Caixa', 'Fechamento']],
            ['Elaine Costa', 'Confeiteira', '42', ['Forno']],
            ['Fábio Lima', 'Repositor', '30', ['Estoque', 'Fechamento']],
        ];

        foreach ($team as [$name, $role, $hours, $skills]) {
            app(SaveEmployee::class)->handle(EmployeeDraft::fromInput($name, $role, $hours, skills: $skills), $unit);
        }
    }
}

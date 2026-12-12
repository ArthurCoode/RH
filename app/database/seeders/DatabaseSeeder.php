<?php

namespace Database\Seeders;

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Membership;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados de DESENVOLVIMENTO. Nunca rodar em produção.
 *
 * Contas (senha de todas: "password", padrão do UserFactory):
 * - dono@padaria.test      dono da "Padaria Demo" (2 unidades)
 * - funcionario@padaria.test  funcionário da "Padaria Demo"
 * - dono@mercado.test      dono do "Mercado Demo" (outra empresa, para testar isolamento)
 */
class DatabaseSeeder extends Seeder
{
    public function run(RegisterCompanyOwner $registerCompanyOwner, CurrentCompany $currentCompany): void
    {
        $bakeryOwner = User::factory()->create(['name' => 'Dona da Padaria', 'email' => 'dono@padaria.test']);
        $bakery = $registerCompanyOwner->handle($bakeryOwner, 'Padaria Demo');
        $currentCompany->runAs($bakery, fn () => Unit::query()->create(['name' => 'Loja Centro']));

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
}

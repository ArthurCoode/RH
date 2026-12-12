<?php

namespace App\Domain\Companies\Actions;

use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Membership;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cadastro inicial: cria a empresa, vincula o usuário como dono e cria a primeira unidade.
 */
final readonly class RegisterCompanyOwner
{
    public const string FIRST_UNIT_NAME = 'Unidade principal';

    public function __construct(private CurrentCompany $currentCompany) {}

    public function handle(User $owner, string $companyName): Company
    {
        return DB::transaction(function () use ($owner, $companyName): Company {
            $company = Company::query()->create([
                'legal_name' => $companyName,
                'trade_name' => $companyName,
            ]);

            Membership::query()->create([
                'user_id' => $owner->id,
                'company_id' => $company->id,
                'role' => MembershipRole::Owner,
            ]);

            $this->currentCompany->runAs($company, fn () => Unit::query()->create([
                'name' => self::FIRST_UNIT_NAME,
                'timezone' => Unit::DEFAULT_TIMEZONE,
            ]));

            return $company;
        });
    }
}

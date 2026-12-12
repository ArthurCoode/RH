<?php

namespace App\Domain\Companies\Tenancy;

use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;

/**
 * Empresa ativa durante uma requisição ou um job.
 *
 * Registrada como "scoped" no container: o Laravel descarta a instância ao fim
 * de cada requisição e de cada job da fila, então o contexto nunca vaza de um
 * job para o próximo no mesmo worker.
 */
final class CurrentCompany
{
    private ?Company $company = null;

    private ?MembershipRole $role = null;

    public function set(Company $company, ?MembershipRole $role = null): void
    {
        $this->company = $company;
        $this->role = $role;
    }

    public function forget(): void
    {
        $this->company = null;
        $this->role = null;
    }

    public function has(): bool
    {
        return $this->company !== null;
    }

    public function get(): Company
    {
        return $this->company ?? throw MissingCompanyContext::create();
    }

    public function id(): int
    {
        return $this->get()->id;
    }

    /**
     * Papel do usuário na empresa ativa; null em contextos de sistema (jobs, comandos).
     */
    public function role(): ?MembershipRole
    {
        return $this->role;
    }

    /**
     * Executa $callback com $company ativa e restaura o contexto anterior depois,
     * mesmo se o callback lançar exceção.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runAs(Company $company, callable $callback): mixed
    {
        $previousCompany = $this->company;
        $previousRole = $this->role;

        $this->set($company);

        try {
            return $callback();
        } finally {
            $this->company = $previousCompany;
            $this->role = $previousRole;
        }
    }
}

<?php

namespace App\Domain\Companies\Tenancy;

use App\Domain\Companies\Models\Company;
use Closure;

/**
 * Middleware de job: reativa a empresa antes de o job rodar.
 *
 * Uso no job:
 *     public function middleware(): array
 *     {
 *         return [new WithCompanyContext($this->companyId)];
 *     }
 *
 * Jobs rodam fora da requisição, sem usuário logado; sem isso, qualquer
 * consulta a um modelo da empresa lançaria MissingCompanyContext.
 */
final readonly class WithCompanyContext
{
    public function __construct(private int $companyId) {}

    public function handle(object $job, Closure $next): mixed
    {
        $company = Company::query()->findOrFail($this->companyId);

        return app(CurrentCompany::class)->runAs($company, fn () => $next($job));
    }
}

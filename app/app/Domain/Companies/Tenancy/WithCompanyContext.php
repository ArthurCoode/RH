<?php

namespace App\Domain\Companies\Tenancy;

use App\Domain\Companies\Models\Company;
use Closure;

final readonly class WithCompanyContext
{
    public function __construct(private int $companyId) {}

    public function handle(object $job, Closure $next): mixed
    {
        $company = Company::query()->findOrFail($this->companyId);

        return app(CurrentCompany::class)->runAs($company, fn () => $next($job));
    }
}

<?php

namespace App\Domain\Companies\Tenancy;

use App\Domain\Companies\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Para todo modelo com coluna company_id.
 *
 * - Consultas: filtradas pela empresa ativa (CompanyScope).
 * - Criação: company_id preenchido com a empresa ativa quando vier vazio.
 * - Gravação de registro de outra empresa com uma empresa ativa: CrossCompanyWrite.
 *
 * Contextos de sistema (seeders, comandos) podem gravar sem empresa ativa,
 * desde que informem company_id de forma explícita.
 *
 * @mixin Model
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::saving(function (Model $model): void {
            $current = app(CurrentCompany::class);

            if ($model->getAttribute('company_id') === null) {
                $model->setAttribute('company_id', $current->id());

                return;
            }

            if ($current->has() && (int) $model->getAttribute('company_id') !== $current->id()) {
                throw CrossCompanyWrite::create($model::class, (int) $model->getAttribute('company_id'), $current->id());
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

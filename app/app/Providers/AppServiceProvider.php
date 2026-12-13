<?php

namespace App\Providers;

use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Http\Middleware\SetCurrentCompany;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // "scoped": uma instância por requisição e por job da fila (ADR 0003).
        $this->app->scoped(CurrentCompany::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();

        // As requisições de atualização do Livewire (/livewire/update) também
        // precisam da empresa ativa para reidratar modelos da empresa.
        Livewire::addPersistentMiddleware([SetCurrentCompany::class]);
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

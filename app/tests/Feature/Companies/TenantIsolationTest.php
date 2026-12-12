<?php

use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/*
| Teste de isolamento gerado a partir das rotas.
|
| Percorre TODA rota GET com o middleware "company" e, logado como alguém da
| empresa A, tenta ver dados da empresa B:
| - rotas com parâmetro (ex.: units/{unit}) recebem o registro de B → 404
|   (o escopo nem encontra o registro; a policy é uma segunda barreira, não a primeira);
| - rotas sem parâmetro não podem exibir nenhum marcador de B.
|
| Rota nova com parâmetro de um modelo novo? Adicione o modelo em
| $resourceFactories. O teste falha de propósito até isso ser feito.
*/

/**
 * @return array<string, Closure(Company): Model>
 */
function resourceFactories(): array
{
    return [
        'unit' => fn (Company $company) => Unit::factory()->for($company)->create(['name' => 'MARCADOR-SECRETO-B']),
        'employee' => fn (Company $company) => Employee::factory()
            ->for(Unit::factory()->for($company)->create(['name' => 'MARCADOR-SECRETO-B']))
            ->create(['name' => 'MARCADOR-SECRETO-B', 'role_title' => 'MARCADOR-SECRETO-B']),
    ];
}

/**
 * @return list<RouteDefinition>
 */
function companyScopedGetRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route) => in_array('company', $route->gatherMiddleware(), true))
        ->filter(fn (RouteDefinition $route) => in_array('GET', $route->methods(), true))
        ->values()
        ->all();
}

it('protects every company route against cross-company access', function () {
    $companyB = Company::factory()->create(['trade_name' => 'EMPRESA-SECRETA-B']);

    // Todos os dados de B existem ANTES de qualquer requisição: assim as rotas de
    // lista também teriam o que vazar (um vazamento nelas exibiria o marcador).
    $recordsOfB = array_map(fn (Closure $factory) => $factory($companyB), resourceFactories());

    $userA = User::factory()->memberOf()->create();

    $routes = companyScopedGetRoutes();
    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        $parameters = [];

        foreach ($route->parameterNames() as $name) {
            $record = $recordsOfB[$name]
                ?? throw new LogicException("Rota [{$route->uri()}]: adicione o parâmetro [{$name}] em resourceFactories().");

            $parameters[$name] = $record->getKey();
        }

        $response = $this->actingAs($userA)->get(route($route->getName(), $parameters));

        if ($parameters !== []) {
            expect($response->status())->toBe(404, "Rota [{$route->uri()}] encontrou um registro da empresa B (esperado 404 pelo escopo).");
        } else {
            // Atalhos como /escala redirecionam: segue e confere a página de destino.
            if ($response->isRedirect()) {
                $response = $this->actingAs($userA)->get((string) $response->headers->get('Location'));
            }

            $response->assertOk()
                ->assertDontSee('EMPRESA-SECRETA-B')
                ->assertDontSee('MARCADOR-SECRETO-B');
        }
    }
});

<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Livewire\Tutorial;
use App\Models\User;

it('greets the owner and lists the setup steps with progress', function () {
    $user = User::factory()->create(['name' => 'Joana Souza']);
    app(RegisterCompanyOwner::class)->handle($user, 'Padaria da Joana');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Olá, Joana!')
        ->assertSee('Primeiros passos')
        ->assertSee('2 de 5 concluídos')
        ->assertSee('Ver unidades')
        ->assertSee('Gerar escala')
        ->assertSeeLivewire(Tutorial::class);
});

it('serves the product under Portuguese URLs', function () {
    expect(route('dashboard', absolute: false))->toBe('/painel')
        ->and(route('units.index', absolute: false))->toBe('/unidades')
        ->and(route('profile.edit', absolute: false))->toBe('/configuracoes/perfil')
        ->and(config('fortify.home'))->toBe('/painel');
});

it('no longer ships the dark mode appearance page', function () {
    $user = User::factory()->memberOf()->create();

    $this->actingAs($user)->get('/settings/appearance')->assertNotFound();
    $this->actingAs($user)->get(route('dashboard'))->assertDontSee('class="dark"', false);
});

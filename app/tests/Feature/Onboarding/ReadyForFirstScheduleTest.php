<?php

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Models\Employee;
use App\Livewire\Employees\Import;
use App\Livewire\Units\Coverage;
use App\Models\User;
use Livewire\Livewire;

it('takes a new 10-person store from sign up to ready-to-generate', function () {
    $this->post(route('register.store'), [
        'name' => 'Joana Souza',
        'email' => 'joana@padaria.test',
        'company_name' => 'Padaria da Joana',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'joana@padaria.test')->sole();
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee('2 de 5 concluídos')
        ->assertSee('Informar horário')
        ->assertDontSee('Tudo pronto para a primeira escala');

    $unit = Unit::query()->sole();

    $this->get(route('units.coverage', $unit))->assertOk();
    Livewire::test(Coverage::class, ['unit' => $unit])
        ->set('opensAt', '07:00')
        ->set('closesAt', '19:00')
        ->set('peopleAtOnce', '3')
        ->call('save')
        ->assertHasNoErrors();

    $names = ['Ana', 'Bruno', 'Carla', 'Diego', 'Elaine', 'Fábio', 'Gabi', 'Hugo', 'Íris', 'João'];
    $pasted = "Nome\tCargo\tHoras\tCompetências\n".implode("\n", array_map(
        fn (string $name, int $i) => "{$name} Silva\tAtendente\t42\t".($i % 2 === 0 ? 'Caixa' : 'Estoque'),
        $names,
        array_keys($names),
    ));

    $this->get(route('employees.import'))->assertOk();
    Livewire::test(Import::class)
        ->set('text', $pasted)
        ->call('showPreview')
        ->assertSee('Importar 10 pessoas')
        ->call('import');

    expect(Employee::query()->active()->count())->toBe(10);

    $this->get(route('dashboard'))
        ->assertSee('4 de 5 concluídos')
        ->assertSee('Tudo pronto para a primeira escala');

    Livewire::test(Coverage::class, ['unit' => $unit])
        ->assertSee('A equipe cadastrada é suficiente para este horário.');
});

<?php

use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Http\Middleware\SetCurrentCompany;
use App\Livewire\Units\Edit;
use App\Livewire\Units\Index;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->memberOf($this->company)->create();
});

it('lists only units of the active company', function () {
    Unit::factory()->for($this->company)->create(['name' => 'Loja Centro']);
    Unit::factory()->for(Company::factory())->create(['name' => 'Loja Concorrente']);

    $this->actingAs($this->owner)->get(route('units.index'))
        ->assertOk()
        ->assertSee('Loja Centro')
        ->assertDontSee('Loja Concorrente');
});

it('lets the owner create a unit', function () {
    $this->actingAs($this->owner)->get(route('units.index'));

    Livewire::test(Index::class)
        ->set('name', 'Loja Shopping')
        ->call('create')
        ->assertHasNoErrors();

    expect(Unit::withoutGlobalScopes()->where('company_id', $this->company->id)->pluck('name')->all())
        ->toBe(['Loja Shopping']);
});

it('forbids employees from creating units', function () {
    $employee = User::factory()->memberOf($this->company, MembershipRole::Employee)->create();
    $this->actingAs($employee)->get(route('units.index'));

    Livewire::test(Index::class)
        ->set('name', 'Loja Shopping')
        ->call('create')
        ->assertForbidden();
});

it('lets the owner rename a unit', function () {
    $unit = Unit::factory()->for($this->company)->create(['name' => 'Antiga']);
    $this->actingAs($this->owner)->get(route('units.edit', $unit))->assertOk();

    Livewire::test(Edit::class, ['unit' => $unit])
        ->set('name', 'Nova')
        ->call('save')
        ->assertHasNoErrors();

    expect($unit->fresh()?->name)->toBe('Nova');
});

it('returns 404 for a unit of another company', function () {
    $foreignUnit = Unit::factory()->for(Company::factory())->create();

    $this->actingAs($this->owner)->get(route('units.edit', $foreignUnit))->assertNotFound();
});

it('falls back to a valid company when the session points to a company the user left', function () {
    $other = Company::factory()->create();

    $this->actingAs($this->owner)
        ->withSession([SetCurrentCompany::SESSION_KEY => $other->id])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSessionHas(SetCurrentCompany::SESSION_KEY, $this->company->id);
});

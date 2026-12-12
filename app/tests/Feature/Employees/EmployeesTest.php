<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Livewire\Employees\Index;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->company = app(RegisterCompanyOwner::class)->handle($this->owner, 'Padaria da Joana');
    $this->unit = Unit::withoutGlobalScopes()->where('company_id', $this->company->id)->firstOrFail();

    $this->actingAs($this->owner)->get(route('employees.index'))->assertOk();
});

it('shows the empty state with both ways to start', function () {
    $this->get(route('employees.index'))
        ->assertSee('Sua equipe ainda está vazia')
        ->assertSee('Colar da planilha')
        ->assertSee('Adicionar uma pessoa');
});

it('adds a person with skills created on the fly and reused ignoring case', function () {
    Skill::query()->create(['name' => 'Caixa']);

    Livewire::test(Index::class)
        ->call('create')
        ->assertSet('weeklyHours', '42')
        ->set('name', '  Maria   da Silva ')
        ->set('roleTitle', 'Atendente')
        ->set('skillInput', 'caixa')
        ->call('addSkill')
        ->set('skillInput', 'abertura') // digitado e não confirmado com Enter: entra ao salvar
        ->set('salary', '2.200,50')
        ->set('hiredOn', '2024-03-11')
        ->call('save')
        ->assertHasNoErrors();

    $employee = Employee::query()->with('skills')->sole();

    expect($employee->name)->toBe('Maria da Silva')
        ->and($employee->unit_id)->toBe($this->unit->id)
        ->and($employee->contract_weekly_minutes)->toBe(2520)
        ->and($employee->monthly_salary_cents)->toBe(220_050)
        ->and($employee->hired_on?->toDateString())->toBe('2024-03-11')
        ->and($employee->skills->pluck('name')->all())->toBe(['Abertura', 'Caixa'])
        ->and(Skill::query()->count())->toBe(2);
});

it('shows friendly validation messages', function () {
    Livewire::test(Index::class)
        ->call('create')
        ->set('name', 'A')
        ->set('weeklyHours', '60')
        ->set('salary', 'muito')
        ->call('save')
        ->assertHasErrors(['name', 'weeklyHours', 'salary']);

    expect(Employee::query()->count())->toBe(0);
});

it('edits a person and keeps only the chosen skills', function () {
    $employee = Employee::factory()->for($this->unit)->create(['name' => 'Bruno']);
    $employee->skills()->sync(Skill::idsForNames(['Forno', 'Estoque']));

    Livewire::test(Index::class)
        ->call('edit', $employee->id)
        ->assertSet('name', 'Bruno')
        ->assertSet('skills', ['Estoque', 'Forno'])
        ->call('removeSkill', 0)
        ->set('weeklyHours', '36:30')
        ->call('save')
        ->assertHasNoErrors();

    $employee->refresh();

    expect($employee->contract_weekly_minutes)->toBe(2190)
        ->and($employee->skills->pluck('name')->all())->toBe(['Forno']);
});

it('deactivates instead of deleting and can bring the person back', function () {
    $employee = Employee::factory()->for($this->unit)->create(['name' => 'Carla']);

    Livewire::test(Index::class)
        ->call('deactivate', $employee->id)
        ->assertDontSee('Carla')
        ->set('status', Index::STATUS_INACTIVE)
        ->assertSee('Carla')
        ->call('reactivate', $employee->id);

    expect($employee->fresh()?->active)->toBeTrue();
});

it('searches by name or role and filters by skill', function () {
    Employee::factory()->for($this->unit)->create(['name' => 'Ana', 'role_title' => 'Padeira']);
    $bruno = Employee::factory()->for($this->unit)->create(['name' => 'Bruno', 'role_title' => 'Caixa']);
    $bruno->skills()->sync(Skill::idsForNames(['Fechamento']));

    Livewire::test(Index::class)
        ->set('search', 'padei')
        ->assertSee('Ana')
        ->assertDontSee('Bruno')
        ->set('search', '')
        ->set('skillFilter', (string) Skill::query()->sole()->id)
        ->assertSee('Bruno')
        ->assertDontSee('Ana');
});

it('cannot edit a person from another company', function () {
    $other = Company::factory()->create();
    $foreign = app(CurrentCompany::class)->runAs($other, fn () => Employee::factory()->for(Unit::factory()->for($other))->create());

    Livewire::test(Index::class)
        ->call('edit', $foreign->id)
        ->assertNotFound();
});

it('keeps employees (role) away from the team screen', function () {
    $employee = User::factory()->memberOf($this->company, MembershipRole::Employee)->create();

    $this->actingAs($employee)->get(route('employees.index'))->assertForbidden();
});

it('serves the spreadsheet template in the Excel-friendly format', function () {
    $response = $this->get(route('employees.template'))->assertOk();

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->getContent())->toStartWith("\xEF\xBB\xBFNome;Cargo;Horas por semana;Competências");
});

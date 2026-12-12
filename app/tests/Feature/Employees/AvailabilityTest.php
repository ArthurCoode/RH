<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\Models\Availability as AvailabilityModel;
use App\Domain\Employees\Models\Employee;
use App\Livewire\Employees\Availability;
use App\Livewire\Tutorial;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $company = app(RegisterCompanyOwner::class)->handle($this->owner, 'Padaria');
    $unit = Unit::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();
    $this->employee = Employee::factory()->for($unit)->create(['name' => 'Ana Souza']);

    $this->actingAs($this->owner)
        ->get(route('employees.availability', $this->employee))
        ->assertOk()
        ->assertSee('Disponibilidade de Ana Souza')
        ->assertSeeLivewire(Tutorial::class);
});

it('marks a period on several days at once', function () {
    Livewire::test(Availability::class, ['employee' => $this->employee])
        ->set('kind', 'unavailable')
        ->call('toggleDay', 1)
        ->call('toggleDay', 3)
        ->set('allDay', false)
        ->set('startsAt', '08:00')
        ->set('endsAt', '12:00')
        ->call('add')
        ->assertHasNoErrors()
        ->assertSee('Não pode das 08:00 às 12:00');

    $items = AvailabilityModel::query()->orderBy('weekday')->get();

    expect($items)->toHaveCount(2)
        ->and($items->pluck('weekday')->all())->toBe([Weekday::Monday, Weekday::Wednesday])
        ->and($items->first()?->kind)->toBe(AvailabilityKind::Unavailable)
        ->and($items->first()?->start_minute)->toBe(480);
});

it('refuses overlapping periods on the same day and lets the owner remove one', function () {
    $component = Livewire::test(Availability::class, ['employee' => $this->employee])
        ->call('toggleDay', 6)
        ->call('add')
        ->assertHasNoErrors()
        ->set('kind', 'preferred')
        ->call('toggleDay', 6)
        ->set('allDay', false)
        ->call('add')
        ->assertHasErrors('period');

    expect(AvailabilityModel::query()->count())->toBe(1);

    $component->call('remove', AvailabilityModel::query()->sole()->id);

    expect(AvailabilityModel::query()->count())->toBe(0);
});

it('requires at least one day', function () {
    Livewire::test(Availability::class, ['employee' => $this->employee])
        ->call('add')
        ->assertHasErrors('period');
});

it('returns 404 for a person of another company', function () {
    $other = Company::factory()->create();
    $foreign = app(CurrentCompany::class)->runAs($other, fn () => Employee::factory()->for(Unit::factory()->for($other))->create());

    $this->get(route('employees.availability', $foreign))->assertNotFound();
});

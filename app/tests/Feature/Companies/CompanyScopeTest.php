<?php

use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CrossCompanyWrite;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Companies\Tenancy\MissingCompanyContext;

beforeEach(function () {
    $this->companyA = Company::factory()->create();
    $this->companyB = Company::factory()->create();

    Unit::factory()->for($this->companyA)->create(['name' => 'Loja A']);
    Unit::factory()->for($this->companyB)->create(['name' => 'Loja B']);

    $this->current = app(CurrentCompany::class);
});

it('fails closed when there is no active company', function () {
    Unit::query()->count();
})->throws(MissingCompanyContext::class);

it('only returns records of the active company', function () {
    $this->current->set($this->companyA);

    expect(Unit::query()->pluck('name')->all())->toBe(['Loja A']);
});

it('cannot find another company record by id', function () {
    $unitB = Unit::withoutGlobalScopes()->where('company_id', $this->companyB->id)->firstOrFail();

    $this->current->set($this->companyA);

    expect(Unit::query()->find($unitB->id))->toBeNull();
});

it('fills company_id from the active company on create', function () {
    $this->current->set($this->companyA);

    $unit = Unit::query()->create(['name' => 'Loja nova']);

    expect($unit->company_id)->toBe($this->companyA->id);
});

it('refuses to write a record of another company', function () {
    $this->current->set($this->companyA);

    $unit = new Unit(['name' => 'Intrusa']);
    $unit->company_id = $this->companyB->id;
    $unit->save();
})->throws(CrossCompanyWrite::class);

it('refuses to create without company_id and without active company', function () {
    Unit::query()->create(['name' => 'Órfã']);
})->throws(MissingCompanyContext::class);

it('restores the previous context after runAs, even on failure', function () {
    $this->current->set($this->companyA);

    try {
        $this->current->runAs($this->companyB, fn () => throw new RuntimeException('falhou'));
    } catch (RuntimeException) {
    }

    expect($this->current->id())->toBe($this->companyA->id);
});

<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Unit;
use App\Models\User;

it('creates the company, owner membership and first unit on registration', function () {
    $this->post(route('register.store'), [
        'name' => 'Ana Souza',
        'email' => 'ana@example.com',
        'company_name' => '  Padaria Pão Quente ',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'ana@example.com')->firstOrFail();
    $membership = $user->memberships()->with('company')->sole();

    expect($membership->role)->toBe(MembershipRole::Owner)
        ->and($membership->company->trade_name)->toBe('Padaria Pão Quente')
        ->and(Unit::withoutGlobalScopes()->where('company_id', $membership->company_id)->pluck('name')->all())
        ->toBe([RegisterCompanyOwner::FIRST_UNIT_NAME]);
});

it('requires the business name', function () {
    $this->post(route('register.store'), [
        'name' => 'Ana Souza',
        'email' => 'ana@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('company_name');

    expect(User::query()->count())->toBe(0);
});

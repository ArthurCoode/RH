<?php

use App\Livewire\Tutorial;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function tutorial(User $user)
{
    return Livewire::actingAs($user)->test(Tutorial::class, [
        'name' => 'teste',
        'title' => 'Como funciona',
        'steps' => ['Passo um', 'Passo dois'],
    ]);
}

it('shows the steps until the user dismisses it', function () {
    $user = User::factory()->create();

    tutorial($user)
        ->assertSee('Passo um')
        ->call('dismiss')
        ->assertDontSee('Passo um')
        ->assertSee('Como funciona?');

    expect($user->fresh()->hasDismissedTutorial('teste'))->toBeTrue();
});

it('remembers the choice across visits and can be reopened', function () {
    $user = User::factory()->create(['dismissed_tutorials' => ['teste']]);

    tutorial($user)
        ->assertDontSee('Passo um')
        ->call('reopen')
        ->assertSee('Passo um');

    expect($user->fresh()->hasDismissedTutorial('teste'))->toBeFalse();
});

it('keeps each user choice separate', function () {
    $closed = User::factory()->create(['dismissed_tutorials' => ['teste']]);
    $other = User::factory()->create();

    tutorial($other)->assertSee('Passo um');
    expect($closed->fresh()->hasDismissedTutorial('teste'))->toBeTrue();
});

it('does not let the browser rename the tutorial', function () {
    tutorial(User::factory()->create())->set('name', 'outro');
})->throws(CannotUpdateLockedPropertyException::class);

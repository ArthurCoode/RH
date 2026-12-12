<?php

use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Rules;
use App\Livewire\Settings\Security;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('configuracoes', 'configuracoes/perfil');

    Route::livewire('configuracoes/perfil', Profile::class)->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('configuracoes/seguranca', Security::class)
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

Route::middleware(['auth', 'verified', 'company'])->group(function () {
    Route::livewire('configuracoes/regras', Rules::class)->name('rules.show');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');

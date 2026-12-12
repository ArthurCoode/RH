<?php

use App\Livewire\Diagnostic\Calculator;
use App\Livewire\Units;
use Illuminate\Support\Facades\Route;

// Por enquanto a página inicial é o diagnóstico público (Fase 1).
Route::redirect('/', '/diagnostico-5x2')->name('home');

Route::livewire('diagnostico-5x2', Calculator::class)->name('diagnostic');

Route::get('sitemap.xml', fn () => response()
    ->view('sitemap', ['urls' => [route('diagnostic')]])
    ->header('Content-Type', 'application/xml'))
    ->name('sitemap');

// Área logada com empresa ativa. Toda rota aqui entra automaticamente no
// teste de isolamento entre empresas (tests/Feature/Companies/TenantIsolationTest.php).
Route::middleware(['auth', 'verified', 'company'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('units', Units\Index::class)->name('units.index');
    Route::livewire('units/{unit}', Units\Edit::class)->name('units.edit');
});

require __DIR__.'/settings.php';

<?php

use App\Http\Controllers\EmployeeTemplateController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\ScheduleRedirectController;
use App\Http\Controllers\SeoFilesController;
use App\Http\Controllers\SolverWebhookController;
use App\Livewire\Employees;
use App\Livewire\Schedules;
use App\Livewire\Units;
use Illuminate\Support\Facades\Route;

// Por enquanto a página inicial é o diagnóstico público (Fase 1).
Route::redirect('/', '/diagnostico-5x2')->name('home');

// Landing page: calculadora 5x2 (Livewire) + apresentação do produto.
Route::get('diagnostico-5x2', LandingPageController::class)->name('diagnostic');

// Gerados com o domínio do APP_URL.
Route::get('sitemap.xml', [SeoFilesController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoFilesController::class, 'robots'])->name('robots');
Route::get('llms.txt', [SeoFilesController::class, 'llms'])->name('llms');

// Callbacks do serviço de escalas: sem sessão nem CSRF, autenticados por HMAC.
Route::post('webhooks/solver/{run}', SolverWebhookController::class)
    ->where('run', '[0-9a-fA-F-]{36}')
    ->middleware('throttle:600,1')
    ->name('webhooks.solver');

// Área logada com empresa ativa. Toda rota aqui entra automaticamente no
// teste de isolamento entre empresas (tests/Feature/Companies/TenantIsolationTest.php).
Route::middleware(['auth', 'verified', 'company'])->group(function () {
    Route::view('painel', 'dashboard')->name('dashboard');

    Route::livewire('unidades', Units\Index::class)->name('units.index');
    Route::livewire('unidades/{unit}', Units\Edit::class)->name('units.edit');
    Route::livewire('unidades/{unit}/horario', Units\Coverage::class)->name('units.coverage');
    Route::livewire('unidades/{unit}/escala', Schedules\Show::class)->name('schedules.show');
    Route::get('escala', ScheduleRedirectController::class)->name('schedules.index');

    Route::livewire('equipe', Employees\Index::class)->name('employees.index');
    Route::livewire('equipe/importar', Employees\Import::class)->name('employees.import');
    Route::get('equipe/modelo.csv', EmployeeTemplateController::class)->name('employees.template');
    Route::livewire('equipe/{employee}/disponibilidade', Employees\Availability::class)->name('employees.availability');
});

require __DIR__.'/settings.php';

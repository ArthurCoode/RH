<?php

namespace App\Http\Controllers;

use App\Domain\Companies\Models\Unit;
use App\Domain\Scheduling\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Item "Escala" do menu: abre a escala da primeira unidade.
 * Sem unidade ainda, leva para o cadastro de unidades.
 */
class ScheduleRedirectController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        Gate::authorize('viewAny', Schedule::class);

        $unit = Unit::query()->orderBy('name')->first();

        return $unit === null
            ? redirect()->route('units.index')
            : redirect()->route('schedules.show', $unit);
    }
}

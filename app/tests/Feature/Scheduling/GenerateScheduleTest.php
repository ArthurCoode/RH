<?php

use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Rules\PublishDefaultRuleSet;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\Solver\SolverSignature;
use App\Livewire\Schedules\Show;
use App\Livewire\Tutorial;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00'); // quinta: a próxima semana começa em 14/12
    $this->secret = configureSolver();
    $this->setup = companyReadyToSchedule();
    $this->actingAs($this->setup['owner']);
});

it('opens on next week with the tutorial and the generate button', function () {
    $this->get(route('schedules.show', $this->setup['unit']))
        ->assertOk()
        ->assertSee('Semana de 14/12 a 20/12/2026')
        ->assertSee('Gerar escala')
        ->assertSee('Pessoa 1')
        ->assertSeeLivewire(Tutorial::class);
});

it('sends the signed problem to the solver and starts watching the run', function () {
    Http::fake(['solver.test/*' => Http::response(['runId' => 'x'], 202)]);
    app(PublishDefaultRuleSet::class)->handle();

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->call('generate')
        ->assertHasNoErrors()
        ->assertSee('Montando a escala')
        ->assertSee('Parar e usar a melhor');

    $run = ScheduleRun::query()->sole();

    expect($run->status)->toBe(RunStatus::Running)
        ->and($run->schedule->week_start->toDateString())->toBe('2026-12-14')
        ->and($run->schedule->rule_set_id)->not->toBeNull();

    Http::assertSent(function (Request $request) use ($run) {
        $signature = new SolverSignature($this->secret);

        return $request->url() === 'http://solver.test/solve'
            && $request['runId'] === $run->public_id
            && $signature->verify($request->header(SolverSignature::TIMESTAMP_HEADER)[0] ?? null, $request->header(SolverSignature::SIGNATURE_HEADER)[0] ?? null, $request->body());
    });
});

it('refuses a second run while one is still running', function () {
    Http::fake(['solver.test/*' => Http::response([], 202)]);
    $component = Livewire::test(Show::class, ['unit' => $this->setup['unit']])->call('generate');

    $component->call('generate')->assertHasErrors('generate');

    expect(ScheduleRun::query()->count())->toBe(1);
    Http::assertSentCount(1);
});

it('shows a friendly error and records the failure when the solver is down', function () {
    Http::fake(['solver.test/*' => Http::failedConnection()]);

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->call('generate')
        ->assertHasErrors(['generate'])
        ->assertSee('O gerador de escalas não respondeu');

    expect(ScheduleRun::query()->sole()->status)->toBe(RunStatus::Failed);
});

it('asks for coverage and team before generating', function () {
    Http::fake();
    CoverageNeed::query()->delete();

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->assertSee('Falta informar quando a unidade abre')
        ->call('generate')
        ->assertHasErrors('generate');

    expect(Schedule::query()->count())->toBe(0);
    Http::assertNothingSent();
});

it('explains when the solver is not configured in this environment', function () {
    config(['services.solver.secret' => null]);

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->assertSee('O gerador de escalas ainda não foi configurado neste ambiente.');
});

it('asks the solver to stop early', function () {
    Http::fake(['solver.test/*' => Http::response([], 202)]);
    $component = Livewire::test(Show::class, ['unit' => $this->setup['unit']])->call('generate');
    $run = ScheduleRun::query()->sole();

    $component->call('stop');

    Http::assertSent(fn (Request $request) => $request->url() === "http://solver.test/solve/{$run->public_id}/stop");
});

it('expires a run the solver never answered, so the manager can try again', function () {
    Http::fake(['solver.test/*' => Http::response([], 202)]);
    $component = Livewire::test(Show::class, ['unit' => $this->setup['unit']])->call('generate');

    Carbon::setTestNow(now()->addMinutes(5));
    $component->call('refreshRun')->assertSee('não respondeu a tempo');

    expect(ScheduleRun::query()->sole()->status)->toBe(RunStatus::Failed);

    $component->call('generate')->assertHasNoErrors();
    expect(ScheduleRun::query()->count())->toBe(2);
});

it('moves between weeks', function () {
    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->call('nextWeek')
        ->assertSet('week', '2026-12-21')
        ->call('previousWeek')
        ->call('previousWeek')
        ->assertSet('week', '2026-12-07');
});

it('snaps any date in the URL to the Monday of its week', function () {
    $this->get(route('schedules.show', ['unit' => $this->setup['unit'], 'semana' => '2026-12-17']))
        ->assertOk()
        ->assertSee('Semana de 14/12 a 20/12/2026');
});

it('is only for owners and managers', function () {
    $employeeUser = User::factory()->memberOf($this->setup['company'], MembershipRole::Employee)->create();

    $this->actingAs($employeeUser)
        ->get(route('schedules.show', $this->setup['unit']))
        ->assertForbidden();
});

it('sends the menu item to the first unit', function () {
    $this->get(route('schedules.index'))->assertRedirect(route('schedules.show', $this->setup['unit']));
});

it('says the address is wrong when another program answers 404', function () {
    Http::fake(['solver.test/*' => Http::response('Not Found', 404)]);

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->call('generate')
        ->assertSee('não é o do serviço de escalas. Confira SOLVER_URL.');
});

it('checks the stored schedule in PHP and explains each broken rule by name', function () {
    app(PublishDefaultRuleSet::class)->handle();
    $ana = $this->setup['employees'][0];
    $ana->update(['name' => 'Ana']);
    $schedule = Schedule::query()->create(['unit_id' => $this->setup['unit']->id, 'week_start' => '2026-12-14', 'status' => 'draft']);

    // Fecha segunda (13:00-22:00) e abre terça (07:00-15:00): 9 h de descanso.
    Shift::query()->create(['schedule_id' => $schedule->id, 'employee_id' => $ana->id, 'date' => '2026-12-14', 'start_minute' => 780, 'end_minute' => 1320, 'break_minutes' => 60, 'source' => 'manual']);
    Shift::query()->create(['schedule_id' => $schedule->id, 'employee_id' => $ana->id, 'date' => '2026-12-15', 'start_minute' => 420, 'end_minute' => 900, 'break_minutes' => 60, 'source' => 'manual']);

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->assertSee('Escala montada com pendências')
        ->assertSee('Ana sai às 22:00 de segunda e entraria às 07:00 de terça: são 9 h de descanso, o mínimo é 11 h.')
        ->assertSee('quebra regra obrigatória. Editar')
        ->assertSee('Quarta, das 07:00 às 19:00: faltou 2 pessoas.');
});

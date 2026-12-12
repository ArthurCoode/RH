<?php

use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Enums\ShiftSource;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\Solver\SolverSignature;
use App\Livewire\Schedules\Show;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Callback do serviço Java, assinado como o Java assina.
 *
 * @param  array<string, mixed>|string  $payload
 */
function postSolverCallback(string $runId, array|string $payload, string $secret, ?int $timestamp = null): TestResponse
{
    $body = is_string($payload) ? $payload : json_encode($payload, JSON_THROW_ON_ERROR);
    $headers = (new SolverSignature($secret))->headers($body, $timestamp);

    return test()->call('POST', "/webhooks/solver/{$runId}", [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SOLVER_TIMESTAMP' => $headers[SolverSignature::TIMESTAMP_HEADER],
        'HTTP_X_SOLVER_SIGNATURE' => $headers[SolverSignature::SIGNATURE_HEADER],
    ], $body);
}

beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    $this->secret = configureSolver();
    $this->setup = companyReadyToSchedule(3);
    [$this->ana, $this->bia, $this->caio] = $this->setup['employees']->all();

    $this->schedule = Schedule::query()->create(['unit_id' => $this->setup['unit']->id, 'week_start' => '2026-12-14', 'status' => 'draft']);
    $this->run = $this->schedule->runs()->create(['public_id' => (string) Str::uuid(), 'status' => RunStatus::Running, 'started_at' => now()]);

    // O webhook chega sem empresa ativa, como em produção.
    app(CurrentCompany::class)->forget();
});

function solverResult(string $runId, string $event, array $assignments, array $gaps = [], int $medium = 0): array
{
    return [
        'runId' => $runId,
        'event' => $event,
        'score' => ['hard' => 0, 'medium' => $medium, 'soft' => -100, 'feasible' => true],
        'assignments' => $assignments,
        'gaps' => $gaps,
        'hardViolations' => [],
        'elapsedMs' => 1200,
        'error' => null,
    ];
}

it('rejects callbacks without a valid signature', function () {
    $body = json_encode(solverResult($this->run->public_id, 'done', []));

    $this->call('POST', "/webhooks/solver/{$this->run->public_id}", [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)
        ->assertUnauthorized();

    postSolverCallback($this->run->public_id, $body, str_repeat('x', 48))->assertUnauthorized();
    postSolverCallback($this->run->public_id, $body, $this->secret, now()->subMinutes(10)->getTimestamp())->assertUnauthorized();

    expect($this->run->fresh()->status)->toBe(RunStatus::Running);
});

it('answers 404 for an unknown run and 422 when the body is for another run', function () {
    postSolverCallback((string) Str::uuid(), solverResult('x', 'done', []), $this->secret)->assertNotFound();
    postSolverCallback($this->run->public_id, solverResult((string) Str::uuid(), 'done', []), $this->secret)->assertUnprocessable();
});

it('keeps the partial solution of each progress callback for the live grid', function () {
    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'progress', [
        ['employeeId' => $this->ana->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
    ], [['weekday' => 1, 'start' => 960, 'end' => 1140, 'skillId' => null, 'missing' => 2]], -360), $this->secret)
        ->assertNoContent();

    $run = $this->run->fresh();

    expect($run->status)->toBe(RunStatus::Running)
        ->and($run->progress_count)->toBe(1)
        ->and($run->score_medium)->toBe(-360)
        ->and($run->assignments())->toHaveCount(1)
        ->and(Shift::withoutGlobalScopes()->count())->toBe(0);

    app(CurrentCompany::class)->set($this->setup['company']);
    $this->actingAs($this->setup['owner']);

    Livewire::test(Show::class, ['unit' => $this->setup['unit']])
        ->assertSee('Montando a escala')
        ->assertSee('07:00–16:00')
        ->assertSee('Faltando cobrir 6 h de pessoa');
});

it('writes the final shifts on the dates of the week and replaces the previous version', function () {
    app(CurrentCompany::class)->runAs($this->setup['company'], fn () => Shift::query()->create([
        'schedule_id' => $this->schedule->id,
        'employee_id' => $this->caio->id,
        'date' => '2026-12-19',
        'start_minute' => 600,
        'end_minute' => 900,
        'source' => ShiftSource::Solver,
    ]));

    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'done', [
        ['employeeId' => $this->ana->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
        ['employeeId' => $this->bia->id, 'weekday' => 6, 'start' => 600, 'end' => 1140, 'breakMinutes' => 60, 'workMinutes' => 480],
    ]), $this->secret)->assertNoContent();

    $shifts = Shift::withoutGlobalScopes()->orderBy('date')->get();

    expect($this->run->fresh()->status)->toBe(RunStatus::Done)
        ->and($shifts)->toHaveCount(2)
        ->and($shifts[0]->date->toDateString())->toBe('2026-12-14')
        ->and($shifts[0]->employee_id)->toBe($this->ana->id)
        ->and($shifts[0]->workMinutes())->toBe(480)
        ->and($shifts[1]->date->toDateString())->toBe('2026-12-19')
        ->and($shifts->pluck('company_id')->unique()->all())->toBe([$this->setup['company']->id]);
});

it('ignores callbacks that arrive after the run finished', function () {
    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'done', [
        ['employeeId' => $this->ana->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
    ]), $this->secret);

    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'progress', []), $this->secret)->assertNoContent();

    expect($this->run->fresh()->assignments())->toHaveCount(1)
        ->and(Shift::withoutGlobalScopes()->count())->toBe(1);
});

it('drops assignments for people outside the unit and malformed values', function () {
    $other = app(CurrentCompany::class)->runAs(
        Company::factory()->create(),
        fn () => Employee::factory()->for(Unit::factory()->create())->create(),
    );

    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'done', [
        ['employeeId' => $other->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
        ['employeeId' => $this->ana->id, 'weekday' => 9, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
        ['employeeId' => $this->ana->id, 'weekday' => 2, 'start' => '07:00', 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
        ['employeeId' => $this->ana->id, 'weekday' => 3, 'start' => 900, 'end' => 600, 'breakMinutes' => 0, 'workMinutes' => 0],
        ['employeeId' => $this->ana->id, 'weekday' => 4, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
    ]), $this->secret)->assertNoContent();

    expect(Shift::withoutGlobalScopes()->pluck('employee_id')->all())->toBe([$this->ana->id]);
});

it('records a failure reported by the service', function () {
    postSolverCallback($this->run->public_id, [
        'runId' => $this->run->public_id, 'event' => 'failed', 'score' => null, 'assignments' => [], 'gaps' => [],
        'hardViolations' => [], 'elapsedMs' => 10, 'error' => 'stack trace interno',
    ], $this->secret)->assertNoContent();

    $run = $this->run->fresh();

    expect($run->status)->toBe(RunStatus::Failed)
        ->and($run->error)->toBe('O gerador de escalas encontrou um erro. Tente de novo.');
});

it('accepts a real callback produced by the Java service (fixtures/solver/callback-done.example.json)', function () {
    $payload = json_decode((string) file_get_contents(base_path('../fixtures/solver/callback-done.example.json')), true);

    // O exemplo usa os ids 1, 2 e 3: troca pelas pessoas desta unidade.
    $ids = [1 => $this->ana->id, 2 => $this->bia->id, 3 => $this->caio->id];
    $payload['runId'] = $this->run->public_id;
    $payload['assignments'] = array_map(fn (array $item) => ['employeeId' => $ids[$item['employeeId']]] + $item, $payload['assignments']);

    postSolverCallback($this->run->public_id, $payload, $this->secret)->assertNoContent();

    expect($this->run->fresh()->status)->toBe(RunStatus::Done)
        ->and(Shift::withoutGlobalScopes()->count())->toBe(count($payload['assignments']));

    app(CurrentCompany::class)->set($this->setup['company']);
    $this->actingAs($this->setup['owner'])
        ->get(route('schedules.show', ['unit' => $this->setup['unit'], 'semana' => '2026-12-14']))
        ->assertOk()
        // As pendências da escala gravada vêm do validador em PHP, contra a cobertura desta
        // unidade (o exemplo foi gerado para outra cobertura): aqui só importa ter gravado.
        ->assertSee('Escala montada')
        ->assertSee('Gerar de novo')
        ->assertSee('Folga');
});

it('lists where coverage is missing in plain words, checked again in PHP', function () {
    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'done', [
        ['employeeId' => $this->ana->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
    ], [
        ['weekday' => 2, 'start' => 1020, 'end' => 1140, 'skillId' => null, 'missing' => 1],
    ], -120), $this->secret);

    app(CurrentCompany::class)->set($this->setup['company']);
    $this->actingAs($this->setup['owner'])
        ->get(route('schedules.show', ['unit' => $this->setup['unit'], 'semana' => '2026-12-14']))
        ->assertSee('Onde falta gente')
        // Só a Ana trabalha, na segunda das 07:00 às 16:00; a unidade pede 2 pessoas das 07:00 às 19:00.
        ->assertSee('Segunda, das 07:00 às 16:00: faltou 1 pessoa.')
        ->assertSee('Segunda, das 16:00 às 19:00: faltou 2 pessoas.')
        ->assertSee('Terça, das 07:00 às 19:00: faltou 2 pessoas.');
});

it('completes the last onboarding step once the first schedule exists', function () {
    app(CurrentCompany::class)->set($this->setup['company']);
    $this->actingAs($this->setup['owner'])->get(route('dashboard'))
        ->assertSee('4 de 5 concluídos')
        ->assertSee('Tudo pronto para a primeira escala');

    app(CurrentCompany::class)->forget();
    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'done', [
        ['employeeId' => $this->ana->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
    ]), $this->secret)->assertNoContent();

    app(CurrentCompany::class)->set($this->setup['company']);
    $this->get(route('dashboard'))
        ->assertSee('5 de 5 concluídos')
        ->assertSee('Tudo configurado.')
        ->assertSee('Ver escala');
});

it('keeps locked adjustments, replaces the rest and turns a published schedule back into a draft', function () {
    app(CurrentCompany::class)->runAs($this->setup['company'], function () {
        $this->schedule->forceFill(['status' => 'published'])->save();
        Shift::query()->create(['schedule_id' => $this->schedule->id, 'employee_id' => $this->ana->id, 'date' => '2026-12-14', 'start_minute' => 600, 'end_minute' => 1140, 'break_minutes' => 60, 'source' => 'manual', 'pinned' => true]);
        Shift::query()->create(['schedule_id' => $this->schedule->id, 'employee_id' => $this->caio->id, 'date' => '2026-12-16', 'start_minute' => 420, 'end_minute' => 900, 'break_minutes' => 60, 'source' => 'manual', 'pinned' => false]);
    });

    postSolverCallback($this->run->public_id, solverResult($this->run->public_id, 'done', [
        // O serviço devolve o travado igual; mesmo que viesse diferente, o gravado fica.
        ['employeeId' => $this->ana->id, 'weekday' => 1, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
        ['employeeId' => $this->bia->id, 'weekday' => 2, 'start' => 420, 'end' => 960, 'breakMinutes' => 60, 'workMinutes' => 480],
    ]), $this->secret)->assertNoContent();

    $shifts = Shift::withoutGlobalScopes()->orderBy('date')->get();

    expect($shifts)->toHaveCount(2)
        ->and($shifts[0]->only(['employee_id', 'start_minute', 'pinned']))->toBe(['employee_id' => $this->ana->id, 'start_minute' => 600, 'pinned' => true])
        ->and($shifts[1]->only(['employee_id', 'start_minute', 'pinned']))->toBe(['employee_id' => $this->bia->id, 'start_minute' => 420, 'pinned' => false])
        ->and(Schedule::withoutGlobalScopes()->find($this->schedule->id)->status)->toBe(ScheduleStatus::Draft);
});

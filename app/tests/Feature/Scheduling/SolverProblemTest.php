<?php

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\Solver\SolverProblem;
use Illuminate\Support\Str;

/**
 * Formato recursivo de um array JSON: só as chaves e os tipos, sem os valores.
 */
function jsonShape(mixed $value): mixed
{
    if (! is_array($value)) {
        return get_debug_type($value) === 'int' ? 'int' : get_debug_type($value);
    }

    if (array_is_list($value)) {
        return $value === [] ? [] : [jsonShape($value[0])];
    }

    $shape = [];
    foreach ($value as $key => $item) {
        $shape[$key] = jsonShape($item);
    }
    ksort($shape);

    return $shape;
}

/**
 * Turno no domingo 13/12, na escala da semana anterior (07/12).
 */
function lastSundayShift(Unit $unit, Employee $employee, int $end): void
{
    $previous = Schedule::query()->firstOrCreate(['unit_id' => $unit->id, 'week_start' => '2026-12-07'], ['status' => 'draft']);
    Shift::query()->create(['schedule_id' => $previous->id, 'employee_id' => $employee->id, 'date' => '2026-12-13', 'start_minute' => $end - 480, 'end_minute' => $end, 'break_minutes' => 60, 'source' => 'manual']);
}

beforeEach(function () {
    configureSolver();
    $this->setup = companyReadyToSchedule(3);
    $unit = $this->setup['unit'];

    $this->schedule = Schedule::query()->create(['unit_id' => $unit->id, 'week_start' => '2026-12-14', 'status' => 'draft']);
    $this->run = $this->schedule->runs()->create([
        'public_id' => (string) Str::uuid(),
        'status' => 'running',
        'started_at' => now(),
    ]);
});

it('follows the contract the Java service reads (fixtures/solver/solve-request.example.json)', function () {
    $employee = $this->setup['employees'][1];
    $employee->availabilities()->create(['weekday' => 1, 'start_minute' => 420, 'end_minute' => 720, 'kind' => AvailabilityKind::Unavailable]);
    $employee->availabilities()->create(['weekday' => 3, 'start_minute' => 720, 'end_minute' => 1140, 'kind' => AvailabilityKind::Preferred]);
    $first = $this->setup['employees'][0];
    lastSundayShift($this->setup['unit'], $first, 1320);
    Shift::query()->create(['schedule_id' => $this->schedule->id, 'employee_id' => $first->id, 'date' => '2026-12-16', 'start_minute' => 480, 'end_minute' => 1020, 'break_minutes' => 60, 'source' => 'manual', 'pinned' => true]);

    $problem = app(SolverProblem::class)->build($this->schedule, $this->run, app(CurrentRuleSet::class)->for($this->setup['company']->id));
    $fixture = json_decode((string) file_get_contents(base_path('../fixtures/solver/solve-request.example.json')), true);

    // skillId é int na faixa de competência e null na faixa geral: compara a faixa com competência.
    $withSkill = collect($problem['demands'])->firstWhere('skillId', '!==', null);
    $fixtureWithSkill = collect($fixture['demands'])->firstWhere('skillId', '!==', null);

    expect(jsonShape(array_merge($problem, ['demands' => [$withSkill]])))
        ->toBe(jsonShape(array_merge($fixture, ['demands' => [$fixtureWithSkill]])));
});

it('sends ids and numbers only, with the rules of the current rule set', function () {
    $problem = app(SolverProblem::class)->build($this->schedule, $this->run, app(CurrentRuleSet::class)->for($this->setup['company']->id));
    $json = json_encode($problem);

    expect($problem['runId'])->toBe($this->run->public_id)
        ->and($problem['callbackUrl'])->toEndWith('/webhooks/solver/'.$this->run->public_id)
        ->and($problem['rules'])->toMatchArray([
            'weeklyMaxMinutes' => 2520,
            'dailyNormalMaxMinutes' => 504,
            'dailyOvertimeMaxMinutes' => 120,
            'workDaysPerWeek' => 5,
            'interShiftRestMinutes' => 660,
        ])
        ->and($problem['rules']['breaks'][0])->toBe(['aboveMinutes' => 360, 'breakMinutes' => 60])
        ->and($problem['shiftSettings']['workLengthsMinutes'])->toBe([240, 360, 420, 480, 504, 564, 624])
        ->and($problem['employees'])->toHaveCount(3)
        ->and($problem['demands'])->toHaveCount(12) // 6 dias × (geral + caixa)
        ->and($json)->not->toContain('Pessoa 1');
});

it('uses SOLVER_CALLBACK_URL when the service reaches the app by another address', function () {
    config(['services.solver.callback_url' => 'http://host.docker.internal:8010/']);

    expect(app(SolverProblem::class)->callbackUrl($this->run))
        ->toBe('http://host.docker.internal:8010/webhooks/solver/'.$this->run->public_id);
});

it('leaves inactive employees and other units out', function () {
    $this->setup['employees'][2]->forceFill(['active' => false])->save();
    $otherUnit = Unit::factory()->for($this->setup['company'])->create();
    Employee::factory()->for($otherUnit)->create();

    $problem = app(SolverProblem::class)->build($this->schedule, $this->run, app(CurrentRuleSet::class)->for($this->setup['company']->id));

    expect(array_column($problem['employees'], 'id'))->toBe([
        $this->setup['employees'][0]->id,
        $this->setup['employees'][1]->id,
    ]);
});

it('sends the adjusted shifts as pinned and when each person left last Sunday', function () {
    [$ana, $bia, $caio] = $this->setup['employees']->all();
    lastSundayShift($this->setup['unit'], $bia, 1320);
    Shift::query()->create(['schedule_id' => $this->schedule->id, 'employee_id' => $ana->id, 'date' => '2026-12-15', 'start_minute' => 600, 'end_minute' => 1140, 'break_minutes' => 60, 'source' => 'manual', 'pinned' => true]);
    Shift::query()->create(['schedule_id' => $this->schedule->id, 'employee_id' => $caio->id, 'date' => '2026-12-15', 'start_minute' => 420, 'end_minute' => 960, 'break_minutes' => 60, 'source' => 'solver', 'pinned' => false]);

    $problem = app(SolverProblem::class)->build($this->schedule, $this->run, app(CurrentRuleSet::class)->for($this->setup['company']->id));

    expect($problem['pinned'])->toBe([['employeeId' => $ana->id, 'weekday' => 2, 'start' => 600, 'end' => 1140, 'breakMinutes' => 60]])
        ->and(array_column($problem['employees'], 'previousSundayEnd', 'id'))->toBe([$ana->id => null, $bia->id => 1320, $caio->id => null]);
});

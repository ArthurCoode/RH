<?php

use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\DiagnosticCalculator;
use App\Domain\Diagnostics\DiagnosticInput;
use App\Domain\Diagnostics\DiagnosticParameters;
use App\Domain\Diagnostics\InfeasibilityReason;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Diagnostics\Weekday;

/*
| Casos calculados à mão. Parâmetros explícitos (mesmos valores de config/jornada.php)
| para o teste não depender do framework.
*/

function params(LawStage $stage): DiagnosticParameters
{
    return match ($stage) {
        LawStage::FortyHours => new DiagnosticParameters(2400, 480, 5, 120, 50),
        LawStage::FortyTwoHours => new DiagnosticParameters(2520, 504, 5, 120, 50),
    };
}

function hm(string $time): int
{
    [$h, $m] = array_map(intval(...), explode(':', $time));

    return $h * 60 + $m;
}

/**
 * @param  list<Weekday>  $days
 * @param  list<array{string, string, int}>  $bands
 * @return list<CoverageBand>
 */
function bands(array $days, array $bands): array
{
    $result = [];

    foreach ($days as $day) {
        foreach ($bands as [$start, $end, $people]) {
            $result[] = new CoverageBand($day, hm($start), hm($end), $people);
        }
    }

    return $result;
}

function diagnose(array $bands, int $employees, LawStage $stage = LawStage::FortyHours, int $salaryCents = 200_000, int $charges = 30)
{
    return (new DiagnosticCalculator)->calculate(
        new DiagnosticInput($bands, $employees, $salaryCents, $stage, $charges),
        params($stage),
    );
}

function bakery(): array
{
    return bands(Weekday::cases(), [['06:00', '14:00', 2], ['14:00', '20:00', 2]]);
}

it('computes the required team and hires for a bakery', function () {
    $result = diagnose(bakery(), employees: 5);

    expect($result->requiredWeeklyPersonMinutes)->toBe(7 * 1680)
        ->and($result->capacityWeeklyMinutes)->toBe(5 * 2400)
        ->and($result->requiredEmployees)->toBe(6)
        ->and($result->hiresNeeded)->toBe(1)
        ->and($result->isCovered())->toBeFalse();
});

it('prices the hire scenario with charges', function () {
    expect(diagnose(bakery(), employees: 5)->hire->monthlyCostCents)->toBe(260_000);
});

it('finds the minimum overtime and prices it', function () {
    $overtime = diagnose(bakery(), employees: 5)->overtime;

    expect($overtime->viable)->toBeTrue()
        ->and($overtime->quantity)->toBe(720)
        ->and($overtime->monthlyCostCents)->toBe(101_400);
});

it('finds how many opening hours to cut', function () {
    $reduce = diagnose(bakery(), employees: 5)->reduceHours;

    expect($reduce->viable)->toBeTrue()
        ->and($reduce->quantity)->toBe(360)
        ->and($reduce->monthlyCostCents)->toBe(0);
});

it('reports a covered team with zero-cost scenarios', function () {
    $result = diagnose(bakery(), employees: 6);

    expect($result->isCovered())->toBeTrue()
        ->and($result->hiresNeeded)->toBe(0)
        ->and(array_map(fn ($s) => [$s->viable, $s->quantity, $s->monthlyCostCents], $result->scenarios()))
        ->toBe([[true, 0, 0], [true, 0, 0], [true, 0, 0]]);
});

it('needs more people at 40h than at 42h', function () {
    $weekdays = array_slice(Weekday::cases(), 0, 6);
    $shop = bands($weekdays, [['06:00', '12:00', 3], ['12:00', '19:48', 2]]);

    expect(diagnose($shop, 5, LawStage::FortyTwoHours)->hiresNeeded)->toBe(0)
        ->and(diagnose($shop, 5, LawStage::FortyHours)->hiresNeeded)->toBe(1);
});

it('uses the peak floor when one day concentrates the demand', function () {
    $result = diagnose(bands([Weekday::Sunday], [['08:00', '16:00', 10]]), employees: 3);

    expect($result->requiredEmployees)->toBe(10)
        ->and($result->hiresNeeded)->toBe(7)
        ->and($result->overtime->reason)->toBe(InfeasibilityReason::PeakExceedsTeam)
        ->and($result->reduceHours->reason)->toBe(InfeasibilityReason::PeakExceedsTeam);
});

it('marks overtime infeasible beyond the daily overtime limit', function () {
    $weekdays = array_slice(Weekday::cases(), 0, 5);
    $result = diagnose(bands($weekdays, [['08:00', '19:00', 1]]), employees: 1);

    expect($result->hiresNeeded)->toBe(1)
        ->and($result->overtime->viable)->toBeFalse()
        ->and($result->overtime->reason)->toBe(InfeasibilityReason::ExceedsDailyOvertimeLimit)
        ->and($result->overtime->monthlyCostCents)->toBeNull()
        ->and($result->reduceHours->viable)->toBeTrue()
        ->and($result->reduceHours->quantity)->toBe(900);
});

it('only offers hiring when there are no employees', function () {
    $result = diagnose(bakery(), employees: 0);

    expect($result->hiresNeeded)->toBe(6)
        ->and($result->hire->viable)->toBeTrue()
        ->and($result->overtime->reason)->toBe(InfeasibilityReason::NoEmployees)
        ->and($result->reduceHours->reason)->toBe(InfeasibilityReason::NoEmployees);
});

it('serializes the result without personal data', function () {
    $snapshot = diagnose(bakery(), employees: 5)->toArray();

    expect($snapshot)->toHaveKeys(['required_employees', 'hires_needed', 'scenarios'])
        ->and($snapshot['scenarios'])->toHaveCount(3)
        ->and($snapshot['scenarios'][1])->toBe([
            'kind' => 'overtime', 'viable' => true, 'quantity' => 720, 'monthly_cost_cents' => 101_400, 'reason' => null,
        ]);
});

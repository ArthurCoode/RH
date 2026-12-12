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
 * @param  list<array{string, string, int}>  $bands  [início, fim, pessoas]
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

/*
| Padaria, aberta todos os dias 06h–20h, 2 pessoas o tempo todo (40h):
|   pessoa-minutos/dia = 480×2 + 360×2 = 1680; pico = 2
|   pessoas/dia = max(2, ceil(1680/480)) = 4 → Σ 7 dias = 28
|   necessários = max(ceil(28/5), 4) = 6
*/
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
    // 1 × R$ 2.000,00 × 1,30
    expect(diagnose(bakery(), employees: 5)->hire->monthlyCostCents)->toBe(260_000);
});

it('finds the minimum overtime and prices it', function () {
    /*
    | Equipe 5 → 25 pessoas-dia. Teto diário 480+120=600 → pessoas/dia = max(2, ceil(1680/600)) = 3 → Σ 21.
    | Sobram 4 pessoas-dia: 4 dias ficam com 4 pessoas (extra 0) e 3 dias com 3 pessoas
    | (extra 1680 − 3×480 = 240). Total = 720 min/semana = 12 h.
    | Custo: 12 h × (R$ 2.000 / 200 h) × 1,5 × 52/12 × 1,30 = R$ 1.014,00
    */
    $overtime = diagnose(bakery(), employees: 5)->overtime;

    expect($overtime->viable)->toBeTrue()
        ->and($overtime->quantity)->toBe(720)
        ->and($overtime->monthlyCostCents)->toBe(101_400);
});

it('finds how many opening hours to cut', function () {
    /*
    | Precisa cortar 28 − 25 = 3 pessoas-dia. Em cada dia, baixar de 4 para 3 pessoas
    | corta 1680 − 3×480 = 240 pessoa-minutos = 120 min de loja (média de 2 pessoas).
    | 3 dias × 120 = 360 min = 6 h por semana.
    */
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
    /*
    | Segunda a sábado: 06h–12h com 3 pessoas (1080) + 12h–19h48 com 2 (936) = 2016 pessoa-min.
    | 42h (8h24 = 504/dia): ceil(2016/504) = 4/dia → Σ 24 → 5 pessoas.
    | 40h (480/dia):        ceil(2016/480) = 5/dia → Σ 30 → 6 pessoas.
    */
    $weekdays = array_slice(Weekday::cases(), 0, 6);
    $shop = bands($weekdays, [['06:00', '12:00', 3], ['12:00', '19:48', 2]]);

    expect(diagnose($shop, 5, LawStage::FortyTwoHours)->hiresNeeded)->toBe(0)
        ->and(diagnose($shop, 5, LawStage::FortyHours)->hiresNeeded)->toBe(1);
});

it('uses the peak floor when one day concentrates the demand', function () {
    // Só domingo, 10 pessoas: o piso por dias daria ceil(10/5) = 2, mas ninguém trabalha 2x no mesmo dia.
    $result = diagnose(bands([Weekday::Sunday], [['08:00', '16:00', 10]]), employees: 3);

    expect($result->requiredEmployees)->toBe(10)
        ->and($result->hiresNeeded)->toBe(7)
        ->and($result->overtime->reason)->toBe(InfeasibilityReason::PeakExceedsTeam)
        ->and($result->reduceHours->reason)->toBe(InfeasibilityReason::PeakExceedsTeam);
});

it('marks overtime infeasible beyond the daily overtime limit', function () {
    /*
    | 1 funcionário, segunda a sexta 08h–19h (660 min) com 1 pessoa.
    | Hora extra: 660 > 480 + 120 → inviável.
    | Reduzir: cada dia precisa cair para 480 → corta 180 min × 5 dias = 900 min.
    */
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

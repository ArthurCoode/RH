<?php

use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\DiagnosticInput;
use App\Domain\Diagnostics\InvalidDiagnosticInput;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Diagnostics\Weekday;

function validBand(): CoverageBand
{
    return new CoverageBand(Weekday::Monday, 480, 720, 2);
}

it('rejects invalid bands', function (int $start, int $end, int $people) {
    new CoverageBand(Weekday::Monday, $start, $end, $people);
})->with([
    'início depois do fim' => [720, 480, 2],
    'início igual ao fim' => [480, 480, 2],
    'passa da meia-noite' => [1380, 1500, 2],
    'zero pessoas' => [480, 720, 0],
    'pessoas demais' => [480, 720, 101],
])->throws(InvalidDiagnosticInput::class);

it('rejects invalid inputs', function (array $bands, int $employees, int $salary, int $charges) {
    new DiagnosticInput($bands, $employees, $salary, LawStage::FortyHours, $charges);
})->with([
    'sem faixas' => [[], 5, 200_000, 30],
    'faixas sobrepostas' => [[new CoverageBand(Weekday::Monday, 480, 720, 2), new CoverageBand(Weekday::Monday, 700, 900, 1)], 5, 200_000, 30],
    'funcionários negativos' => [[validBand()], -1, 200_000, 30],
    'salário zero' => [[validBand()], 5, 0, 30],
    'salário acima do teto' => [[validBand()], 5, DiagnosticInput::MAX_SALARY_CENTS + 1, 30],
    'encargos acima do teto' => [[validBand()], 5, 200_000, DiagnosticInput::MAX_CHARGES_PERCENT + 1],
])->throws(InvalidDiagnosticInput::class);

it('accepts adjacent bands on the same day and the same time on different days', function () {
    $input = new DiagnosticInput([
        new CoverageBand(Weekday::Monday, 480, 720, 2),
        new CoverageBand(Weekday::Monday, 720, 900, 1),
        new CoverageBand(Weekday::Tuesday, 480, 720, 2),
    ], 5, 200_000, LawStage::FortyHours, 30);

    expect($input->bands)->toHaveCount(3);
});

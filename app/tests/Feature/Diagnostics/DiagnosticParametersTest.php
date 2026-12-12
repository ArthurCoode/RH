<?php

use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\DiagnosticCalculator;
use App\Domain\Diagnostics\DiagnosticInput;
use App\Domain\Diagnostics\DiagnosticParameters;
use App\Domain\Diagnostics\LawStage;
use App\Domain\Diagnostics\Weekday;

it('reads the legal parameters from config', function () {
    $params = DiagnosticParameters::forStage(LawStage::FortyTwoHours);

    expect($params->weeklyMaxMinutes)->toBe(2520)
        ->and($params->dailyNormalMaxMinutes)->toBe(504)
        ->and($params->workDaysPerWeek * $params->dailyNormalMaxMinutes)->toBe($params->weeklyMaxMinutes)
        ->and($params->monthlyDivisorMinutes())->toBe(210 * 60);
});

it('keeps both stages consistent with the 5x2 (days × daily = weekly)', function (LawStage $stage) {
    $params = DiagnosticParameters::forStage($stage);

    expect($params->workDaysPerWeek * $params->dailyNormalMaxMinutes)->toBe($params->weeklyMaxMinutes);
})->with(LawStage::cases());

it('changes the result when the rule changes in config, with no code change', function () {
    $input = new DiagnosticInput(
        [new CoverageBand(Weekday::Monday, 480, 1080, 1)], // 10 h com 1 pessoa
        1, 200_000, LawStage::FortyHours, 30,
    );

    expect((new DiagnosticCalculator)->calculate($input)->requiredEmployees)->toBe(2);

    config(['jornada.stages.40h.daily_normal_max_minutes' => 600]);

    expect((new DiagnosticCalculator)->calculate($input)->requiredEmployees)->toBe(1);
});

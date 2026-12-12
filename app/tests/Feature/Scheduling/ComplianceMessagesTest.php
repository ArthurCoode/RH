<?php

use App\Domain\Scheduling\Compliance\ComplianceMessages;
use App\Domain\Scheduling\Compliance\ComplianceRule;
use App\Domain\Scheduling\Compliance\CoverageGap;
use App\Domain\Scheduling\Compliance\PlannedShift;
use App\Domain\Scheduling\Compliance\ScheduleValidator;
use App\Domain\Scheduling\Compliance\StaffMember;
use App\Domain\Scheduling\Compliance\TimeWindow;
use App\Domain\Scheduling\Compliance\WeekRules;

beforeEach(function () {
    $this->rules = new WeekRules(2520, 504, 120, 5, 660);
    $this->messages = new ComplianceMessages([1 => 'Ana', 2 => 'Bruno'], [10 => 'Caixa']);
});

it('explains rest between shifts with times, days and the minimum', function () {
    $report = (new ScheduleValidator)->validate($this->rules, [new StaffMember(1, 2520)], [], [
        new PlannedShift(1, 1, 780, 1320, 60),
        new PlannedShift(1, 2, 420, 900, 60),
    ]);

    expect($this->messages->finding($report->violations[0]))
        ->toBe('Ana sai às 22:00 de segunda e entraria às 07:00 de terça: são 9 h de descanso, o mínimo é 11 h.');
});

it('explains unavailability, the daily maximum and missing days off', function () {
    $staff = [new StaffMember(1, 2520, unavailable: [new TimeWindow(3, 1080, 1320)]), new StaffMember(2, 2520)];
    $shifts = [new PlannedShift(1, 3, 600, 1200, 60), new PlannedShift(2, 3, 480, 1260, 60)];
    foreach ([1, 2, 4, 5, 6] as $day) {
        $shifts[] = new PlannedShift(1, $day, 480, 1020, 60);
    }

    $report = (new ScheduleValidator)->validate($this->rules, $staff, [], $shifts);
    $messages = array_map(fn ($finding) => $this->messages->finding($finding), $report->violations);

    expect($messages)->toContain('Ana, quarta: trabalha das 10:00 às 20:00, mas não pode das 18:00 às 22:00.')
        ->toContain('Bruno, quarta: 12 h de trabalho; o máximo com hora extra é 10 h 24 min.')
        ->toContain('Ana trabalha 6 dias na semana; o máximo é 5 (2 folgas).');
});

it('describes warnings and gaps in plain Portuguese', function () {
    $report = (new ScheduleValidator)->validate($this->rules, [new StaffMember(1, 2520)], [], [new PlannedShift(1, 4, 480, 1140, 60)]);

    $warnings = array_map(fn ($finding) => $this->messages->finding($finding), $report->warnings);

    expect($warnings)->toBe(['Ana, quinta: 1 h 36 min de hora extra.', 'Ana: 32 h do contrato sem turno.'])
        ->and($this->messages->gap(new CoverageGap(2, 1020, 1140, 10, 1)))->toBe('Terça, das 17:00 às 19:00: faltou 1 pessoa com Caixa.');
});

it('only blocks on mandatory rules', function () {
    $blocking = array_filter(ComplianceRule::cases(), fn (ComplianceRule $rule) => $rule->isBlocking());

    expect(array_map(fn ($rule) => $rule->value, array_values($blocking)))
        ->toBe(['unavailable', 'daily-maximum', 'weekly-rest-days', 'rest-between-shifts', 'rest-after-previous-week']);
});

it('refuses two shifts for the same person on the same day', function () {
    (new ScheduleValidator)->validate($this->rules, [], [], [new PlannedShift(1, 1, 480, 600, 0), new PlannedShift(1, 1, 700, 800, 0)]);
})->throws(InvalidArgumentException::class);

<?php

use App\Domain\Scheduling\Compliance\ComplianceReport;
use App\Domain\Scheduling\Compliance\CoverageGap;
use App\Domain\Scheduling\Compliance\Demand;
use App\Domain\Scheduling\Compliance\Finding;
use App\Domain\Scheduling\Compliance\PlannedShift;
use App\Domain\Scheduling\Compliance\ScheduleValidator;
use App\Domain\Scheduling\Compliance\StaffMember;
use App\Domain\Scheduling\Compliance\TimeWindow;
use App\Domain\Scheduling\Compliance\WeekRules;

/**
 * Casos compartilhados com o serviço de escalas (fixtures/rules). O Java confere os mesmos
 * arquivos em SharedRuleCasesTest.java: se as contas se separarem, um dos dois quebra.
 */
const SHARED_RULE_CASES = __DIR__.'/../../../../fixtures/rules';

dataset('rule cases', function () {
    $files = glob(SHARED_RULE_CASES.'/*.json') ?: [];
    sort($files);

    foreach ($files as $file) {
        yield basename($file) => [$file];
    }
});

/**
 * @param  array<string, mixed>  $case
 */
function validateRuleCase(array $case): ComplianceReport
{
    $rules = $case['rules'];
    $windows = fn (array $list) => array_map(fn (array $w) => new TimeWindow($w['weekday'], $w['start'], $w['end']), $list);

    return (new ScheduleValidator)->validate(
        new WeekRules($rules['weeklyMaxMinutes'], $rules['dailyNormalMaxMinutes'], $rules['dailyOvertimeMaxMinutes'], $rules['workDaysPerWeek'], $rules['interShiftRestMinutes']),
        array_map(fn (array $e) => new StaffMember($e['id'], $e['contractWeeklyMinutes'], $e['skillIds'], $windows($e['unavailable']), $windows($e['preferred']), $e['previousSundayEnd'] ?? null), $case['employees']),
        array_map(fn (array $d) => new Demand($d['weekday'], $d['start'], $d['end'], $d['skillId'], $d['minPeople']), $case['demands']),
        array_map(fn (array $s) => new PlannedShift($s['employeeId'], $s['weekday'], $s['start'], $s['end'], $s['breakMinutes']), $case['shifts']),
    );
}

/**
 * @param  list<array<string, mixed>>  $items
 * @return list<array<string, mixed>>
 */
function sortedRuleItems(array $items): array
{
    usort($items, fn (array $a, array $b) => json_encode($a) <=> json_encode($b));

    return $items;
}

it('finds exactly the violations, warnings and gaps the Java service finds', function (string $file) {
    $case = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    $report = validateRuleCase($case);

    $finding = fn (Finding $f) => ['constraint' => $f->rule->value, 'employeeId' => $f->employeeId, 'weekday' => $f->weekday, 'amount' => $f->amount];
    $gap = fn (CoverageGap $g) => ['weekday' => $g->weekday, 'start' => $g->start, 'end' => $g->end, 'skillId' => $g->skillId, 'missing' => $g->missing];

    expect(sortedRuleItems(array_map($finding, $report->violations)))->toBe(sortedRuleItems($case['expected']['violations']), $case['description'])
        ->and(sortedRuleItems(array_map($finding, $report->warnings)))->toBe(sortedRuleItems($case['expected']['warnings']), $case['description'])
        ->and(sortedRuleItems(array_map($gap, $report->gaps)))->toBe(sortedRuleItems($case['expected']['gaps']), $case['description']);
})->with('rule cases');

it('has shared rule cases to check', function () {
    expect(glob(SHARED_RULE_CASES.'/*.json'))->toHaveCount(6);
});

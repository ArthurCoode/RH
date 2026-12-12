package dev.arthur.rhnamao.solver.constraints;

import static org.assertj.core.api.Assertions.assertThat;

import ai.timefold.solver.core.api.score.stream.Constraint;
import ai.timefold.solver.core.api.score.stream.ConstraintFactory;
import ai.timefold.solver.core.api.score.stream.test.ConstraintVerifier;
import dev.arthur.rhnamao.solver.SolverApplication;
import dev.arthur.rhnamao.solver.domain.Employee;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.ShiftOption;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import dev.arthur.rhnamao.solver.problem.HardRuleChecker;
import dev.arthur.rhnamao.solver.problem.ProblemFactory;
import dev.arthur.rhnamao.solver.problem.ResultMapper;
import dev.arthur.rhnamao.solver.problem.SolveRequest;
import dev.arthur.rhnamao.solver.problem.SolveResult;
import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Comparator;
import java.util.HashSet;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.TreeMap;
import java.util.function.BiFunction;
import java.util.stream.Collectors;
import java.util.stream.Stream;
import org.junit.jupiter.params.ParameterizedTest;
import org.junit.jupiter.params.provider.MethodSource;

/**
 * Casos compartilhados com o Laravel (fixtures/rules). O validador em PHP lê os mesmos
 * arquivos (app/tests/Feature/Scheduling/SharedRuleCasesTest.php): se as contas dos dois
 * lados se separarem, um destes testes quebra.
 */
class SharedRuleCasesTest {

    record ShiftInput(long employeeId, int weekday, int start, int end, int breakMinutes) {
    }

    record Finding(String constraint, long employeeId, Integer weekday, int amount) {
    }

    record Expected(List<Finding> violations, List<Finding> warnings, List<SolveResult.Gap> gaps) {
    }

    record RuleCase(
            String description,
            Rules rules,
            List<SolveRequest.EmployeeInput> employees,
            List<SolveRequest.DemandInput> demands,
            List<ShiftInput> shifts,
            Expected expected) {
    }

    private static final Map<String, BiFunction<ScheduleConstraintProvider, ConstraintFactory, Constraint>> CONSTRAINTS =
            new LinkedHashMap<>();

    static {
        CONSTRAINTS.put(ScheduleConstraintProvider.UNAVAILABLE, ScheduleConstraintProvider::unavailable);
        CONSTRAINTS.put(ScheduleConstraintProvider.DAILY_MAXIMUM, ScheduleConstraintProvider::dailyMaximum);
        CONSTRAINTS.put(ScheduleConstraintProvider.WEEKLY_REST_DAYS, ScheduleConstraintProvider::weeklyRestDays);
        CONSTRAINTS.put(ScheduleConstraintProvider.REST_BETWEEN_SHIFTS, ScheduleConstraintProvider::restBetweenShifts);
        CONSTRAINTS.put(ScheduleConstraintProvider.REST_AFTER_PREVIOUS_WEEK, ScheduleConstraintProvider::restAfterPreviousWeek);
        CONSTRAINTS.put(ScheduleConstraintProvider.WEEKLY_OVERTIME, ScheduleConstraintProvider::weeklyOvertime);
        CONSTRAINTS.put(ScheduleConstraintProvider.DAILY_OVERTIME, ScheduleConstraintProvider::dailyOvertime);
        CONSTRAINTS.put(ScheduleConstraintProvider.UNUSED_CONTRACT_HOURS, ScheduleConstraintProvider::unusedContractHours);
        CONSTRAINTS.put(ScheduleConstraintProvider.OUTSIDE_PREFERRED_HOURS, ScheduleConstraintProvider::outsidePreferredHours);
    }

    private final ConstraintVerifier<ScheduleConstraintProvider, WeekSchedule> verifier =
            ConstraintVerifier.build(new ScheduleConstraintProvider(), WeekSchedule.class, EmployeeDay.class);

    static Stream<Path> cases() throws IOException {
        try (var files = Files.list(Path.of("..", "fixtures", "rules"))) {
            return files.filter(path -> path.toString().endsWith(".json")).sorted().toList().stream();
        }
    }

    @ParameterizedTest(name = "{0}")
    @MethodSource("cases")
    void hardRuleCheckerCountsTheExpectedViolations(Path file) throws IOException {
        var ruleCase = read(file);

        Map<String, Integer> expected = new TreeMap<>(ruleCase.expected().violations().stream()
                .collect(Collectors.groupingBy(Finding::constraint, Collectors.summingInt(finding -> 1))));
        Map<String, Integer> actual = new TreeMap<>(HardRuleChecker.check(schedule(ruleCase)).stream()
                .collect(Collectors.toMap(SolveResult.Violation::constraint, SolveResult.Violation::count)));

        assertThat(actual).as(ruleCase.description()).isEqualTo(expected);
    }

    @ParameterizedTest(name = "{0}")
    @MethodSource("cases")
    void everyConstraintPenalizesByTheExpectedAmount(Path file) throws IOException {
        var ruleCase = read(file);
        var schedule = schedule(ruleCase);
        var findings = Stream.concat(ruleCase.expected().violations().stream(), ruleCase.expected().warnings().stream()).toList();

        CONSTRAINTS.forEach((code, constraint) -> {
            int amount = findings.stream().filter(finding -> finding.constraint().equals(code)).mapToInt(Finding::amount).sum();
            verifier.verifyThat(constraint).givenSolution(schedule).penalizesBy(file.getFileName() + " / " + code, amount);
        });

        int missingPersonMinutes = ruleCase.expected().gaps().stream()
                .mapToInt(gap -> gap.missing() * (gap.end() - gap.start()))
                .sum();
        verifier.verifyThat(ScheduleConstraintProvider::minimumCoverage).givenSolution(schedule)
                .penalizesBy(file.getFileName() + " / minimum-coverage", missingPersonMinutes);
    }

    @ParameterizedTest(name = "{0}")
    @MethodSource("cases")
    void gapsMatchTheExpectedBands(Path file) throws IOException {
        var ruleCase = read(file);

        assertThat(sorted(ResultMapper.gaps(schedule(ruleCase))))
                .as(ruleCase.description())
                .isEqualTo(sorted(ruleCase.expected().gaps()));
    }

    private static RuleCase read(Path file) throws IOException {
        return SolverApplication.objectMapper().readValue(Files.readAllBytes(file), RuleCase.class);
    }

    /** Cada turno vira um EmployeeDay com uma única opção: a solução já pronta. */
    private static WeekSchedule schedule(RuleCase ruleCase) {
        Map<Long, Employee> employees = new LinkedHashMap<>();
        for (var input : ruleCase.employees()) {
            employees.put(input.id(), new Employee(input.id(), input.contractWeeklyMinutes(),
                    input.skillIds() == null ? null : new HashSet<>(input.skillIds()), input.unavailable(), input.preferred(),
                    input.previousSundayEnd()));
        }

        List<EmployeeDay> days = ruleCase.shifts().stream()
                .map(shift -> {
                    var option = new ShiftOption(shift.start(), shift.end(), shift.breakMinutes());
                    return new EmployeeDay(employees.get(shift.employeeId()), shift.weekday(), List.of(option), option);
                })
                .toList();

        return new WeekSchedule(ruleCase.rules(), List.copyOf(employees.values()),
                ProblemFactory.slots(ruleCase.demands()), days);
    }

    private static List<SolveResult.Gap> sorted(List<SolveResult.Gap> gaps) {
        return gaps.stream()
                .sorted(Comparator.comparingInt(SolveResult.Gap::weekday)
                        .thenComparing(gap -> Objects.requireNonNullElse(gap.skillId(), -1L))
                        .thenComparingInt(SolveResult.Gap::start))
                .toList();
    }
}

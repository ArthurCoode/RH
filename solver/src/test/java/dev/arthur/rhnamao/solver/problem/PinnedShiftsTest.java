package dev.arthur.rhnamao.solver.problem;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

import ai.timefold.solver.core.api.solver.SolverFactory;
import ai.timefold.solver.core.config.solver.SolverConfig;
import ai.timefold.solver.core.config.solver.termination.TerminationConfig;
import dev.arthur.rhnamao.solver.constraints.ScheduleConstraintProvider;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.ShiftOption;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.time.Duration;
import java.util.ArrayList;
import java.util.List;
import org.junit.jupiter.api.Test;

/**
 * F4-E4: "gerar de novo mantendo os meus ajustes". Turnos travados entram prontos e o
 * solver completa o resto; o descanso de domingo para segunda olha a semana anterior.
 */
class PinnedShiftsTest {

    static SolveRequest withPinsAndPreviousWeek(List<SolveRequest.PinnedShift> pins, long tiredEmployee, int leftSundayAt) {
        var base = Scenarios.store15("pins", "http://127.0.0.1/unused", 6, 3);
        List<SolveRequest.EmployeeInput> employees = new ArrayList<>();
        for (var input : base.employees()) {
            employees.add(new SolveRequest.EmployeeInput(input.id(), input.contractWeeklyMinutes(), input.skillIds(),
                    input.unavailable(), input.preferred(), input.id() == tiredEmployee ? leftSundayAt : null));
        }
        return new SolveRequest(base.runId(), base.callbackUrl(), base.limits(), base.rules(), base.shiftSettings(),
                employees, base.demands(), pins);
    }

    @Test
    void pinnedDayEntersReadyEvenOutsideOpeningHours() {
        // Domingo não tem cobertura das 18h; mesmo assim o gestor travou um turno ali.
        var pin = new SolveRequest.PinnedShift(1, 7, 900, 1200, 15);
        var schedule = ProblemFactory.create(withPinsAndPreviousWeek(List.of(pin), -1, 0));

        var sunday = schedule.getDays().stream().filter(day -> day.getId().equals("1-7")).toList();
        assertThat(sunday).singleElement().satisfies(day -> {
            assertThat(day.isPinned()).isTrue();
            assertThat(day.getShift()).isEqualTo(new ShiftOption(900, 1200, 15));
            assertThat(day.getOptions()).containsExactly(new ShiftOption(900, 1200, 15));
        });
        assertThat(schedule.getDays().stream().filter(day -> day.getId().equals("2-7")))
                .singleElement().satisfies(day -> assertThat(day.isPinned()).isFalse());
    }

    @Test
    void solverKeepsPinnedShiftsAndRespectsRestFromLastSunday() {
        var pins = List.of(
                new SolveRequest.PinnedShift(1, 1, 420, 900, 60),
                new SolveRequest.PinnedShift(3, 3, 720, 1260, 60));
        // A pessoa 2 saiu à meia-noite no domingo anterior: na segunda, só depois das 11:00.
        var request = withPinsAndPreviousWeek(pins, 2, 1440);

        var config = new SolverConfig()
                .withSolutionClass(WeekSchedule.class)
                .withEntityClasses(EmployeeDay.class)
                .withConstraintProviderClass(ScheduleConstraintProvider.class)
                .withRandomSeed(7L)
                .withTerminationConfig(new TerminationConfig().withSpentLimit(Duration.ofSeconds(6)).withUnimprovedSpentLimit(Duration.ofSeconds(3)));
        WeekSchedule solution = SolverFactory.<WeekSchedule>create(config).buildSolver().solve(ProblemFactory.create(request));

        assertThat(solution.getScore().hardScore()).isZero();
        assertThat(day(solution, "1-1").getShift()).isEqualTo(new ShiftOption(420, 900, 60));
        assertThat(day(solution, "3-3").getShift()).isEqualTo(new ShiftOption(720, 1260, 60));
        var monday = day(solution, "2-1").getShift();
        assertThat(monday == null || monday.start() >= 660).as("segunda da pessoa 2: %s", monday).isTrue();
        assertThat(HardRuleChecker.check(solution)).isEmpty();
    }

    @Test
    void rejectsPinsOfUnknownPeopleOrTwiceTheSameDay() {
        var pins = List.of(
                new SolveRequest.PinnedShift(999, 1, 420, 900, 60),
                new SolveRequest.PinnedShift(1, 2, 420, 900, 60),
                new SolveRequest.PinnedShift(1, 2, 600, 900, 0));

        assertThatThrownBy(() -> RequestValidator.validate(withPinsAndPreviousWeek(pins, -1, 0)))
                .isInstanceOf(InvalidProblem.class)
                .hasMessageContaining("999")
                .hasMessageContaining("weekday=2");
    }

    private static EmployeeDay day(WeekSchedule schedule, String id) {
        return schedule.getDays().stream().filter(day -> day.getId().equals(id)).findFirst().orElseThrow();
    }
}

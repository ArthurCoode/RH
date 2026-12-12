package dev.arthur.rhnamao.solver.problem;

import static org.assertj.core.api.Assertions.assertThat;

import ai.timefold.solver.core.api.solver.SolutionManager;
import ai.timefold.solver.core.api.solver.SolverFactory;
import ai.timefold.solver.core.config.solver.SolverConfig;
import dev.arthur.rhnamao.solver.constraints.ScheduleConstraintProvider;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.ShiftOption;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.util.Random;
import org.junit.jupiter.api.Test;

/**
 * O checador e as restrições hard precisam concordar: sem violação no checador
 * ⇔ pontuação hard igual a zero. Testado com escalas aleatórias.
 */
class HardRuleCheckerTest {

    @Test
    void agreesWithTheHardScoreOnRandomSchedules() {
        var factory = SolverFactory.<WeekSchedule>create(new SolverConfig()
                .withSolutionClass(WeekSchedule.class)
                .withEntityClasses(EmployeeDay.class)
                .withConstraintProviderClass(ScheduleConstraintProvider.class));
        SolutionManager<WeekSchedule, ai.timefold.solver.core.api.score.HardMediumSoftScore> solutionManager = SolutionManager.create(factory);
        var random = new Random(7);

        for (int round = 0; round < 200; round++) {
            WeekSchedule base = ProblemFactory.create(Scenarios.store15("r", "http://127.0.0.1/x", 1, 1));
            // Turnos aleatórios, inclusive fora da lista, para provocar violações de todo tipo.
            var days = new java.util.ArrayList<EmployeeDay>();
            for (var employee : base.getEmployees()) {
                for (int weekday = 1; weekday <= 7; weekday++) {
                    ShiftOption shift = null;
                    if (random.nextInt(3) != 0) {
                        int start = 360 + random.nextInt(10) * 60;
                        int end = Math.min(1440, start + 240 + random.nextInt(9) * 60);
                        shift = new ShiftOption(start, end, 0);
                    }
                    days.add(new EmployeeDay(employee, weekday, shift == null ? java.util.List.of() : java.util.List.of(shift), shift));
                }
            }
            WeekSchedule schedule = new WeekSchedule(base.getRules(), base.getEmployees(), base.getSlots(), days);

            var score = solutionManager.update(schedule);
            var violations = HardRuleChecker.check(schedule);

            assertThat(violations.isEmpty()).as("rodada %d, pontuação %s, violações %s", round, score, violations)
                    .isEqualTo(score.hardScore() == 0);
        }
    }
}

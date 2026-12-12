package dev.arthur.rhnamao.solver.problem;

import dev.arthur.rhnamao.solver.constraints.ScheduleConstraintProvider;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.stream.Collectors;

/**
 * Lista as regras obrigatórias quebradas numa solução, para mostrar ao gestor.
 *
 * Por que não usar a análise de pontuação do Timefold: na versão 2.x ela faz parte da
 * edição comercial. Esta checagem é simples e espelha as restrições hard; o teste
 * HardRuleCheckerTest garante que os dois concordam. O validador em PHP
 * (ScheduleValidator.php) faz a mesma conta; os casos de fixtures/rules são
 * conferidos pelos dois lados (SharedRuleCasesTest).
 */
public final class HardRuleChecker {

    private HardRuleChecker() {
    }

    public static List<SolveResult.Violation> check(WeekSchedule schedule) {
        Rules rules = schedule.getRules();
        Map<String, Integer> counts = new LinkedHashMap<>();
        List<EmployeeDay> working = schedule.getDays().stream().filter(EmployeeDay::isWorking).toList();

        for (var day : working) {
            if (day.unavailableMinutes() > 0) {
                counts.merge(ScheduleConstraintProvider.UNAVAILABLE, 1, Integer::sum);
            }
            if (day.workMinutes() > rules.dailyMaxMinutes()) {
                counts.merge(ScheduleConstraintProvider.DAILY_MAXIMUM, 1, Integer::sum);
            }
            if (day.getWeekday() == 1 && day.getEmployee().previousSundayEnd() != null
                    && ScheduleConstraintProvider.restAfterPreviousWeekMinutes(day) < rules.interShiftRestMinutes()) {
                counts.merge(ScheduleConstraintProvider.REST_AFTER_PREVIOUS_WEEK, 1, Integer::sum);
            }
        }

        Map<Long, List<EmployeeDay>> byEmployee = working.stream()
                .collect(Collectors.groupingBy(EmployeeDay::employeeId));

        for (var days : byEmployee.values()) {
            if (days.size() > rules.workDaysPerWeek()) {
                counts.merge(ScheduleConstraintProvider.WEEKLY_REST_DAYS, 1, Integer::sum);
            }

            List<EmployeeDay> sorted = new ArrayList<>(days);
            sorted.sort(Comparator.comparingInt(EmployeeDay::getWeekday));
            for (int i = 0; i + 1 < sorted.size(); i++) {
                var today = sorted.get(i);
                var next = sorted.get(i + 1);
                if (next.getWeekday() == today.getWeekday() + 1
                        && (24 * 60 - today.getShift().end()) + next.getShift().start() < rules.interShiftRestMinutes()) {
                    counts.merge(ScheduleConstraintProvider.REST_BETWEEN_SHIFTS, 1, Integer::sum);
                }
            }
        }

        return counts.entrySet().stream()
                .map(entry -> new SolveResult.Violation(entry.getKey(), entry.getValue()))
                .toList();
    }
}

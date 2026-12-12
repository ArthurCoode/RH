package dev.arthur.rhnamao.solver.problem;

import dev.arthur.rhnamao.solver.domain.CoverageSlot;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.stream.Collectors;

/**
 * Converte a solução do Timefold no formato do callback: turnos, buracos de cobertura
 * (pedaços de 15 min juntados em faixas) e pontuação.
 */
public final class ResultMapper {

    private ResultMapper() {
    }

    public static SolveResult toResult(String runId, String event, WeekSchedule schedule,
            List<SolveResult.Violation> hardViolations, long elapsedMs) {
        var score = schedule.getScore();
        var resultScore = score == null
                ? null
                : new SolveResult.Score(score.hardScore(), score.mediumScore(), score.softScore(), score.isFeasible());

        return new SolveResult(runId, event, resultScore, assignments(schedule), gaps(schedule),
                hardViolations, elapsedMs, null);
    }

    static List<SolveResult.Assignment> assignments(WeekSchedule schedule) {
        return schedule.getDays().stream()
                .filter(EmployeeDay::isWorking)
                .map(day -> new SolveResult.Assignment(
                        day.employeeId(),
                        day.getWeekday(),
                        day.getShift().start(),
                        day.getShift().end(),
                        day.getShift().breakMinutes(),
                        day.getShift().workMinutes()))
                .sorted(Comparator.comparingInt(SolveResult.Assignment::weekday)
                        .thenComparingInt(SolveResult.Assignment::start)
                        .thenComparingLong(SolveResult.Assignment::employeeId))
                .toList();
    }

    public static List<SolveResult.Gap> gaps(WeekSchedule schedule) {
        Map<Integer, List<EmployeeDay>> workingByDay = schedule.getDays().stream()
                .filter(EmployeeDay::isWorking)
                .collect(Collectors.groupingBy(EmployeeDay::getWeekday));

        List<CoverageSlot> slots = schedule.getSlots().stream()
                .sorted(Comparator.comparingInt(CoverageSlot::weekday)
                        .thenComparing(slot -> Objects.toString(slot.skillId(), ""))
                        .thenComparingInt(CoverageSlot::start))
                .toList();

        List<SolveResult.Gap> gaps = new ArrayList<>();
        for (var slot : slots) {
            long present = workingByDay.getOrDefault(slot.weekday(), List.of()).stream()
                    .filter(day -> day.covers(slot))
                    .count();
            int missing = (int) Math.max(0, slot.required() - present);
            if (missing == 0) {
                continue;
            }

            int last = gaps.size() - 1;
            if (last >= 0) {
                var previous = gaps.get(last);
                if (previous.weekday() == slot.weekday()
                        && Objects.equals(previous.skillId(), slot.skillId())
                        && previous.end() == slot.start()
                        && previous.missing() == missing) {
                    gaps.set(last, new SolveResult.Gap(previous.weekday(), previous.start(), slot.end(), previous.skillId(), missing));
                    continue;
                }
            }
            gaps.add(new SolveResult.Gap(slot.weekday(), slot.start(), slot.end(), slot.skillId(), missing));
        }

        return gaps;
    }
}

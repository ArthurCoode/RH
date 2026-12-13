package dev.arthur.rhnamao.solver.problem;

import java.util.List;

public record SolveResult(
        String runId,
        String event,
        Score score,
        List<Assignment> assignments,
        List<Gap> gaps,
        List<Violation> hardViolations,
        long elapsedMs,
        String error) {

    public record Score(long hard, long medium, long soft, boolean feasible) {
    }

    public record Assignment(long employeeId, int weekday, int start, int end, int breakMinutes, int workMinutes) {
    }

    public record Gap(int weekday, int start, int end, Long skillId, int missing) {
    }

    public record Violation(String constraint, int count) {
    }

    public static SolveResult failed(String runId, String error, long elapsedMs) {
        return new SolveResult(runId, "failed", null, List.of(), List.of(), List.of(), elapsedMs, error);
    }
}

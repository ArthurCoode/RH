package dev.arthur.rhnamao.solver.problem;

import java.util.List;

/**
 * O que o serviço devolve ao Laravel em cada callback (progresso e final).
 *
 * @param event progress | done | failed
 */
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

    /** Um turno de uma pessoa num dia. Horários em minutos desde 00:00. */
    public record Assignment(long employeeId, int weekday, int start, int end, int breakMinutes, int workMinutes) {
    }

    /** "Na terça, das 17:00 às 19:00, faltou 1 pessoa (com a competência X)". */
    public record Gap(int weekday, int start, int end, Long skillId, int missing) {
    }

    /** Regra obrigatória quebrada: nome da regra e quantas vezes. */
    public record Violation(String constraint, int count) {
    }

    public static SolveResult failed(String runId, String error, long elapsedMs) {
        return new SolveResult(runId, "failed", null, List.of(), List.of(), List.of(), elapsedMs, error);
    }
}

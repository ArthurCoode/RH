package dev.arthur.rhnamao.solver.problem;

import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.TimeWindow;
import java.util.List;

/**
 * O problema inteiro, como o Laravel envia em POST /solve.
 * Contrato de exemplo: fixtures/solver/solve-request.example.json (lido pelos testes dos dois lados).
 */
public record SolveRequest(
        String runId,
        String callbackUrl,
        Limits limits,
        Rules rules,
        ShiftSettings shiftSettings,
        List<EmployeeInput> employees,
        List<DemandInput> demands) {

    /** Tempo máximo de busca e tempo sem melhora antes de parar. */
    public record Limits(int spentSeconds, int unimprovedSeconds) {
    }

    /** De quanto em quanto tempo um turno pode começar e quais durações de trabalho testar. */
    public record ShiftSettings(int stepMinutes, List<Integer> workLengthsMinutes) {
    }

    public record EmployeeInput(
            long id,
            int contractWeeklyMinutes,
            List<Long> skillIds,
            List<TimeWindow> unavailable,
            List<TimeWindow> preferred) {
    }

    /** "Na segunda, das 07:00 às 19:00, pelo menos 3 pessoas" (skillId nulo = qualquer pessoa). */
    public record DemandInput(int weekday, int start, int end, Long skillId, int minPeople) {
    }
}

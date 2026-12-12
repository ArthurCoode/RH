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
        List<DemandInput> demands,
        List<PinnedShift> pinned) {

    public SolveRequest {
        pinned = pinned == null ? List.of() : List.copyOf(pinned);
    }

    /** Sem turnos travados (o caso mais comum). */
    public SolveRequest(String runId, String callbackUrl, Limits limits, Rules rules, ShiftSettings shiftSettings,
            List<EmployeeInput> employees, List<DemandInput> demands) {
        this(runId, callbackUrl, limits, rules, shiftSettings, employees, demands, List.of());
    }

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
            List<TimeWindow> preferred,
            Integer previousSundayEnd) {

        /** Sem turno no domingo da semana anterior. */
        public EmployeeInput(long id, int contractWeeklyMinutes, List<Long> skillIds,
                List<TimeWindow> unavailable, List<TimeWindow> preferred) {
            this(id, contractWeeklyMinutes, skillIds, unavailable, preferred, null);
        }
    }

    /**
     * Turno que o gestor ajustou à mão e travou: entra pronto na escala, o solver não mexe
     * nele e completa o resto em volta.
     */
    public record PinnedShift(long employeeId, int weekday, int start, int end, int breakMinutes) {
    }

    /** "Na segunda, das 07:00 às 19:00, pelo menos 3 pessoas" (skillId nulo = qualquer pessoa). */
    public record DemandInput(int weekday, int start, int end, Long skillId, int minPeople) {
    }
}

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

    public SolveRequest(String runId, String callbackUrl, Limits limits, Rules rules, ShiftSettings shiftSettings,
            List<EmployeeInput> employees, List<DemandInput> demands) {
        this(runId, callbackUrl, limits, rules, shiftSettings, employees, demands, List.of());
    }

    public record Limits(int spentSeconds, int unimprovedSeconds) {
    }

    public record ShiftSettings(int stepMinutes, List<Integer> workLengthsMinutes) {
    }

    public record EmployeeInput(
            long id,
            int contractWeeklyMinutes,
            List<Long> skillIds,
            List<TimeWindow> unavailable,
            List<TimeWindow> preferred,
            Integer previousSundayEnd) {

        public EmployeeInput(long id, int contractWeeklyMinutes, List<Long> skillIds,
                List<TimeWindow> unavailable, List<TimeWindow> preferred) {
            this(id, contractWeeklyMinutes, skillIds, unavailable, preferred, null);
        }
    }

    public record PinnedShift(long employeeId, int weekday, int start, int end, int breakMinutes) {
    }

    public record DemandInput(int weekday, int start, int end, Long skillId, int minPeople) {
    }
}

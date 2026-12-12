package dev.arthur.rhnamao.solver.problem;

import dev.arthur.rhnamao.solver.domain.BreakRule;
import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.TimeWindow;
import java.util.ArrayList;
import java.util.List;

/** Cenários realistas para medir a qualidade e o tempo da solução. */
public final class Scenarios {

    public static final long CAIXA = 10L;

    private Scenarios() {
    }

    public static Rules rules() {
        return new Rules(2520, 504, 120, 5, 660, List.of(new BreakRule(360, 60), new BreakRule(240, 15)));
    }

    public static SolveRequest.ShiftSettings shiftSettings() {
        return new SolveRequest.ShiftSettings(30, List.of(240, 360, 420, 480, 504, 564, 624));
    }

    /**
     * Loja de 15 pessoas: segunda a sábado das 07:00 às 21:00 com 4 pessoas (1 no caixa),
     * domingo das 08:00 às 14:00 com 3. Cinco pessoas sabem operar o caixa, três trabalham
     * 30h, duas estudam de manhã e duas preferem a manhã.
     */
    public static SolveRequest store15(String runId, String callbackUrl, int spentSeconds, int unimprovedSeconds) {
        List<SolveRequest.EmployeeInput> employees = new ArrayList<>();
        for (long id = 1; id <= 15; id++) {
            List<Long> skills = id <= 5 ? List.of(CAIXA) : List.of();
            int contract = id >= 13 ? 1800 : 2520;
            List<TimeWindow> unavailable = new ArrayList<>();
            List<TimeWindow> preferred = new ArrayList<>();
            if (id == 6 || id == 7) {
                for (int weekday = 1; weekday <= 5; weekday++) {
                    unavailable.add(new TimeWindow(weekday, 420, 720)); // estuda das 7h às 12h
                }
            }
            if (id == 8 || id == 9) {
                for (int weekday = 1; weekday <= 6; weekday++) {
                    preferred.add(new TimeWindow(weekday, 420, 960)); // prefere 7h–16h
                }
            }
            employees.add(new SolveRequest.EmployeeInput(id, contract, skills, unavailable, preferred));
        }

        List<SolveRequest.DemandInput> demands = new ArrayList<>();
        for (int weekday = 1; weekday <= 6; weekday++) {
            demands.add(new SolveRequest.DemandInput(weekday, 420, 1260, null, 4));
            demands.add(new SolveRequest.DemandInput(weekday, 420, 1260, CAIXA, 1));
        }
        demands.add(new SolveRequest.DemandInput(7, 480, 840, null, 3));

        return new SolveRequest(runId, callbackUrl, new SolveRequest.Limits(spentSeconds, unimprovedSeconds),
                rules(), shiftSettings(), employees, demands);
    }
}

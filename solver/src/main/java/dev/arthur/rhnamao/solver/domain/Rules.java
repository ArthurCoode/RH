package dev.arthur.rhnamao.solver.domain;

import java.util.Comparator;
import java.util.List;

/**
 * Regras de jornada recebidas do Laravel. O serviço não tem nenhum número da lei
 * escrito no código: tudo chega aqui (regra de ouro do plano, seção 6).
 */
public record Rules(
        int weeklyMaxMinutes,
        int dailyNormalMaxMinutes,
        int dailyOvertimeMaxMinutes,
        int workDaysPerWeek,
        int interShiftRestMinutes,
        List<BreakRule> breaks) {

    public Rules {
        breaks = breaks == null ? List.of() : List.copyOf(breaks);
    }

    public int dailyMaxMinutes() {
        return dailyNormalMaxMinutes + dailyOvertimeMaxMinutes;
    }

    /** Pausa obrigatória para uma jornada de workMinutes (a maior regra que se aplica). */
    public int breakFor(int workMinutes) {
        return breaks.stream()
                .filter(rule -> workMinutes > rule.aboveMinutes())
                .max(Comparator.comparingInt(BreakRule::aboveMinutes))
                .map(BreakRule::breakMinutes)
                .orElse(0);
    }
}

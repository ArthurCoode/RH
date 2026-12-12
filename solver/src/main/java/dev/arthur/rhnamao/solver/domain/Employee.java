package dev.arthur.rhnamao.solver.domain;

import java.util.List;
import java.util.Set;

/**
 * Fato do problema: quem pode trabalhar. Só ids e números; o nome fica no Laravel.
 *
 * previousSundayEnd: a que horas a pessoa saiu no domingo da semana anterior (minutos desde
 * 00:00), ou null se folgou. Serve para o descanso de domingo para segunda.
 */
public record Employee(
        long id,
        int contractWeeklyMinutes,
        Set<Long> skillIds,
        List<TimeWindow> unavailable,
        List<TimeWindow> preferred,
        Integer previousSundayEnd) {

    public Employee(long id, int contractWeeklyMinutes, Set<Long> skillIds,
            List<TimeWindow> unavailable, List<TimeWindow> preferred) {
        this(id, contractWeeklyMinutes, skillIds, unavailable, preferred, null);
    }

    public Employee {
        skillIds = skillIds == null ? Set.of() : Set.copyOf(skillIds);
        unavailable = unavailable == null ? List.of() : List.copyOf(unavailable);
        preferred = preferred == null ? List.of() : List.copyOf(preferred);
    }

    public boolean hasSkill(Long skillId) {
        return skillId == null || skillIds.contains(skillId);
    }

    /** Horas que o contrato cobre sem hora extra: o menor entre o contrato e o limite legal. */
    public int baseWeeklyMinutes(Rules rules) {
        return Math.min(contractWeeklyMinutes, rules.weeklyMaxMinutes());
    }

    /** Minutos do turno que caem em períodos em que a pessoa não pode trabalhar. */
    public int unavailableMinutes(int weekday, ShiftOption shift) {
        return unavailable.stream()
                .filter(window -> window.weekday() == weekday)
                .mapToInt(window -> window.overlapMinutes(shift.start(), shift.end()))
                .sum();
    }

    /**
     * Minutos do turno fora do horário preferido. Só vale para dias em que a pessoa
     * marcou alguma preferência; nos outros dias, qualquer horário serve.
     */
    public int minutesOutsidePreferred(int weekday, ShiftOption shift) {
        List<TimeWindow> sameDay = preferred.stream()
                .filter(window -> window.weekday() == weekday)
                .toList();

        if (sameDay.isEmpty()) {
            return 0;
        }

        int inside = sameDay.stream()
                .mapToInt(window -> window.overlapMinutes(shift.start(), shift.end()))
                .sum();

        return Math.max(0, shift.spanMinutes() - inside);
    }
}

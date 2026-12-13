package dev.arthur.rhnamao.solver.domain;

import java.util.List;
import java.util.Set;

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

    public int baseWeeklyMinutes(Rules rules) {
        return Math.min(contractWeeklyMinutes, rules.weeklyMaxMinutes());
    }

    public int unavailableMinutes(int weekday, ShiftOption shift) {
        return unavailable.stream()
                .filter(window -> window.weekday() == weekday)
                .mapToInt(window -> window.overlapMinutes(shift.start(), shift.end()))
                .sum();
    }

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

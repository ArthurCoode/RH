package dev.arthur.rhnamao.solver.constraints;

import ai.timefold.solver.core.api.score.stream.test.ConstraintVerifier;
import dev.arthur.rhnamao.solver.domain.BreakRule;
import dev.arthur.rhnamao.solver.domain.CoverageSlot;
import dev.arthur.rhnamao.solver.domain.Employee;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.ShiftOption;
import dev.arthur.rhnamao.solver.domain.TimeWindow;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.util.List;
import java.util.Set;
import org.junit.jupiter.api.Nested;
import org.junit.jupiter.api.Test;

/**
 * Cada restrição testada sozinha, com um caso que passa e um que viola.
 * penalizesBy confere o tamanho da violação (minutos, dias...), antes do peso da restrição.
 * Números das regras: os do padrão provisório (42h, 8h24/dia, 2h extra, 11h de descanso).
 */
class ScheduleConstraintProviderTest {

    static final Rules RULES = new Rules(2520, 504, 120, 5, 660,
            List.of(new BreakRule(360, 60), new BreakRule(240, 15)));

    static final long CAIXA = 7L;

    private final ConstraintVerifier<ScheduleConstraintProvider, WeekSchedule> verifier =
            ConstraintVerifier.build(new ScheduleConstraintProvider(), WeekSchedule.class, EmployeeDay.class);

    static Employee employee(long id) {
        return new Employee(id, 2520, Set.of(), List.of(), List.of());
    }

    record DayShift(int weekday, ShiftOption option) {
    }

    static DayShift shift(int weekday, String from, String to, int breakMinutes) {
        return new DayShift(weekday, new ShiftOption(minutes(from), minutes(to), breakMinutes));
    }

    static EmployeeDay day(Employee employee, DayShift shift) {
        return new EmployeeDay(employee, shift.weekday(), List.of(shift.option()), shift.option());
    }

    static EmployeeDay off(Employee employee, int weekday) {
        return new EmployeeDay(employee, weekday, List.of(), null);
    }

    static int minutes(String time) {
        String[] parts = time.split(":");
        return Integer.parseInt(parts[0]) * 60 + Integer.parseInt(parts[1]);
    }

    @Nested
    class Unavailable {

        @Test
        void shiftInsideUnavailableTimeIsPenalizedByOverlappingMinutes() {
            var studies = new Employee(1, 2520, Set.of(), List.of(new TimeWindow(1, minutes("07:00"), minutes("12:00"))), List.of());

            verifier.verifyThat(ScheduleConstraintProvider::unavailable)
                    .given(day(studies, shift(1, "10:00", "19:00", 60)))
                    .penalizesBy(120);
        }

        @Test
        void shiftOutsideUnavailableTimeIsFine() {
            var studies = new Employee(1, 2520, Set.of(), List.of(new TimeWindow(1, minutes("07:00"), minutes("12:00"))), List.of());

            verifier.verifyThat(ScheduleConstraintProvider::unavailable)
                    .given(day(studies, shift(1, "12:00", "21:00", 60)), day(studies, shift(2, "07:00", "16:00", 60)))
                    .hasNoImpact();
        }
    }

    @Nested
    class DailyMaximum {

        @Test
        void workAboveNormalPlusOvertimeIsPenalized() {
            // 11h de trabalho (12h com pausa) > 8h24 + 2h = 10h24 → 36 min acima.
            verifier.verifyThat(ScheduleConstraintProvider::dailyMaximum)
                    .given(RULES, day(employee(1), shift(1, "07:00", "19:00", 60)))
                    .penalizesBy(36);
        }

        @Test
        void workUpToTheLimitIsFine() {
            verifier.verifyThat(ScheduleConstraintProvider::dailyMaximum)
                    .given(RULES, day(employee(1), shift(1, "07:00", "18:24", 60)))
                    .hasNoImpact();
        }
    }

    @Nested
    class WeeklyRestDays {

        @Test
        void sixWorkedDaysBreaksTheTwoRestDays() {
            var ana = employee(1);
            var week = java.util.stream.IntStream.rangeClosed(1, 6)
                    .mapToObj(weekday -> (Object) day(ana, shift(weekday, "08:00", "12:00", 0)))
                    .toList();

            verifier.verifyThat(ScheduleConstraintProvider::weeklyRestDays)
                    .given(concat(RULES, week))
                    .penalizesBy(1);
        }

        @Test
        void fiveWorkedDaysAndDaysOffAreFine() {
            var ana = employee(1);
            var week = new java.util.ArrayList<Object>();
            week.add(RULES);
            for (int weekday = 1; weekday <= 5; weekday++) {
                week.add(day(ana, shift(weekday, "08:00", "12:00", 0)));
            }
            week.add(off(ana, 6));
            week.add(off(ana, 7));

            verifier.verifyThat(ScheduleConstraintProvider::weeklyRestDays)
                    .given(week.toArray())
                    .hasNoImpact();
        }
    }

    @Nested
    class RestBetweenShifts {

        @Test
        void closingThenOpeningTheNextDayIsPenalizedByMissingRest() {
            var ana = employee(1);
            // Sai 22:00, volta 07:00: 9h de descanso, faltam 2h (120 min).
            verifier.verifyThat(ScheduleConstraintProvider::restBetweenShifts)
                    .given(RULES, day(ana, shift(1, "13:00", "22:00", 60)), day(ana, shift(2, "07:00", "16:00", 60)))
                    .penalizesBy(120);
        }

        @Test
        void elevenHoursOfRestIsFine() {
            var ana = employee(1);
            verifier.verifyThat(ScheduleConstraintProvider::restBetweenShifts)
                    .given(RULES, day(ana, shift(1, "11:00", "20:00", 60)), day(ana, shift(2, "07:00", "16:00", 60)))
                    .hasNoImpact();
        }

        @Test
        void differentPeopleOrNonConsecutiveDaysAreIgnored() {
            var ana = employee(1);
            var bia = employee(2);
            verifier.verifyThat(ScheduleConstraintProvider::restBetweenShifts)
                    .given(RULES,
                            day(ana, shift(1, "13:00", "22:00", 60)),
                            day(bia, shift(2, "07:00", "16:00", 60)),
                            day(ana, shift(3, "07:00", "16:00", 60)))
                    .hasNoImpact();
        }
    }

    @Nested
    class RestAfterPreviousWeek {

        static Employee leftSundayAt(long id, String time) {
            return new Employee(id, 2520, Set.of(), List.of(), List.of(), minutes(time));
        }

        @Test
        void closingLastSundayThenOpeningMondayIsPenalized() {
            // Saiu 22:00 no domingo anterior, entra 07:00 na segunda: faltam 2h.
            verifier.verifyThat(ScheduleConstraintProvider::restAfterPreviousWeek)
                    .given(RULES, day(leftSundayAt(1, "22:00"), shift(1, "07:00", "16:00", 60)))
                    .penalizesBy(120);
        }

        @Test
        void enoughRestOrNoSundayShiftIsFine() {
            verifier.verifyThat(ScheduleConstraintProvider::restAfterPreviousWeek)
                    .given(RULES,
                            day(leftSundayAt(1, "14:00"), shift(1, "07:00", "16:00", 60)),
                            day(employee(2), shift(1, "07:00", "16:00", 60)),
                            day(leftSundayAt(3, "22:00"), shift(2, "07:00", "16:00", 60)))
                    .hasNoImpact();
        }
    }

    @Nested
    class MinimumCoverage {

        @Test
        void missingPeopleArePenalizedInPersonMinutes() {
            var slot = new CoverageSlot("1-420-435-all", 1, 420, 435, null, 2);
            // Ninguém presente: faltam 2 pessoas × 15 min.
            verifier.verifyThat(ScheduleConstraintProvider::minimumCoverage)
                    .given(slot, off(employee(1), 1))
                    .penalizesBy(30);
        }

        @Test
        void onePresentOfTwoRequired() {
            var slot = new CoverageSlot("1-420-435-all", 1, 420, 435, null, 2);
            verifier.verifyThat(ScheduleConstraintProvider::minimumCoverage)
                    .given(slot, day(employee(1), shift(1, "07:00", "16:00", 60)))
                    .penalizesBy(15);
        }

        @Test
        void skillSlotOnlyCountsPeopleWithTheSkill() {
            var slot = new CoverageSlot("1-420-435-7", 1, 420, 435, CAIXA, 1);
            var cashier = new Employee(2, 2520, Set.of(CAIXA), List.of(), List.of());

            verifier.verifyThat(ScheduleConstraintProvider::minimumCoverage)
                    .given(slot, day(employee(1), shift(1, "07:00", "16:00", 60)))
                    .penalizesBy(15);

            verifier.verifyThat(ScheduleConstraintProvider::minimumCoverage)
                    .given(slot, day(cashier, shift(1, "07:00", "16:00", 60)))
                    .hasNoImpact();
        }

        @Test
        void shiftMustCoverTheWholeSlotAndTheSameDay() {
            var slot = new CoverageSlot("1-420-435-all", 1, 420, 435, null, 1);
            verifier.verifyThat(ScheduleConstraintProvider::minimumCoverage)
                    .given(slot,
                            day(employee(1), shift(1, "07:10", "16:10", 60)),
                            day(employee(2), shift(2, "07:00", "16:00", 60)))
                    .penalizesBy(15);
        }
    }

    @Nested
    class Overtime {

        @Test
        void weeklyMinutesAboveTheContractArePenalized() {
            var partTime = new Employee(1, 600, Set.of(), List.of(), List.of()); // 10h por semana
            verifier.verifyThat(ScheduleConstraintProvider::weeklyOvertime)
                    .given(RULES,
                            day(partTime, shift(1, "08:00", "14:15", 15)), // 6h
                            day(partTime, shift(2, "08:00", "14:15", 15))) // 6h
                    .penalizesBy(120);
        }

        @Test
        void contractAboveTheLegalLimitStillUsesTheLegalLimit() {
            var oldContract = new Employee(1, 2640, Set.of(), List.of(), List.of()); // 44h
            var week = new java.util.ArrayList<Object>();
            week.add(RULES);
            for (int weekday = 1; weekday <= 5; weekday++) {
                week.add(day(oldContract, shift(weekday, "07:00", "16:48", 60))); // 8h48 × 5 = 44h
            }
            // 44h − 42h = 120 min acima do limite semanal.
            verifier.verifyThat(ScheduleConstraintProvider::weeklyOvertime)
                    .given(week.toArray())
                    .penalizesBy(120);
        }

        @Test
        void dailyMinutesAboveTheNormalArePenalized() {
            verifier.verifyThat(ScheduleConstraintProvider::dailyOvertime)
                    .given(RULES, day(employee(1), shift(1, "07:00", "17:24", 60))) // 9h24 = 1h acima
                    .penalizesBy(60);

            verifier.verifyThat(ScheduleConstraintProvider::dailyOvertime)
                    .given(RULES, day(employee(1), shift(1, "07:00", "16:24", 60)))
                    .hasNoImpact();
        }
    }

    @Nested
    class UnusedContractHours {

        @Test
        void personWithoutAnyShiftWastesTheWholeContract() {
            var ana = new Employee(1, 1200, Set.of(), List.of(), List.of()); // 20h
            verifier.verifyThat(ScheduleConstraintProvider::unusedContractHours)
                    .given(RULES, ana, off(ana, 1))
                    .penalizesBy(1200);
        }

        @Test
        void partiallyUsedContract() {
            var ana = new Employee(1, 1200, Set.of(), List.of(), List.of());
            verifier.verifyThat(ScheduleConstraintProvider::unusedContractHours)
                    .given(RULES, ana, day(ana, shift(1, "08:00", "17:00", 60))) // 8h
                    .penalizesBy(720);
        }
    }

    @Nested
    class PreferredHours {

        @Test
        void minutesOutsideThePreferredWindowArePenalized() {
            var mornings = new Employee(1, 2520, Set.of(), List.of(), List.of(new TimeWindow(1, minutes("07:00"), minutes("13:00"))));
            verifier.verifyThat(ScheduleConstraintProvider::outsidePreferredHours)
                    .given(day(mornings, shift(1, "07:00", "16:00", 60)))
                    .penalizesBy(180);
        }

        @Test
        void daysWithoutPreferenceAcceptAnyTime() {
            var mornings = new Employee(1, 2520, Set.of(), List.of(), List.of(new TimeWindow(1, minutes("07:00"), minutes("13:00"))));
            verifier.verifyThat(ScheduleConstraintProvider::outsidePreferredHours)
                    .given(day(mornings, shift(2, "13:00", "22:00", 60)))
                    .hasNoImpact();
        }
    }

    private static Object[] concat(Object first, List<Object> rest) {
        var all = new java.util.ArrayList<Object>();
        all.add(first);
        all.addAll(rest);
        return all.toArray();
    }
}

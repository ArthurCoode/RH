package dev.arthur.rhnamao.solver.constraints;

import static ai.timefold.solver.core.api.score.stream.ConstraintCollectors.count;
import static ai.timefold.solver.core.api.score.stream.ConstraintCollectors.countBi;
import static ai.timefold.solver.core.api.score.stream.ConstraintCollectors.sum;

import ai.timefold.solver.core.api.score.HardMediumSoftScore;
import ai.timefold.solver.core.api.score.stream.Constraint;
import ai.timefold.solver.core.api.score.stream.ConstraintFactory;
import ai.timefold.solver.core.api.score.stream.ConstraintProvider;
import ai.timefold.solver.core.api.score.stream.Joiners;
import dev.arthur.rhnamao.solver.domain.CoverageSlot;
import dev.arthur.rhnamao.solver.domain.Employee;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.Rules;

/**
 * Todas as restrições da escala, uma por método, cada uma testada isoladamente
 * (ScheduleConstraintProviderTest).
 *
 * Os nomes são códigos estáveis (o Timefold só aceita ASCII); o Laravel traduz para a tela.
 * Os pesos soft abaixo são escolhas do produto (o que é "mais caro"), não números da lei.
 */
public class ScheduleConstraintProvider implements ConstraintProvider {

    public static final String UNAVAILABLE = "unavailable";
    public static final String DAILY_MAXIMUM = "daily-maximum";
    public static final String WEEKLY_REST_DAYS = "weekly-rest-days";
    public static final String REST_BETWEEN_SHIFTS = "rest-between-shifts";
    public static final String REST_AFTER_PREVIOUS_WEEK = "rest-after-previous-week";
    public static final String MINIMUM_COVERAGE = "minimum-coverage";
    public static final String WEEKLY_OVERTIME = "weekly-overtime";
    public static final String DAILY_OVERTIME = "daily-overtime";
    public static final String UNUSED_CONTRACT_HOURS = "unused-contract-hours";
    public static final String OUTSIDE_PREFERRED_HOURS = "outside-preferred-hours";

    /** Um minuto de hora extra "custa" o mesmo que 10 minutos de contrato parados. */
    static final int OVERTIME_WEIGHT = 10;

    static final int PREFERENCE_WEIGHT = 2;

    static final int UNUSED_CONTRACT_WEIGHT = 1;

    @Override
    public Constraint[] defineConstraints(ConstraintFactory factory) {
        return new Constraint[] {
            unavailable(factory),
            dailyMaximum(factory),
            weeklyRestDays(factory),
            restBetweenShifts(factory),
            restAfterPreviousWeek(factory),
            minimumCoverage(factory),
            weeklyOvertime(factory),
            dailyOvertime(factory),
            unusedContractHours(factory),
            outsidePreferredHours(factory),
        };
    }

    // ---------------------------------------------------------------- hard

    /** Turno em horário marcado como "não pode". Penaliza pelos minutos em conflito. */
    Constraint unavailable(ConstraintFactory factory) {
        return working(factory)
                .filter(day -> day.unavailableMinutes() > 0)
                .penalize(HardMediumSoftScore.ofHard(1), EmployeeDay::unavailableMinutes)
                .asConstraint(UNAVAILABLE);
    }

    /** Jornada do dia acima do normal + hora extra permitida. */
    Constraint dailyMaximum(ConstraintFactory factory) {
        return working(factory)
                .join(Rules.class)
                .filter((day, rules) -> day.workMinutes() > rules.dailyMaxMinutes())
                .penalize(HardMediumSoftScore.ofHard(1), (day, rules) -> day.workMinutes() - rules.dailyMaxMinutes())
                .asConstraint(DAILY_MAXIMUM);
    }

    /** Na 5x2: no máximo 5 dias trabalhados (2 de repouso). Penaliza por dia a mais. */
    Constraint weeklyRestDays(ConstraintFactory factory) {
        return working(factory)
                .groupBy(EmployeeDay::getEmployee, count())
                .join(Rules.class)
                .filter((employee, days, rules) -> days > rules.workDaysPerWeek())
                .penalize(HardMediumSoftScore.ofHard(1), (employee, days, rules) -> days - rules.workDaysPerWeek())
                .asConstraint(WEEKLY_REST_DAYS);
    }

    /** Entre o fim de um dia e o início do dia seguinte, descanso mínimo (CLT art. 66: 11h). */
    Constraint restBetweenShifts(ConstraintFactory factory) {
        return working(factory)
                .join(EmployeeDay.class,
                        Joiners.equal(EmployeeDay::employeeId),
                        Joiners.equal(day -> day.getWeekday() + 1, EmployeeDay::getWeekday))
                .filter((today, tomorrow) -> tomorrow.isWorking())
                .join(Rules.class)
                .filter((today, tomorrow, rules) -> restMinutes(today, tomorrow) < rules.interShiftRestMinutes())
                .penalize(HardMediumSoftScore.ofHard(1),
                        (today, tomorrow, rules) -> rules.interShiftRestMinutes() - restMinutes(today, tomorrow))
                .asConstraint(REST_BETWEEN_SHIFTS);
    }

    /**
     * Segunda-feira: descanso desde a saída no domingo da semana anterior. Fica separada da
     * regra acima porque o domingo anterior não é um dia desta escala, só um fato.
     */
    Constraint restAfterPreviousWeek(ConstraintFactory factory) {
        return working(factory)
                .filter(day -> day.getWeekday() == 1 && day.getEmployee().previousSundayEnd() != null)
                .join(Rules.class)
                .filter((day, rules) -> restAfterPreviousWeekMinutes(day) < rules.interShiftRestMinutes())
                .penalize(HardMediumSoftScore.ofHard(1),
                        (day, rules) -> rules.interShiftRestMinutes() - restAfterPreviousWeekMinutes(day))
                .asConstraint(REST_AFTER_PREVIOUS_WEEK);
    }

    // -------------------------------------------------------------- medium

    /**
     * Cada pedaço de faixa precisa de N pessoas presentes (com a competência, quando houver).
     * Penaliza em pessoa-minutos que faltaram: 1 pessoa a menos por 15 min = 15.
     * O complement() garante que pedaços sem ninguém também contam (com 0 pessoas).
     */
    Constraint minimumCoverage(ConstraintFactory factory) {
        return factory.forEach(CoverageSlot.class)
                .join(EmployeeDay.class,
                        Joiners.equal(CoverageSlot::weekday, EmployeeDay::getWeekday),
                        Joiners.filtering((slot, day) -> day.covers(slot)))
                .groupBy((slot, day) -> slot, countBi())
                .complement(CoverageSlot.class, slot -> 0L)
                .filter((slot, present) -> present < slot.required())
                .penalize(HardMediumSoftScore.ofMedium(1),
                        (slot, present) -> (slot.required() - present) * slot.minutes())
                .asConstraint(MINIMUM_COVERAGE);
    }

    // ---------------------------------------------------------------- soft

    /** Minutos na semana acima do contrato (ou do limite legal, o que for menor). */
    Constraint weeklyOvertime(ConstraintFactory factory) {
        return working(factory)
                .groupBy(EmployeeDay::getEmployee, sum(EmployeeDay::workMinutes))
                .join(Rules.class)
                .filter((employee, minutes, rules) -> minutes > employee.baseWeeklyMinutes(rules))
                .penalize(HardMediumSoftScore.ofSoft(OVERTIME_WEIGHT),
                        (employee, minutes, rules) -> minutes - employee.baseWeeklyMinutes(rules))
                .asConstraint(WEEKLY_OVERTIME);
    }

    /** Minutos no dia acima da jornada normal. */
    Constraint dailyOvertime(ConstraintFactory factory) {
        return working(factory)
                .join(Rules.class)
                .filter((day, rules) -> day.workMinutes() > rules.dailyNormalMaxMinutes())
                .penalize(HardMediumSoftScore.ofSoft(OVERTIME_WEIGHT),
                        (day, rules) -> day.workMinutes() - rules.dailyNormalMaxMinutes())
                .asConstraint(DAILY_OVERTIME);
    }

    /**
     * O salário é pago de qualquer forma: horas do contrato sem turno são desperdício.
     * O complement() inclui quem ficou a semana inteira sem turno.
     */
    Constraint unusedContractHours(ConstraintFactory factory) {
        return working(factory)
                .groupBy(EmployeeDay::getEmployee, sum(EmployeeDay::workMinutes))
                .complement(Employee.class, employee -> 0L)
                .join(Rules.class)
                .filter((employee, minutes, rules) -> minutes < employee.baseWeeklyMinutes(rules))
                .penalize(HardMediumSoftScore.ofSoft(UNUSED_CONTRACT_WEIGHT),
                        (employee, minutes, rules) -> employee.baseWeeklyMinutes(rules) - minutes)
                .asConstraint(UNUSED_CONTRACT_HOURS);
    }

    /** Minutos de turno fora do horário que a pessoa prefere naquele dia. */
    Constraint outsidePreferredHours(ConstraintFactory factory) {
        return working(factory)
                .filter(day -> day.minutesOutsidePreferred() > 0)
                .penalize(HardMediumSoftScore.ofSoft(PREFERENCE_WEIGHT), EmployeeDay::minutesOutsidePreferred)
                .asConstraint(OUTSIDE_PREFERRED_HOURS);
    }

    // ------------------------------------------------------------- helpers

    private static ai.timefold.solver.core.api.score.stream.uni.UniConstraintStream<EmployeeDay> working(
            ConstraintFactory factory) {
        return factory.forEach(EmployeeDay.class).filter(EmployeeDay::isWorking);
    }

    static int restMinutes(EmployeeDay today, EmployeeDay tomorrow) {
        return (24 * 60 - today.getShift().end()) + tomorrow.getShift().start();
    }

    public static int restAfterPreviousWeekMinutes(EmployeeDay monday) {
        return (24 * 60 - monday.getEmployee().previousSundayEnd()) + monday.getShift().start();
    }
}

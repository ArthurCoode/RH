package dev.arthur.rhnamao.solver.domain;

import ai.timefold.solver.core.api.domain.solution.PlanningEntityCollectionProperty;
import ai.timefold.solver.core.api.domain.solution.PlanningScore;
import ai.timefold.solver.core.api.domain.solution.PlanningSolution;
import ai.timefold.solver.core.api.domain.solution.ProblemFactCollectionProperty;
import ai.timefold.solver.core.api.domain.solution.ProblemFactProperty;
import ai.timefold.solver.core.api.score.HardMediumSoftScore;
import java.util.List;

/**
 * A escala de uma semana de uma unidade.
 *
 * Pontuação em três níveis:
 * - hard: regras de lei e indisponibilidade (qualquer valor diferente de zero = escala inválida);
 * - medium: cobertura mínima, em pessoa-minutos que faltaram;
 * - soft: custo e preferências (hora extra, horas do contrato sem uso, horário preferido).
 */
@PlanningSolution
public class WeekSchedule {

    @ProblemFactProperty
    private Rules rules;

    @ProblemFactCollectionProperty
    private List<Employee> employees;

    @ProblemFactCollectionProperty
    private List<CoverageSlot> slots;

    @PlanningEntityCollectionProperty
    private List<EmployeeDay> days;

    @PlanningScore
    private HardMediumSoftScore score;

    public WeekSchedule() {
    }

    public WeekSchedule(Rules rules, List<Employee> employees, List<CoverageSlot> slots, List<EmployeeDay> days) {
        this.rules = rules;
        this.employees = employees;
        this.slots = slots;
        this.days = days;
    }

    public Rules getRules() {
        return rules;
    }

    public List<Employee> getEmployees() {
        return employees;
    }

    public List<CoverageSlot> getSlots() {
        return slots;
    }

    public List<EmployeeDay> getDays() {
        return days;
    }

    public HardMediumSoftScore getScore() {
        return score;
    }

    public void setScore(HardMediumSoftScore score) {
        this.score = score;
    }
}

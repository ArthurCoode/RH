package dev.arthur.rhnamao.solver.domain;

import ai.timefold.solver.core.api.domain.common.PlanningId;
import ai.timefold.solver.core.api.domain.entity.PlanningEntity;
import ai.timefold.solver.core.api.domain.entity.PlanningPin;
import ai.timefold.solver.core.api.domain.valuerange.ValueRangeProvider;
import ai.timefold.solver.core.api.domain.variable.PlanningVariable;
import java.util.List;

/**
 * O que o solver decide: em cada dia, cada pessoa trabalha em UM turno possível ou folga
 * (shift nulo). Como só existe um turno por pessoa por dia, "dois turnos sobrepostos"
 * é impossível por construção.
 */
@PlanningEntity
public class EmployeeDay {

    @PlanningId
    private String id;

    private Employee employee;

    private int weekday;

    /** Turnos possíveis para esta pessoa neste dia (já sem os que batem em indisponibilidade). */
    @ValueRangeProvider(id = "shiftOptions")
    private List<ShiftOption> options;

    @PlanningVariable(valueRangeProviderRefs = "shiftOptions", allowsUnassigned = true)
    private ShiftOption shift;

    /** Ajuste manual travado pelo gestor: o solver não muda este dia. */
    @PlanningPin
    private boolean pinned;

    public EmployeeDay() {
    }

    public EmployeeDay(Employee employee, int weekday, List<ShiftOption> options) {
        this(employee, weekday, options, null);
    }

    public EmployeeDay(Employee employee, int weekday, List<ShiftOption> options, ShiftOption shift) {
        this.id = employee.id() + "-" + weekday;
        this.employee = employee;
        this.weekday = weekday;
        this.options = List.copyOf(options);
        this.shift = shift;
    }

    /** Dia travado: a única opção é o turno que o gestor escolheu. */
    public static EmployeeDay pinned(Employee employee, int weekday, ShiftOption shift) {
        var day = new EmployeeDay(employee, weekday, List.of(shift), shift);
        day.pinned = true;
        return day;
    }

    public boolean isPinned() {
        return pinned;
    }

    public boolean isWorking() {
        return shift != null;
    }

    public int workMinutes() {
        return shift == null ? 0 : shift.workMinutes();
    }

    public boolean covers(CoverageSlot slot) {
        return shift != null
                && shift.covers(slot.start(), slot.end())
                && employee.hasSkill(slot.skillId());
    }

    /** Minutos do turno em horário marcado como "não pode". */
    public int unavailableMinutes() {
        return shift == null ? 0 : employee.unavailableMinutes(weekday, shift);
    }

    public int minutesOutsidePreferred() {
        return shift == null ? 0 : employee.minutesOutsidePreferred(weekday, shift);
    }

    public long employeeId() {
        return employee.id();
    }

    public String getId() {
        return id;
    }

    public Employee getEmployee() {
        return employee;
    }

    public int getWeekday() {
        return weekday;
    }

    public List<ShiftOption> getOptions() {
        return options;
    }

    public ShiftOption getShift() {
        return shift;
    }

    public void setShift(ShiftOption shift) {
        this.shift = shift;
    }

    @Override
    public String toString() {
        return id + " " + shift;
    }
}

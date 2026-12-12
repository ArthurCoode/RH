package dev.arthur.rhnamao.solver.problem;

import dev.arthur.rhnamao.solver.domain.CoverageSlot;
import dev.arthur.rhnamao.solver.domain.Employee;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.ShiftOption;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.util.ArrayList;
import java.util.HashSet;
import java.util.LinkedHashMap;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.Set;
import java.util.TreeMap;

/**
 * Transforma o pedido no problema do Timefold:
 *
 * 1. Cada faixa de cobertura vira pedaços de 15 min (CoverageSlot).
 * 2. Para cada dia com cobertura, gera os turnos possíveis dentro do horário de
 *    funcionamento: cada duração de trabalho + a pausa obrigatória, começando em
 *    passos regulares a partir da abertura e terminando em passos a partir do fechamento.
 * 3. Para cada pessoa e dia, guarda só os turnos que não batem em indisponibilidade.
 * 4. Dias travados pelo gestor entram prontos (EmployeeDay.pinned), mesmo fora do horário
 *    ou em conflito: quem decidiu foi o gestor, e o validador avisa.
 */
public final class ProblemFactory {

    public static final int SLOT_MINUTES = 15;

    private ProblemFactory() {
    }

    public static WeekSchedule create(SolveRequest request) {
        Rules rules = request.rules();
        List<Employee> employees = request.employees().stream()
                .map(input -> new Employee(
                        input.id(),
                        input.contractWeeklyMinutes(),
                        input.skillIds() == null ? Set.of() : new HashSet<>(input.skillIds()),
                        input.unavailable(),
                        input.preferred(),
                        input.previousSundayEnd()))
                .toList();

        Map<String, SolveRequest.PinnedShift> pinnedByDay = new LinkedHashMap<>();
        for (var pin : request.pinned()) {
            pinnedByDay.put(pin.employeeId() + "-" + pin.weekday(), pin);
        }

        List<CoverageSlot> slots = slots(request.demands());
        Map<Integer, List<ShiftOption>> optionsByDay = shiftOptions(request.demands(), rules, request.shiftSettings());

        List<EmployeeDay> days = new ArrayList<>();
        for (var employee : employees) {
            for (int weekday = 1; weekday <= 7; weekday++) {
                var pin = pinnedByDay.get(employee.id() + "-" + weekday);
                if (pin != null) {
                    days.add(EmployeeDay.pinned(employee, weekday, new ShiftOption(pin.start(), pin.end(), pin.breakMinutes())));
                }
            }
            optionsByDay.forEach((weekday, options) -> {
                if (pinnedByDay.containsKey(employee.id() + "-" + weekday)) {
                    return;
                }
                List<ShiftOption> allowed = options.stream()
                        .filter(option -> employee.unavailableMinutes(weekday, option) == 0)
                        .toList();
                if (!allowed.isEmpty()) {
                    days.add(new EmployeeDay(employee, weekday, allowed));
                }
            });
        }

        return new WeekSchedule(rules, employees, slots, days);
    }

    public static List<CoverageSlot> slots(List<SolveRequest.DemandInput> demands) {
        Map<String, CoverageSlot> byId = new LinkedHashMap<>();

        for (var demand : demands) {
            for (int from = demand.start(); from < demand.end(); from += SLOT_MINUTES) {
                int to = Math.min(from + SLOT_MINUTES, demand.end());
                String id = demand.weekday() + "-" + from + "-" + to + "-" + Objects.toString(demand.skillId(), "all");
                var slot = new CoverageSlot(id, demand.weekday(), from, to, demand.skillId(), demand.minPeople());
                // Faixas repetidas para o mesmo pedaço: vale a maior exigência.
                byId.merge(id, slot, (current, added) -> current.required() >= added.required() ? current : added);
            }
        }

        return List.copyOf(byId.values());
    }

    static Map<Integer, List<ShiftOption>> shiftOptions(
            List<SolveRequest.DemandInput> demands, Rules rules, SolveRequest.ShiftSettings settings) {
        Map<Integer, int[]> windows = new TreeMap<>();
        for (var demand : demands) {
            windows.merge(demand.weekday(), new int[] {demand.start(), demand.end()},
                    (a, b) -> new int[] {Math.min(a[0], b[0]), Math.max(a[1], b[1])});
        }

        Map<Integer, List<ShiftOption>> result = new TreeMap<>();
        windows.forEach((weekday, window) -> result.put(weekday, optionsForDay(window[0], window[1], rules, settings)));

        return result;
    }

    static List<ShiftOption> optionsForDay(int open, int close, Rules rules, SolveRequest.ShiftSettings settings) {
        Set<ShiftOption> options = new LinkedHashSet<>();
        int step = settings.stepMinutes();

        for (int work : new LinkedHashSet<>(settings.workLengthsMinutes())) {
            if (work > rules.dailyMaxMinutes()) {
                continue;
            }
            int pause = rules.breakFor(work);
            int span = work + pause;
            if (span > close - open) {
                continue;
            }
            // A partir da abertura...
            for (int start = open; start + span <= close; start += step) {
                options.add(new ShiftOption(start, start + span, pause));
            }
            // ...e a partir do fechamento, para sempre existir quem feche a loja.
            for (int end = close; end - span >= open; end -= step) {
                options.add(new ShiftOption(end - span, end, pause));
            }
        }

        // O dia inteiro num turno só, quando cabe (ex.: domingo das 8h às 14h).
        int whole = close - open;
        int wholePause = rules.breakFor(whole - rules.breakFor(whole));
        int wholeWork = whole - wholePause;
        if (wholeWork > 0 && wholeWork <= rules.dailyMaxMinutes()) {
            options.add(new ShiftOption(open, close, wholePause));
        }

        return List.copyOf(options);
    }
}

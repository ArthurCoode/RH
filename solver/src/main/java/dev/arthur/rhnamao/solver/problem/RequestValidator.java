package dev.arthur.rhnamao.solver.problem;

import dev.arthur.rhnamao.solver.domain.TimeWindow;
import java.net.URI;
import java.util.ArrayList;
import java.util.List;

/**
 * Valida o pedido antes de gastar CPU. Limites de tamanho protegem o serviço de um
 * problema gigante por engano.
 */
public final class RequestValidator {

    public static final int MAX_EMPLOYEES = 200;
    public static final int MAX_DEMANDS = 500;
    public static final int MAX_WINDOWS_PER_EMPLOYEE = 60;
    public static final int MAX_SPENT_SECONDS = 120;
    private static final int MINUTES_PER_DAY = 24 * 60;

    private RequestValidator() {
    }

    public static void validate(SolveRequest request) {
        List<String> errors = new ArrayList<>();

        if (request.runId() == null || !request.runId().matches("[A-Za-z0-9-]{1,64}")) {
            errors.add("runId inválido");
        }

        validateCallback(request.callbackUrl(), errors);

        if (request.limits() == null
                || request.limits().spentSeconds() < 1
                || request.limits().spentSeconds() > MAX_SPENT_SECONDS
                || request.limits().unimprovedSeconds() < 1) {
            errors.add("limits: spentSeconds entre 1 e " + MAX_SPENT_SECONDS + " e unimprovedSeconds >= 1");
        }

        var rules = request.rules();
        if (rules == null
                || rules.weeklyMaxMinutes() <= 0
                || rules.dailyNormalMaxMinutes() <= 0
                || rules.dailyOvertimeMaxMinutes() < 0
                || rules.workDaysPerWeek() < 1 || rules.workDaysPerWeek() > 7
                || rules.interShiftRestMinutes() < 0) {
            errors.add("rules incompletas");
        }

        var settings = request.shiftSettings();
        if (settings == null
                || settings.stepMinutes() < 5 || settings.stepMinutes() > 240
                || settings.workLengthsMinutes() == null || settings.workLengthsMinutes().isEmpty()
                || settings.workLengthsMinutes().stream().anyMatch(length -> length == null || length < 30 || length > MINUTES_PER_DAY)) {
            errors.add("shiftSettings inválido");
        }

        if (request.employees() == null || request.employees().isEmpty() || request.employees().size() > MAX_EMPLOYEES) {
            errors.add("employees: de 1 a " + MAX_EMPLOYEES);
        } else {
            for (var employee : request.employees()) {
                if (employee.contractWeeklyMinutes() <= 0) {
                    errors.add("employee " + employee.id() + ": contractWeeklyMinutes precisa ser positivo");
                }
                int windows = size(employee.unavailable()) + size(employee.preferred());
                if (windows > MAX_WINDOWS_PER_EMPLOYEE) {
                    errors.add("employee " + employee.id() + ": janelas demais");
                }
                validateWindows(employee.unavailable(), errors);
                validateWindows(employee.preferred(), errors);
            }
        }

        if (request.demands() == null || request.demands().isEmpty() || request.demands().size() > MAX_DEMANDS) {
            errors.add("demands: de 1 a " + MAX_DEMANDS);
        } else {
            for (var demand : request.demands()) {
                if (!validWindow(demand.weekday(), demand.start(), demand.end()) || demand.minPeople() < 1) {
                    errors.add("demand inválida: " + demand);
                }
            }
        }

        if (!errors.isEmpty()) {
            throw new InvalidProblem(errors);
        }
    }

    private static void validateCallback(String url, List<String> errors) {
        try {
            var uri = URI.create(url == null ? "" : url);
            if (!"http".equals(uri.getScheme()) && !"https".equals(uri.getScheme()) || uri.getHost() == null) {
                errors.add("callbackUrl precisa ser http(s)");
            }
        } catch (IllegalArgumentException exception) {
            errors.add("callbackUrl inválida");
        }
    }

    private static void validateWindows(List<TimeWindow> windows, List<String> errors) {
        if (windows == null) {
            return;
        }
        for (var window : windows) {
            if (!validWindow(window.weekday(), window.start(), window.end())) {
                errors.add("janela inválida: " + window);
            }
        }
    }

    private static boolean validWindow(int weekday, int start, int end) {
        return weekday >= 1 && weekday <= 7 && start >= 0 && end <= MINUTES_PER_DAY && start < end;
    }

    private static int size(List<?> list) {
        return list == null ? 0 : list.size();
    }
}

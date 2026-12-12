package dev.arthur.rhnamao.solver.problem;

import static org.assertj.core.api.Assertions.assertThat;

import ai.timefold.solver.core.api.solver.SolverFactory;
import ai.timefold.solver.core.config.solver.SolverConfig;
import ai.timefold.solver.core.config.solver.termination.TerminationConfig;
import dev.arthur.rhnamao.solver.constraints.ScheduleConstraintProvider;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import java.time.Duration;
import org.junit.jupiter.api.Tag;
import org.junit.jupiter.api.Test;

/**
 * Critério de pronto da Fase 3: a escala de uma semana para 15 pessoas sai sem
 * nenhuma violação hard em menos de 30 segundos. A busca para em 25 s (o mesmo limite do
 * Laravel, jornada.scheduling.spent_seconds): a folga cobre máquina ocupada e o envio.
 */
@Tag("slow")
class SolutionQualityTest {

    @Test
    void store15WeekIsFeasibleFullyCoveredAndFast() {
        var request = Scenarios.store15("quality", "http://127.0.0.1/unused", 25, 5);
        WeekSchedule problem = ProblemFactory.create(request);

        var config = new SolverConfig()
                .withSolutionClass(WeekSchedule.class)
                .withEntityClasses(EmployeeDay.class)
                .withConstraintProviderClass(ScheduleConstraintProvider.class)
                .withRandomSeed(42L)
                .withTerminationConfig(new TerminationConfig()
                        .withSpentLimit(Duration.ofSeconds(request.limits().spentSeconds()))
                        .withUnimprovedSpentLimit(Duration.ofSeconds(request.limits().unimprovedSeconds())));

        long started = System.nanoTime();
        WeekSchedule solution = SolverFactory.<WeekSchedule>create(config).buildSolver().solve(problem);
        Duration elapsed = Duration.ofNanos(System.nanoTime() - started);

        var result = ResultMapper.toResult("quality", "done", solution, java.util.List.of(), elapsed.toMillis());
        result.gaps().forEach(gap -> System.out.println("  buraco: " + gap));
        System.out.printf("Loja 15 pessoas: %s em %d ms, %d turnos, %d buracos%n",
                solution.getScore(), elapsed.toMillis(), result.assignments().size(), result.gaps().size());

        assertThat(elapsed).isLessThan(Duration.ofSeconds(30));
        assertThat(solution.getScore().hardScore()).as("violações hard").isZero();
        assertThat(solution.getScore().mediumScore()).as("pessoa-minutos sem cobertura").isZero();
        assertThat(result.gaps()).isEmpty();

        // Ninguém trabalha mais de 5 dias.
        var daysPerPerson = result.assignments().stream()
                .collect(java.util.stream.Collectors.groupingBy(SolveResult.Assignment::employeeId, java.util.stream.Collectors.counting()));
        assertThat(daysPerPerson.values()).allSatisfy(days -> assertThat(days).isLessThanOrEqualTo(5));
    }

    @Test
    void understaffedStoreShowsWhereCoverageIsMissing() {
        var full = Scenarios.store15("short", "http://127.0.0.1/unused", 5, 2);
        // Só 4 pessoas para a mesma demanda: impossível cobrir tudo.
        var request = new SolveRequest(full.runId(), full.callbackUrl(), full.limits(), full.rules(), full.shiftSettings(),
                full.employees().subList(0, 4), full.demands());

        var config = new SolverConfig()
                .withSolutionClass(WeekSchedule.class)
                .withEntityClasses(EmployeeDay.class)
                .withConstraintProviderClass(ScheduleConstraintProvider.class)
                .withRandomSeed(42L)
                .withTerminationConfig(new TerminationConfig().withSpentLimit(Duration.ofSeconds(5)).withUnimprovedSpentLimit(Duration.ofSeconds(2)));

        WeekSchedule solution = SolverFactory.<WeekSchedule>create(config).buildSolver().solve(ProblemFactory.create(request));
        var result = ResultMapper.toResult("short", "done", solution, java.util.List.of(), 0);

        // Falta gente, mas a lei continua respeitada: o déficit aparece como buraco, não como violação.
        assertThat(solution.getScore().hardScore()).isZero();
        assertThat(solution.getScore().mediumScore()).isNegative();
        assertThat(result.gaps()).isNotEmpty().allSatisfy(gap -> assertThat(gap.missing()).isPositive());
    }
}

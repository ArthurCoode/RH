package dev.arthur.rhnamao.solver.api;

import ai.timefold.solver.core.api.solver.SolverConfigOverride;
import ai.timefold.solver.core.api.solver.SolverFactory;
import ai.timefold.solver.core.api.solver.SolverManager;
import ai.timefold.solver.core.config.solver.SolverConfig;
import ai.timefold.solver.core.config.solver.SolverManagerConfig;
import ai.timefold.solver.core.config.solver.termination.TerminationConfig;
import dev.arthur.rhnamao.solver.callback.CallbackSender;
import dev.arthur.rhnamao.solver.constraints.ScheduleConstraintProvider;
import dev.arthur.rhnamao.solver.domain.EmployeeDay;
import dev.arthur.rhnamao.solver.domain.WeekSchedule;
import dev.arthur.rhnamao.solver.problem.HardRuleChecker;
import dev.arthur.rhnamao.solver.problem.ProblemFactory;
import dev.arthur.rhnamao.solver.problem.RequestValidator;
import dev.arthur.rhnamao.solver.problem.ResultMapper;
import dev.arthur.rhnamao.solver.problem.SolveRequest;
import dev.arthur.rhnamao.solver.problem.SolveResult;
import java.time.Duration;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Coordena os runs: valida, monta o problema, resolve em segundo plano e manda o
 * progresso (no máximo um a cada PROGRESS_INTERVAL) e o resultado final por callback.
 */
public class SolveService implements AutoCloseable {

    private static final Logger LOG = LoggerFactory.getLogger(SolveService.class);
    static final Duration PROGRESS_INTERVAL = Duration.ofMillis(500);

    private final SolverManager<WeekSchedule> solverManager;
    private final CallbackSender sender;
    private final Map<String, Run> runs = new ConcurrentHashMap<>();

    public SolveService(CallbackSender sender, int parallelSolverCount) {
        var config = new SolverConfig()
                .withSolutionClass(WeekSchedule.class)
                .withEntityClasses(EmployeeDay.class)
                .withConstraintProviderClass(ScheduleConstraintProvider.class)
                .withTerminationSpentLimit(Duration.ofSeconds(30));
        var factory = SolverFactory.<WeekSchedule>create(config);
        this.solverManager = SolverManager.create(factory,
                new SolverManagerConfig().withParallelSolverCount(Integer.toString(parallelSolverCount)));
        this.sender = sender;
    }

    /**
     * @throws dev.arthur.rhnamao.solver.problem.InvalidProblem pedido inválido
     * @throws IllegalStateException run com o mesmo id em andamento
     */
    public void start(SolveRequest request) {
        RequestValidator.validate(request);
        WeekSchedule problem = ProblemFactory.create(request);

        var run = new Run(request.runId(), request.callbackUrl(), System.currentTimeMillis());
        if (runs.putIfAbsent(run.id, run) != null) {
            throw new IllegalStateException("Run " + run.id + " já está em andamento");
        }

        var termination = new TerminationConfig()
                .withSpentLimit(Duration.ofSeconds(request.limits().spentSeconds()))
                .withUnimprovedSpentLimit(Duration.ofSeconds(request.limits().unimprovedSeconds()));

        LOG.info("Run {}: {} pessoas, {} dias-pessoa, {} pedaços de cobertura",
                run.id, problem.getEmployees().size(), problem.getDays().size(), problem.getSlots().size());

        solverManager.solveBuilder()
                .withProblemId(run.id)
                .withProblem(problem)
                .withConfigOverride(new SolverConfigOverride().withTerminationConfig(termination))
                .withBestSolutionEventConsumer(event -> progress(run, event.solution()))
                .withFinalBestSolutionEventConsumer(event -> finish(run, event.solution()))
                .withExceptionHandler((id, error) -> fail(run, error))
                .run();
    }

    /** Pede para parar antes do tempo; o resultado final ainda é enviado. */
    public boolean stop(String runId) {
        if (!runs.containsKey(runId)) {
            return false;
        }
        solverManager.terminateEarly(runId);
        return true;
    }

    public int activeRuns() {
        return runs.size();
    }

    private void progress(Run run, WeekSchedule solution) {
        long now = System.currentTimeMillis();
        if (now - run.lastProgressAt < PROGRESS_INTERVAL.toMillis()) {
            return;
        }
        run.lastProgressAt = now;
        sender.send(run.callbackUrl, ResultMapper.toResult(run.id, "progress", solution, List.of(), now - run.startedAt));
    }

    private void finish(Run run, WeekSchedule solution) {
        try {
            List<SolveResult.Violation> violations = HardRuleChecker.check(solution);
            long elapsed = System.currentTimeMillis() - run.startedAt;
            LOG.info("Run {} terminou em {} ms com pontuação {}", run.id, elapsed, solution.getScore());
            sender.send(run.callbackUrl, ResultMapper.toResult(run.id, "done", solution, violations, elapsed));
        } catch (RuntimeException exception) {
            fail(run, exception);
            return;
        }
        runs.remove(run.id);
    }

    private void fail(Run run, Throwable error) {
        LOG.error("Run {} falhou", run.id, error);
        runs.remove(run.id);
        sender.send(run.callbackUrl, SolveResult.failed(run.id, "Falha interna ao montar a escala.",
                System.currentTimeMillis() - run.startedAt));
    }

    @Override
    public void close() {
        solverManager.close();
    }

    private static final class Run {
        final String id;
        final String callbackUrl;
        final long startedAt;
        volatile long lastProgressAt;

        Run(String id, String callbackUrl, long startedAt) {
            this.id = id;
            this.callbackUrl = callbackUrl;
            this.startedAt = startedAt;
        }
    }
}

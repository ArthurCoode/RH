package dev.arthur.rhnamao.solver.problem;

import static org.assertj.core.api.Assertions.assertThat;

import dev.arthur.rhnamao.solver.SolverApplication;
import dev.arthur.rhnamao.solver.domain.BreakRule;
import dev.arthur.rhnamao.solver.domain.Rules;
import dev.arthur.rhnamao.solver.domain.ShiftOption;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.List;
import org.junit.jupiter.api.Test;

class ProblemFactoryTest {

    static final Rules RULES = new Rules(2520, 504, 120, 5, 660,
            List.of(new BreakRule(360, 60), new BreakRule(240, 15)));

    /** O mesmo arquivo é lido pelo teste do Laravel (SolverProblemTest): é o contrato entre os dois. */
    static SolveRequest exampleRequest() throws Exception {
        Path fixture = Path.of("..", "fixtures", "solver", "solve-request.example.json");
        return SolverApplication.objectMapper().readValue(Files.readAllBytes(fixture), SolveRequest.class);
    }

    @Test
    void sharedContractFixtureIsAValidProblem() throws Exception {
        var request = exampleRequest();

        RequestValidator.validate(request);
        var schedule = ProblemFactory.create(request);

        assertThat(schedule.getEmployees()).hasSize(3);
        // 3 pessoas × 3 dias com cobertura.
        assertThat(schedule.getDays()).hasSize(9);
        // 12h de faixa = 48 pedaços; duas faixas na segunda (geral + caixa), uma na quarta, 5h no sábado.
        assertThat(schedule.getSlots()).hasSize(48 + 48 + 48 + 20);
    }

    @Test
    void breakRulesAreAppliedToEachLength() {
        assertThat(RULES.breakFor(240)).isZero();
        assertThat(RULES.breakFor(241)).isEqualTo(15);
        assertThat(RULES.breakFor(360)).isEqualTo(15);
        assertThat(RULES.breakFor(361)).isEqualTo(60);
    }

    @Test
    void optionsFitInsideOpeningHoursAndIncludeOpeningAndClosingShifts() {
        var settings = new SolveRequest.ShiftSettings(30, List.of(480));
        List<ShiftOption> options = ProblemFactory.optionsForDay(420, 1140, RULES, settings);

        assertThat(options).allSatisfy(option -> {
            assertThat(option.start()).isGreaterThanOrEqualTo(420);
            assertThat(option.end()).isLessThanOrEqualTo(1140);
            assertThat(option.breakMinutes()).isEqualTo(60);
        });
        assertThat(options).contains(new ShiftOption(420, 960, 60)); // abre 07:00
        assertThat(options).contains(new ShiftOption(600, 1140, 60)); // fecha 19:00
    }

    @Test
    void lengthsAboveTheDailyMaximumAreNeverOffered() {
        var settings = new SolveRequest.ShiftSettings(30, List.of(480, 700));
        assertThat(ProblemFactory.optionsForDay(360, 1320, RULES, settings))
                .allSatisfy(option -> assertThat(option.workMinutes()).isEqualTo(480));
    }

    @Test
    void shortDayGetsAWholeDayShift() {
        var settings = new SolveRequest.ShiftSettings(30, List.of(480));
        assertThat(ProblemFactory.optionsForDay(480, 720, RULES, settings))
                .containsExactly(new ShiftOption(480, 720, 0));
        // 6h de loja: 5h45 de trabalho + 15 min de pausa.
        assertThat(ProblemFactory.optionsForDay(480, 840, RULES, settings))
                .containsExactly(new ShiftOption(480, 840, 15));
    }

    @Test
    void optionsThatHitUnavailabilityAreRemovedPerPerson() throws Exception {
        var schedule = ProblemFactory.create(exampleRequest());
        var mondayOfEmployee2 = schedule.getDays().stream()
                .filter(day -> day.employeeId() == 2 && day.getWeekday() == 1)
                .findFirst()
                .orElseThrow();

        // Não pode das 07:00 às 12:00: todo turno possível começa às 12:00 ou depois.
        assertThat(mondayOfEmployee2.getOptions()).allSatisfy(option -> assertThat(option.start()).isGreaterThanOrEqualTo(720));
    }

    @Test
    void slotsSplitBandsIntoFifteenMinutePieces() {
        var slots = ProblemFactory.slots(List.of(new SolveRequest.DemandInput(2, 600, 640, null, 3)));

        assertThat(slots).extracting("start", "end", "required")
                .containsExactly(
                        org.assertj.core.groups.Tuple.tuple(600, 615, 3),
                        org.assertj.core.groups.Tuple.tuple(615, 630, 3),
                        org.assertj.core.groups.Tuple.tuple(630, 640, 3));
    }
}

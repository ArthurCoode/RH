package dev.arthur.rhnamao.solver.problem;

import static org.assertj.core.api.Assertions.assertThatCode;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

import java.util.List;
import org.junit.jupiter.api.Test;

class RequestValidatorTest {

    @Test
    void exampleIsValid() throws Exception {
        assertThatCode(() -> RequestValidator.validate(ProblemFactoryTest.exampleRequest())).doesNotThrowAnyException();
    }

    @Test
    void rejectsBadCallbackLimitsAndWindows() throws Exception {
        var valid = ProblemFactoryTest.exampleRequest();
        var invalid = new SolveRequest(
                "id com espaço",
                "file:///etc/passwd",
                new SolveRequest.Limits(999, 0),
                valid.rules(),
                valid.shiftSettings(),
                valid.employees(),
                List.of(new SolveRequest.DemandInput(8, 600, 500, null, 0)));

        assertThatThrownBy(() -> RequestValidator.validate(invalid))
                .isInstanceOf(InvalidProblem.class)
                .satisfies(error -> org.assertj.core.api.Assertions.assertThat(((InvalidProblem) error).errors()).hasSize(4));
    }
}

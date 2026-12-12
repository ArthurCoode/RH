package dev.arthur.rhnamao.solver.problem;

import java.util.List;

public class InvalidProblem extends RuntimeException {

    private final List<String> errors;

    public InvalidProblem(List<String> errors) {
        super(String.join("; ", errors));
        this.errors = List.copyOf(errors);
    }

    public List<String> errors() {
        return errors;
    }
}

package dev.arthur.rhnamao.solver.domain;

public record CoverageSlot(String id, int weekday, int start, int end, Long skillId, int required) {

    public int minutes() {
        return end - start;
    }
}

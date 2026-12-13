package dev.arthur.rhnamao.solver.domain;

public record TimeWindow(int weekday, int start, int end) {

    public int overlapMinutes(int otherStart, int otherEnd) {
        return Math.max(0, Math.min(end, otherEnd) - Math.max(start, otherStart));
    }
}

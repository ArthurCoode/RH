package dev.arthur.rhnamao.solver.domain;

/**
 * Janela de tempo dentro de um dia: minutos desde 00:00, fim exclusivo.
 * weekday segue a ISO 8601 (1 = segunda, 7 = domingo), igual ao Laravel.
 */
public record TimeWindow(int weekday, int start, int end) {

    public int overlapMinutes(int otherStart, int otherEnd) {
        return Math.max(0, Math.min(end, otherEnd) - Math.max(start, otherStart));
    }
}

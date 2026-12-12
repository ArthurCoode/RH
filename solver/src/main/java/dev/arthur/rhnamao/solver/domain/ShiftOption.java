package dev.arthur.rhnamao.solver.domain;

/**
 * Um turno possível: das start às end (minutos desde 00:00), com a pausa obrigatória
 * já incluída. Ex.: 07:00–16:00 com 60 min de pausa = 8h de trabalho.
 *
 * Não guarda o dia de propósito: o mesmo turno vale para dias com o mesmo horário.
 * Assim o solver consegue TROCAR o turno de segunda com a folga de sábado num único
 * movimento (swap), o que é essencial para encaixar as folgas da 5x2.
 */
public record ShiftOption(int start, int end, int breakMinutes) {

    public int spanMinutes() {
        return end - start;
    }

    public int workMinutes() {
        return spanMinutes() - breakMinutes;
    }

    /** A pessoa está na loja durante todo o intervalo [from, to)? */
    public boolean covers(int from, int to) {
        return start <= from && end >= to;
    }
}

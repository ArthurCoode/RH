package dev.arthur.rhnamao.solver.domain;

/**
 * Pedaço de até 15 minutos de uma faixa de cobertura: "na terça, das 08:00 às 08:15,
 * preciso de 3 pessoas" (ou "de 1 pessoa com a competência X", quando skillId não é nulo).
 */
public record CoverageSlot(String id, int weekday, int start, int end, Long skillId, int required) {

    public int minutes() {
        return end - start;
    }
}

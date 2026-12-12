package dev.arthur.rhnamao.solver.domain;

/**
 * Intervalo dentro da jornada: trabalho ACIMA de aboveMinutes exige breakMinutes de pausa.
 * Os números vêm do Laravel (rule set), nunca do código.
 */
public record BreakRule(int aboveMinutes, int breakMinutes) {
}

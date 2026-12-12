# ADR 0004 — Tempo em minutos e dinheiro em centavos, sempre inteiros

- **Status:** aceita
- **Data:** 2026-12-11

## Contexto
Cálculos de jornada e de custo com `float` acumulam erro de arredondamento (por exemplo, `0.1 + 0.2 != 0.3`). Em salário e horas extras, isso vira divergência com a folha.

## Decisão
- Durações em **minutos inteiros**, como `weeklyMaxMinutes = 2520`.
- Valores monetários em **centavos inteiros**, como `salaryCents = 250000`.
- Divisões com arredondamento explícito, metade para cima, feitas num único lugar.
- A conversão para horas e reais acontece só na exibição.

## Consequências
- Os resultados são determinísticos e testáveis com igualdade exata.
- Formulários precisam converter "R$ 2.500,00" para centavos, e "8h30" para minutos, nas bordas do sistema.

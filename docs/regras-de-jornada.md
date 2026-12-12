# Regras de jornada

> ⚠️ **Status: PROVISÓRIO. Nenhum valor foi revisado por advogado trabalhista ou contador.**
> Revisão jurídica: _pendente_ · Revisão contábil: _pendente_

Este documento é a fonte de verdade das regras usadas pelo produto. O código lê os valores de `app/config/jornada.php`, que viram versões imutáveis na tabela `rule_sets` com `php artisan regras:publicar-padrao`.

| Regra | Valor atual | Base de referência | Observação |
|---|---|---|---|
| Jornada semanal (vigência) | 42h (2520 min) | EC 141/2026 | Confirmar a data de vigência |
| Jornada semanal (etapa final) | 40h (2400 min) | EC 141/2026 | Confirmar o prazo da transição |
| Dias trabalhados por semana | 5 (2 repousos) | EC 141/2026 | |
| Jornada diária na etapa 42h | 8h24 (504 min) | CLT, art. 59 (compensação) | **Pressupõe acordo de compensação**: 42h ÷ 5 dias. Validar. |
| Jornada diária na etapa 40h | 8h (480 min) | Constituição, art. 7º, XIII | |
| Hora extra por dia | máx. 2h (120 min) | CLT, art. 59 | |
| Adicional de hora extra | mín. 50% | Constituição, art. 7º, XVI | A convenção pode prever um adicional maior |
| Divisor mensal | jornada semanal × 5 | Prática da folha | 42h → 210; 40h → 200 |
| Semanas por mês | 52/12 | Convenção do cálculo | |
| Encargos (padrão do diagnóstico) | 30% | Estimativa (Simples Nacional, comércio) | O usuário pode alterar |
| Descanso entre jornadas | mín. 11h (660 min) | CLT, art. 66 | Usado pelo gerador de escalas (Fase 3) |
| Intervalo intrajornada | acima de 6h: 1h; acima de 4h até 6h: 15 min | CLT, art. 71 | Fica dentro do turno e não conta como trabalho |

## Ainda não modelado

- Descanso entre semanas (domingo → segunda de semanas diferentes): o gerador ainda olha uma semana por vez.
- Adicional noturno e hora reduzida: CLT, art. 73.
- Rodízio de domingos no comércio: Lei 10.101/2000 e convenções.
- Regimes compensatórios por convenção ou acordo coletivo.

## Histórico

| Data | Mudança | Quem revisou |
|---|---|---|
| 2026-12-11 | Versão inicial, provisória | ninguém (pendente) |
| 2026-12-12 | Versão 2: descanso entre jornadas e intervalo intrajornada | ninguém (pendente) |

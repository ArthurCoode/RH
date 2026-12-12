# Casos de regra compartilhados

Cada arquivo é uma semana pronta (regras, pessoas, cobertura e turnos) com o resultado esperado.
Os **dois** validadores leem os mesmos arquivos:

- Laravel: `app/tests/Feature/Scheduling/SharedRuleCasesTest.php` (`ScheduleValidator`);
- Java: `solver/src/test/java/.../constraints/SharedRuleCasesTest.java` (`HardRuleChecker`,
  as restrições do Timefold e o cálculo de buracos).

Se um lado mudar a conta e o outro não, o CI quebra.

## Formato

- `rules`, `employees` e `demands`: iguais ao pedido do serviço (`fixtures/solver/solve-request.example.json`).
- `shifts`: `{employeeId, weekday, start, end, breakMinutes}`, minutos desde 00:00, weekday ISO (1 = segunda).
- `expected.violations`: regras obrigatórias quebradas; `expected.warnings`: avisos que não bloqueiam.
  Cada item é `{constraint, employeeId, weekday, amount}`. `weekday` é `null` nas regras da semana.
  `amount` é o tamanho do problema: minutos (ou dias, em `weekly-rest-days`), o mesmo número que o
  Timefold usa para penalizar.
- `expected.gaps`: onde falta gente, já juntado em faixas: `{weekday, start, end, skillId, missing}`.

Números das regras: o padrão provisório (42 h, 8 h 24 min por dia, 2 h extras, 11 h de descanso).

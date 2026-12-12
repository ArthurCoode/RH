# ADR 0006 — Edição manual, conferência em dois lados e versões publicadas

- **Status:** aceita
- **Data:** 2026-12-12

## Contexto
Na Fase 3 o gerador monta a escala, mas o gestor não consegue mexer nela nem entregá-la. A Fase 4 precisa
de três coisas: ajustar à mão com aviso na hora, gerar de novo sem perder os ajustes e publicar uma versão
que não muda mais. As regras de jornada passam a ser conferidas em dois lugares (Java e PHP).

## Decisões

1. **Conferência em PHP com casos compartilhados.** O `ScheduleValidator` (PHP) faz a mesma conta do
   `HardRuleChecker` e das restrições do Timefold. Os casos de `fixtures/rules/*.json` trazem a semana e o
   resultado esperado (regra, pessoa, dia e tamanho do problema), e os dois lados leem os mesmos arquivos
   (`SharedRuleCasesTest`). Mudar a conta de um lado sem o outro quebra o CI. Testamos o teste: alterar um
   número esperado faz os dois lados falharem.

2. **Uma mudança é "pessoa-dia → turno novo".** Toda edição (salvar no painel, arrastar, virar folga,
   trocar dois turnos, desfazer) vira um mapa de células alteradas (`ShiftEditor`). A mesma forma serve para
   simular (aviso antes de salvar), gravar e desfazer (o mapa de antes). O servidor refaz a conferência na
   hora de gravar, com a escala travada (`lockForUpdate`); a tela nunca é a fonte da verdade.

3. **Rascunho pode quebrar regra; publicação não.** O gestor precisa poder salvar no meio de um ajuste
   (ex.: trocar duas pessoas em dois passos). A publicação refaz a conferência e recusa se houver regra
   obrigatória quebrada. Faltar gente não bloqueia: é decisão do gestor.

4. **Ajuste manual = turno travado.** Todo turno mexido pelo gestor fica `pinned`. Ao gerar de novo, os
   travados vão ao serviço como fixos (`@PlanningPin`, uma única opção) e o solver completa o resto em
   volta. "Destravar tudo" devolve o controle ao gerador.

5. **Semana anterior por um número.** O descanso de domingo para segunda usa só a hora de saída de cada
   pessoa no domingo anterior (`previousSundayEnd`). É uma regra própria (`rest-after-previous-week`), e
   não parte de `rest-between-shifts`, porque o domingo anterior não é um dia da escala, só um fato.

6. **Versões imutáveis com hash.** Publicar grava `schedule_versions`: cópia dos turnos com o nome de cada
   pessoa no momento, a versão das regras, quem publicou, quando e um SHA-256 do conteúdo em forma canônica
   (chaves ordenadas, porque o `jsonb` do Postgres reordena as chaves). O modelo recusa `update` e `delete`.
   Mexer depois de publicar volta a escala a rascunho; a última versão publicada continua valendo.

7. **Arrastar sem biblioteca.** API nativa de arrastar e soltar do navegador com Alpine (que já vem com o
   Livewire). Ao começar a arrastar, o servidor devolve as células onde soltar quebraria regra
   (`riskyTargets`, sem calcular cobertura, para ser rápido). No celular, arrastar não é confiável; tocar
   abre o painel, que faz tudo (pessoa, dia e horário). O mesmo painel é o caminho pelo teclado.

## Consequências
- Duas implementações da mesma conta: mais código, mas o aviso na tela não depende do serviço Java estar
  no ar, e os casos compartilhados impedem que se separem.
- O hash prova integridade só se o banco não for adulterado junto; para auditoria externa, falta assinar
  ou exportar as versões (fica para depois).
- Avisar a equipe da publicação fica para a Fase 5 (app do funcionário).

# Fase 4 — Editor, conformidade e publicação

> Plano aprovado em 12/12/2026. **Fase concluída** (E1 a E6), aguardando revisão. Decisões: [ADR 0006](decisoes/0006-edicao-e-publicacao-de-escalas.md). Cada etapa fecha com `composer test` e
> `./mvnw verify` verdes e para para revisão.
> Critério de pronto (docs/plano.md, seção 17): **mover um turno que quebra o descanso de 11h mostra o
> alerta na hora.**

## Objetivo
Hoje o gerador monta a escala, mas o gestor não consegue mexer nela nem entregar para a equipe.
A Fase 4 fecha esse ciclo: **ajustar à mão → ver na hora se quebrou alguma regra → publicar uma versão
que não muda mais.**

## Princípios
- **Editar com um toque, arrastar como atalho.** Tocar num turno ou numa folga abre um painel lateral
  (funciona no celular, com teclado e leitor de tela). No computador, arrastar o turno para outro dia ou
  outra pessoa faz o mesmo, mais rápido.
- **O aviso aparece antes de salvar**, com o motivo em português e o que fazer
  ("A Ana sai às 22:00 de segunda e entraria às 07:00 de terça: são 9h de descanso, o mínimo é 11h").
- **O gestor decide, a lei não negocia na publicação:** pode salvar um rascunho com problema, mas
  não publica enquanto houver regra obrigatória quebrada.
- **Tutorial curto** só no editor (é a tela mais trabalhosa da fase).

## Etapas

### F4-E1 · Validador de regras em PHP — concluída
- `ScheduleValidator`: recebe os turnos da semana e devolve as violações, cada uma com regra, pessoa,
  dia e mensagem:
  - indisponibilidade;
  - jornada máxima do dia;
  - folgas na semana;
  - descanso entre jornadas;
  - cobertura que faltou.
- Avisos que não bloqueiam: hora extra, horário fora do preferido.
- **Mesmos casos de teste nos dois lados:** `fixtures/rules/*.json` (escala + violações esperadas),
  lidos pelo Pest e pelo JUnit (`HardRuleChecker`). Se o PHP e o Java discordarem, o CI quebra.
- Passa a valer também para a escala gerada: a tela mostra o que o validador PHP encontrou, não só o
  que o Java mandou.

**Como ficou:** `app/app/Domain/Scheduling/Compliance/` (`ScheduleValidator`, `ComplianceMessages`,
`UnitInputs`). 5 casos em `fixtures/rules/`, conferidos por `SharedRuleCasesTest` nos dois lados.
O pedido ao Java e o validador leem a equipe e a cobertura pela mesma classe (`UnitInputs`).
Na grade, a célula que quebra regra fica vermelha, e a lista diz quem, quando e por quê.

### F4-E2 · Editar um turno — concluída
- Tocar num turno abre o painel com estas ações:
  - mudar o horário (início, fim, intervalo calculado pelas regras);
  - trocar a pessoa;
  - virar folga;
  - apagar.
- Tocar numa folga permite criar um turno ali.
- Validação ao vivo enquanto edita, com a lista do que vai quebrar antes de salvar.
- Turno editado vira `manual` e fica **travado** (o gerador não mexe nele).
- Desfazer a última alteração.

### F4-E3 · Arrastar e soltar (computador) — concluída
- Arrastar um turno para outro dia ou outra pessoa, e soltar em cima de outro turno para trocar os dois.
- Durante o arrasto, as células onde soltar quebraria regra ficam marcadas; ao soltar, o mesmo aviso
  do painel.
- Feito com a API nativa do navegador e Alpine (sem biblioteca nova). No toque, o painel da E2 é o
  caminho, e todo o fluxo tem alternativa por teclado.

### F4-E4 · Gerar de novo respeitando o que foi mexido — concluída
- O solver recebe os turnos travados como fixos (`@PlanningPin`) e completa o resto.
- Botão "Gerar de novo mantendo os meus ajustes" e opção de destravar tudo.
- **Semana anterior:** o último turno de cada pessoa na semana anterior entra no cálculo do descanso
  de domingo para segunda, no validador e no solver.

### F4-E5 · Painel de conformidade e publicação — concluída
- Painel ao lado da grade, com três blocos:
  - **regras obrigatórias quebradas**: bloqueiam a publicação;
  - **onde falta gente**;
  - **avisos**: hora extra e preferências.
- Clicar num item destaca o turno na grade.
- **Publicar:** grava uma versão imutável (`schedule_versions`: turnos em JSON, regras usadas, hash,
  quem publicou e quando). A escala fica "Publicada".
- Mudar uma escala publicada cria um rascunho novo; a versão publicada continua valendo até a próxima
  publicação. Histórico de versões com data e autor.
- Avisar a equipe fica para a Fase 5 (app do funcionário): aqui a publicação só congela a versão.

### F4-E6 · Fechamento — concluída
- Teste ponta a ponta do critério: gerar → mover um turno que quebra o descanso de 11h → ver o alerta →
  corrigir → publicar.
- Isolamento entre empresas nas rotas novas, documentação e ADR das decisões.

## Fora desta fase
- **Rodízio de domingos:** precisa olhar várias semanas seguidas.
- **Turnos que passam da meia-noite:** mudam o modelo de dados.
- **Descontar o intervalo da cobertura:** precisa decidir onde o intervalo fica dentro do turno.

Os três itens viram uma etapa própria depois da Fase 5, se os primeiros clientes pedirem.

## Decisões para aprovar
| Tema | Proposta |
|---|---|
| Como editar | Painel com um toque (principal) + arrastar no computador (atalho) |
| Regra quebrada | Pode salvar o rascunho, **não pode publicar** |
| Turno editado | Vira manual e fica travado automaticamente |
| Depois de publicar | Editar cria um rascunho novo; a publicada vale até a próxima publicação |
| Biblioteca de arrastar | Nenhuma: API nativa + Alpine |

## Como ficou (resumo para revisão)

| Etapa | Onde | Observação |
|---|---|---|
| E1 | `app/Domain/Scheduling/Compliance/`, `fixtures/rules/` | 6 casos compartilhados com o Java |
| E2 | `app/Domain/Scheduling/Editing/` (`ShiftEditor`), painel lateral em `schedules/show` | aviso antes de salvar; desfazer a última mudança |
| E3 | `schedules/show` (Alpine + API nativa) | células vermelhas durante o arrasto; aviso e desfazer ao soltar |
| E4 | Java: `PinnedShift`, `@PlanningPin`, `rest-after-previous-week`; Laravel: `SolverProblem`, `ApplySolverCallback` | travados voltam iguais; descanso desde o domingo anterior |
| E5 | `PublishSchedule`, `schedule_versions`, painel de 3 blocos | publicar só sem regra quebrada; hash SHA-256; histórico |
| E6 | `EditScheduleTest`, ADR 0006, README | critério de pronto testado ponta a ponta |

**Critério de pronto:** `EditScheduleTest` › "warns before saving when a new shift breaks the 11 h rest"
(painel) e "shows the alert right away when a dragged shift breaks the rest" (arrastar).

**Diferença em relação ao plano:** no celular, a troca de dia e de pessoa é feita no painel (arrastar não
funciona bem no toque). Avisar a equipe da publicação fica para a Fase 5.


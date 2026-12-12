# ADR 0005 — Serviço de escalas: Java puro, modelo "pessoa-dia" e grade ao vivo por consulta

- **Status:** aceita
- **Data:** 2026-12-12

## Contexto
A Fase 3 liga o Laravel ao Timefold (ADR 0001). O plano previa Spring Boot e WebSocket (Reverb) para a
grade se montando ao vivo. Na prática, a máquina de desenvolvimento tem pouca memória livre, e o serviço
tem só três rotas.

## Decisões

1. **Java 21 sem framework.** O servidor HTTP embutido do JDK (`com.sun.net.httpserver`) e o Jackson
   atendem às três rotas (`/health`, `/solve`, `/solve/{id}/stop`). Resultado: um JAR de ~10 MB, que sobe
   em menos de 1 s e usa pouca memória. Se o serviço crescer (métricas, várias rotas, filas), migrar para
   Spring Boot ou Quarkus é direto: o domínio e as restrições não dependem do servidor HTTP.

2. **Timefold 2.9 (edição aberta).** A análise de pontuação (`SolutionManager.analyze`) é comercial na 2.x.
   Para listar as regras quebradas usamos um checador próprio (`HardRuleChecker`), testado contra a
   pontuação hard em 200 escalas aleatórias. É a mesma lógica que o validador PHP da Fase 4 vai seguir.

3. **Modelo "pessoa-dia".** Cada par (pessoa, dia com cobertura) é uma entidade, e o solver escolhe UM turno
   possível ou a folga. Assim, dois turnos sobrepostos são impossíveis por construção. O turno não guarda
   o dia: o mesmo turno vale em dias com o mesmo horário, e o solver troca o turno de um dia com a folga de
   outro num único movimento (swap). Sem isso, a busca empacava em buracos de cobertura que exigiam mudar
   a folga de alguém (medido: de 165 pessoa-minutos faltando para 0, no cenário de 15 pessoas).

4. **Turnos candidatos gerados pelo serviço.** Durações de trabalho (produto: 4h, 6h, 7h, 8h; mais a jornada
   normal e a normal com extras, que vêm das regras) mais o intervalo obrigatório (das regras), começando a
   cada 30 min a partir da abertura e terminando a cada 30 min a partir do fechamento. Números da lei
   continuam chegando do Laravel; os números de produto ficam em `config/jornada.php`, em `scheduling`.

5. **Grade ao vivo por consulta (wire:poll), não Reverb.** O serviço manda o progresso por callback (no
   máximo 2 por segundo); o Laravel guarda a última solução no run; a tela consulta a cada 1 s enquanto o
   run está "montando". É um processo a menos (sem servidor WebSocket) e o efeito para o gestor é o
   mesmo. Reverb volta à mesa quando houver mais eventos em tempo real (Fase 6: faltas e trocas).

6. **HMAC nos dois sentidos.** O Laravel assina o `/solve` e o serviço assina os callbacks: `timestamp.corpo`
   com SHA-256 e janela de 5 min contra repetição. O serviço não acessa o banco, recebe só ids e números
   (sem nomes, salários ou e-mails) e deve ficar numa rede privada.

7. **Contrato em arquivos compartilhados.** `fixtures/solver/solve-request.example.json` (Laravel → serviço)
   e `fixtures/solver/callback-done.example.json` (serviço → Laravel, saída real do serviço) são lidos
   pelos testes dos dois lados. Mudou o formato, um dos lados quebra no CI.

## Consequências
- O critério da fase é medido num teste automático (`SolutionQualityTest`): 15 pessoas, uma semana,
  0 violação hard e cobertura completa em ~25 s.
- O tempo de resposta da tela depende do intervalo de consulta (1 s), não de um push.
- Turnos que passam da meia-noite, rodízio de domingos e várias semanas seguidas ainda não existem.

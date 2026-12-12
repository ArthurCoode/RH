# ADR 0001 — Monorepo com Laravel (produto) e Java (solver)

- **Status:** aceita
- **Data:** 2026-12-11

## Contexto
O produto tem duas naturezas diferentes:
- telas, contas, documentos e notificações, que pedem produtividade;
- otimização de escalas, que pede o melhor solver disponível. Esse solver é o Timefold, em Java.

## Decisão
Um único repositório com duas aplicações independentes:

- `app/`: Laravel 13 (produto).
- `solver/`: Java + Spring Boot + Timefold. Criado só na Fase 3.

As duas se comunicam por HTTP. O serviço Java não guarda estado e nunca acessa o banco do Laravel.

## Consequências
- Um PR pode alterar as duas pontas e os casos de teste compartilhados (`fixtures/`) ao mesmo tempo.
- Há duas suítes de teste e dois runtimes para operar.
- O meio de comunicação (callbacks HTTP ou Redis Streams) fica para um ADR próprio na Fase 3.

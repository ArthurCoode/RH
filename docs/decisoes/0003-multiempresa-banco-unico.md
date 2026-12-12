# ADR 0003 — Várias empresas num banco único, com falha fechada

- **Status:** aceita
- **Data:** 2026-12-11

## Contexto
Vazar dados entre empresas é o bug mais grave possível num SaaS. Há dois caminhos:
- **um banco por empresa:** isola mais, mas é complexo de operar;
- **banco único com `company_id`:** mais simples de operar, mas depende de disciplina no código.

## Decisão
Banco único, com quatro peças:

1. A trait `BelongsToCompany` aplica um *global scope* (filtro automático do Eloquent) por `company_id` e preenche o campo ao criar registros.
2. O serviço `CurrentCompany` guarda a empresa ativa durante a requisição ou o job.
3. **Falha fechada:** consultar um modelo da empresa sem empresa ativa lança `MissingCompanyContext`. O sistema nunca devolve "tudo".
4. Jobs de fila recebem o `companyId` e reativam o contexto com o middleware de job `WithCompanyContext`.

## Consequências
- Um esquecimento vira erro visível no teste, e não um vazamento silencioso.
- Código fora da requisição (comandos, jobs, webhooks) precisa ativar a empresa de forma explícita.
- Um teste automático cobre o isolamento em todas as rotas que exigem empresa.

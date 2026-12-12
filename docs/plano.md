# RH na Mão — Gestão de jornada e pessoas para pequenos negócios

> Documento de projeto: visão, produto, regras, arquitetura, modelo de dados e plano de execução.
> Autor: Arthur Vilasboas Marques · Status: planejamento · Dez/2026
> Nome escolhido: **RH na Mão**. Antes do lançamento: verificar a marca no INPI (classes 9 e 42) e o domínio no Registro.br; registrar como marca mista (nome + logo), já que o nome é descritivo.

---

## 1. Visão

O **RH na Mão** é uma plataforma de gestão de jornada para pequenos e médios negócios brasileiros. Ele monta escalas automaticamente, garante que estejam dentro da lei, resolve faltas em minutos, conecta gestor e funcionários pelo celular e entrega ao contador tudo pronto para a folha.

**A porta de entrada é a mudança da escala 6x1 para a 5x2.** Milhões de negócios precisam reorganizar as escalas agora e de novo quando a jornada cair para 40 horas. A plataforma resolve essa urgência e depois vira a ferramenta do dia a dia. O nome não se prende à 5x2 de propósito: o produto deve crescer para ponto, férias, documentos e o restante da gestão de pessoas.

### Frase de posicionamento

> "Seu RH na mão: escala 5x2 pronta em 5 minutos, dentro da lei, e sem grupo de WhatsApp."

### Para quem

| Persona | Dor principal | O que ganha |
|---|---|---|
| **Dono/gerente** de comércio ou serviço (loja, padaria, mercado, restaurante, farmácia, clínica) com 5 a 100 funcionários | Montar escala que cubra o horário de funcionamento com duas folgas por pessoa, sem estourar custo nem a lei | Escala automática, alertas de conformidade, cobertura de faltas, custo previsto |
| **Funcionário** | Não saber a escala com antecedência; trocas de folga bagunçadas | Escala no celular, troca de folga com colegas, pedidos e atestados pelo app |
| **Contador** (escritório contábil) | Dezenas de clientes perguntando sobre a 5x2; receber horas e faltas em papel | Painel com todos os clientes, conformidade e exportação para a folha |

---

## 2. Contexto legal (resumo para o time de produto)

> ⚠️ **Este resumo não é orientação jurídica.** Todas as regras do produto são **parametrizáveis** e precisam ser validadas com advogado trabalhista e contador antes do lançamento e a cada mudança de legislação ou de convenção coletiva.

- **Emenda Constitucional nº 141/2026**, promulgada em 16/10/2026, encerra a escala 6x1 e institui a 5x2 (duas folgas remuneradas por semana).
- **Vigência:** em meados de dezembro de 2026 (fontes indicam 15 ou 16/12), com período de transição de 60 dias após a promulgação.
- **Jornada semanal:** cai de 44h para **42h** na vigência e depois para **40h**, em até ~14 meses, **sem redução salarial**.
- **eSocial:** empresas precisam atualizar os contratos (jornada) até janeiro de 2027.
- **Exceções:** convenção ou acordo coletivo pode estabelecer regime compensatório com escala diferente da 5x2.
- **12x36 e outros regimes:** devem ter regras definidas em legislação futura.

**Implicação de produto:** as regras **não podem ser fixas no código**. O sistema trabalha com **conjuntos de regras versionados** por empresa (seção 6), com um padrão legal e possibilidade de ajuste por convenção coletiva.

---

## 3. Módulos do produto

### 3.1 Gestor

| # | Módulo | Descrição |
|---|---|---|
| 1 | **Diagnóstico 5x2** (grátis) | Calculadora de impacto: horas de cobertura que faltam, contratações necessárias, custo comparado de contratar × hora extra × mudar horário de abertura |
| 2 | **Plano de transição 42h → 40h** | Simula as duas etapas e mostra escala e custo em cada uma |
| 3 | **Gerador automático de escalas** | Motor de otimização monta a escala respeitando cobertura, competências, disponibilidade e regras |
| 4 | **Editor manual** | Arrastar e soltar turnos, com validação em tempo real ("isso quebra a regra X") |
| 5 | **Verificador de conformidade** | Painel de alertas: folgas, limites diários e semanais, descansos, domingos, horas extras |
| 6 | **Faltas e cobertura inteligente** | Funcionário falta, o sistema sugere substitutos ordenados por custo e conformidade; gestor aprova com um toque |
| 7 | **Planejamento de férias** | Calendário com regras de fracionamento e alerta de cobertura |
| 8 | **Documentos da mudança de jornada** | Aditivo contratual e comunicado gerados por funcionário, com assinatura eletrônica e registro de ciência |
| 9 | **Painel ao vivo** | Quem está trabalhando agora, buracos de cobertura, custo previsto do mês, horas extras acumuladas |

### 3.2 Funcionário (PWA)

| # | Módulo | Descrição |
|---|---|---|
| 10 | **Minha escala** | Semana atual e próxima, notificação de mudanças, exportar para a agenda do celular |
| 11 | **Troca de folga** | Pedir troca a um colega; colega aceita; sistema valida regras; gestor aprova |
| 12 | **Pedidos** | Folga, férias, envio de atestado por foto |

### 3.3 Ponto, horas e folha

| # | Módulo | Descrição |
|---|---|---|
| 13 | **Planejado × realizado** | Importa o **AFD** (Arquivo Fonte de Dados) do relógio de ponto que o cliente já usa e compara com a escala: atrasos, faltas, extras |
| 14 | **Banco de horas** | Saldo por funcionário, vencimentos, limites |
| 15 | **Exportação para a folha** | Relatório mensal de horas, extras, adicionais e faltas em planilha e nos formatos de importação dos sistemas de folha mais usados |
| 16 | **Ponto próprio (REP-P)** | Fase avançada: exige registro do software no INPI e os requisitos técnicos da Portaria 671 (Anexo IX) |

### 3.4 Contador

| # | Módulo | Descrição |
|---|---|---|
| 17 | **Painel multiempresa** | Todos os clientes do escritório: status da transição 5x2, alertas de conformidade, fechamento do mês |
| 18 | **Convite de clientes** | O contador cadastra a empresa e convida o dono; o escritório vira canal de vendas |

---

## 4. Fluxos principais

### 4.1 Primeiro uso (onboarding em 5 minutos)

```
Diagnóstico grátis (sem cadastro)
   → "Quer a escala pronta?" → cria conta
   → horário de funcionamento + cobertura mínima por faixa
   → funcionários (nome, cargo, competências, disponibilidade) — digitar ou importar planilha
   → [Gerar escala] → grade montando ao vivo
   → ajustes manuais → [Publicar]
   → funcionários recebem link por WhatsApp e veem a escala no celular
```

**Meta:** da primeira tela até a escala publicada em menos de 10 minutos para uma loja de 10 funcionários.

### 4.2 Falta com cobertura inteligente

```
Funcionário envia "vou faltar" + atestado pelo app (ou gestor registra)
   → sistema identifica o turno descoberto
   → busca candidatos: de folga ou com turno compatível, com a competência,
     sem violar descanso/limite semanal, ordenados por custo (normal < extra)
   → gestor escolhe → substituto recebe notificação e confirma
   → escala e painel atualizam ao vivo; o custo extra entra na previsão do mês
```

### 4.3 Troca de folga entre colegas

```
Ana pede troca da folga de sábado com Bruno
   → Bruno aceita
   → sistema valida as duas escalas resultantes (regras + cobertura)
   → válida: vai para o gestor (ou aprovação automática, se configurado)
   → inválida: explica o motivo ("Bruno ficaria com 9h no sábado")
```

### 4.4 Mudança de jornada (documentos)

```
Gestor publica a nova escala 5x2
   → sistema gera, por funcionário, o aditivo de alteração de jornada e o comunicado
   → envio por link → funcionário lê e assina no celular
   → trilha de auditoria guardada; painel mostra quem já assinou
```

---

## 5. Motor de escalas (o coração técnico)

### 5.1 O problema

Montar uma escala é um **problema de otimização combinatória com restrições**. Para uma loja com 15 funcionários, 7 dias e 3 turnos por dia, o número de combinações possíveis é astronômico. Não dá para testar tudo; é preciso um algoritmo que busque boas soluções rapidamente.

### 5.2 A ferramenta: Timefold Solver (Java)

O **Timefold Solver** é uma biblioteca Java open source de otimização com restrições, sucessora do OptaPlanner, e tem um exemplo oficial justamente de *employee scheduling* (bom ponto de partida para estudo). Ele usa heurísticas de construção e busca local (por exemplo, *tabu search* e *late acceptance*) para melhorar a solução continuamente dentro de um tempo limite.

**Alternativas consideradas:**

| | Prós | Contras |
|---|---|---|
| **Timefold** (escolhido) | Java, feito para escalas, restrições escritas como código testável, solução melhora ao vivo | Curva de aprendizado da modelagem |
| Google OR-Tools (CP-SAT) | Muito poderoso, tem binding Java | Modelagem matemática mais abstrata, menos natural para regras de negócio |
| Algoritmo próprio (guloso) | Simples de entender | Soluções ruins em casos reais, difícil de manter conforme as regras crescem |

### 5.3 Modelagem

```java
@PlanningEntity
class ShiftAssignment {
    Shift shift;                       // fato: dia, início, fim, unidade, competência exigida
    @PlanningPin boolean pinned;       // turno travado pelo gestor (não muda ao re-otimizar)
    @PlanningVariable Employee employee;  // o que o solver decide
}

@PlanningSolution
class Schedule {
    List<Employee> employees;          // fatos: competências, disponibilidade, contrato
    List<Shift> shifts;
    RuleSet rules;                     // regras da empresa (seção 6)
    @PlanningEntityCollection List<ShiftAssignment> assignments;
    @PlanningScore HardMediumSoftScore score;
}
```

**Três níveis de pontuação:**
- **Hard** (nunca pode violar): regras legais e indisponibilidade. Uma escala com qualquer penalidade *hard* é inválida.
- **Medium:** cobertura mínima. Se for impossível cobrir tudo com a equipe atual, o solver cobre o máximo possível e o sistema **mostra exatamente onde faltou gente** (essa é a resposta do diagnóstico 5x2).
- **Soft** (preferências): custo, justiça na distribuição de domingos e noites, preferências de folga, estabilidade em relação à escala anterior.

### 5.4 Restrições (exemplos)

| Nível | Restrição |
|---|---|
| Hard | Funcionário não pode estar em dois turnos sobrepostos |
| Hard | Respeitar indisponibilidade (estuda de manhã, férias, afastamento) |
| Hard | Turno exige competência (caixa, abertura, farmacêutico responsável) |
| Hard | Jornada diária máxima |
| Hard | Jornada semanal máxima (42h ou 40h, conforme a etapa) |
| Hard | Dois dias de repouso por semana |
| Hard | Descanso mínimo entre jornadas |
| Hard | Rodízio de domingos (conforme regra configurada) |
| Medium | Cobertura mínima por faixa de horário e competência |
| Soft | Minimizar horas extras e custo total |
| Soft | Distribuir domingos, feriados e noites de forma justa |
| Soft | Respeitar preferências de folga |
| Soft | Mudar o mínimo possível em relação à escala publicada (ao re-otimizar) |

Cada restrição é escrita com a **Constraint Streams API** e testada isoladamente com o `ConstraintVerifier` do Timefold. Essa camada é o maior diferencial técnico do projeto e deve ter cobertura de testes muito alta.

### 5.5 Cobertura de faltas com o mesmo motor

Quando alguém falta, todos os turnos já publicados são **fixados** (`@PlanningPin`), exceto o turno descoberto. O solver roda por poucos segundos e devolve os melhores candidatos. Para a lista de sugestões, também dá para usar uma busca mais simples (filtrar quem pode cobrir sem violar regra *hard* e ordenar por custo), deixando o solver para casos complexos.

### 5.6 A grade se montando ao vivo (o "uau")

O Timefold dispara um evento a cada solução melhor encontrada. O serviço Java envia essas soluções intermediárias para o Laravel, que as transmite ao navegador via WebSocket. O gestor **vê a grade se reorganizando e os alertas vermelhos sumindo** enquanto o solver trabalha, por cerca de 10 a 30 segundos.

---

## 6. Regras de jornada (parametrizáveis)

Cada empresa tem um **conjunto de regras versionado** com vigência. Uma mudança de lei ou de convenção gera uma nova versão sem perder o histórico.

| Regra | Padrão sugerido (validar!) | Base de referência |
|---|---|---|
| Jornada semanal máxima | 42h → 40h (data configurável) | EC 141/2026 |
| Repousos semanais | 2 dias | EC 141/2026 |
| Jornada diária normal | 8h | Constituição / CLT |
| Horas extras por dia | máx. 2h | CLT, art. 59 |
| Descanso entre jornadas | mín. 11h | CLT, art. 66 |
| Intervalo intrajornada | 1h para jornada acima de 6h; 15 min entre 4h e 6h | CLT, art. 71 |
| Adicional noturno | 22h–5h, hora reduzida, adicional mínimo de 20% (urbano) | CLT, art. 73 |
| Domingo no comércio | repouso coincidindo com domingo periodicamente (verificar regra vigente) | Lei 10.101/2000 e convenção |
| Hora extra | adicional mínimo de 50% | Constituição |
| Exceções | regime compensatório por convenção/acordo coletivo | EC 141/2026 |

```json
{
  "version": 3,
  "validFrom": "2026-12-16",
  "weeklyMaxMinutes": 2520,
  "weeklyRestDays": 2,
  "dailyNormalMaxMinutes": 480,
  "dailyOvertimeMaxMinutes": 120,
  "interShiftRestMinutes": 660,
  "intraShiftBreak": [{ "above": 360, "minBreak": 60 }, { "above": 240, "minBreak": 15 }],
  "night": { "start": "22:00", "end": "05:00", "reducedHourSeconds": 3150, "premiumPct": 20 },
  "sundayRotation": { "everyNWeeks": 3 },
  "source": "Padrão legal RH na Mão v3 — revisado em AAAA-MM-DD"
}
```

**Regra de ouro:** o motor Java **recebe** as regras e nunca tem números da lei escritos no código. Isso permite atualizar sem novo deploy e atender convenções coletivas diferentes.

---

## 7. Diagnóstico 5x2 (cálculo)

Entradas: horário de funcionamento por dia, cobertura mínima por faixa, número de funcionários, salários (ou salário médio), etapa da lei (42h ou 40h).

```
horas_necessarias  = Σ (duração da faixa × pessoas mínimas)        por semana
capacidade_atual   = nº de funcionários × limite semanal
deficit            = max(0, horas_necessarias − capacidade_atual)

# Pessoas necessárias em cada dia d (sem hora extra):
pessoas_no_dia(d)  = max(pico simultâneo no dia d, ceil(pessoa_minutos(d) / jornada diária))

# Funcionários necessários = o MAIOR de dois pisos:
piso_por_dias      = ceil(Σ pessoas_no_dia(d) / dias trabalhados por semana)   # 5 na 5x2
piso_de_pico       = max pessoas_no_dia(d)          # ninguém trabalha 2x no mesmo dia
contratacoes       = max(0, max(piso_por_dias, piso_de_pico) − nº de funcionários)

valor_hora         = salário / divisor_mensal       (divisor = jornada semanal × 5; ex.: 42h → 210)
custo_contratacao  = contratacoes × salário × (1 + encargos)
custo_hora_extra   = minutos_extras × valor_minuto × (1 + adicional) × 52/12 × (1 + encargos)
```

**Por que não existe "piso por horas":** na 5x2, dias trabalhados × jornada diária = limite semanal. Por exemplo, 5 × 8h24 = 42h e 5 × 8h = 40h. Por isso o piso por dias já garante as horas. Os dois pisos juntos bastam para existir uma distribuição de folgas válida, ignorando o encaixe dos turnos dentro do dia. Por isso o resultado é sempre um **mínimo** ("contrate pelo menos N"). O número exato vem do solver.

**Cenários:**
- **Contratar:** sempre viável. Custo = contratações × salário com encargos.
- **Hora extra:** distribui os dias de trabalho da equipe atual. Começa pelo pico de cada dia, depois coloca cada pessoa-dia que sobrar no dia com mais extra pendente; essa estratégia gulosa minimiza o total de extras. É **inviável** em três casos:
  - não há funcionários;
  - o pico de algum dia supera a equipe;
  - algum dia precisaria de mais de 2h extras por pessoa.
- **Reduzir horário:** quantas horas de loja por semana cortar para a equipe atual bastar sem extras. É **inviável** quando a falta vem dos picos, porque cortar horário não reduz o pico.

> Os números são **estimativas**, com fator de encargos configurável e aviso explícito para confirmar com o contador. O diagnóstico completo (por faixa de horário e competência) usa o próprio solver (seção 5.3, nível *medium*).

**Estratégia de aquisição:** o diagnóstico é público, sem cadastro, e otimizado para busca ("como montar escala 5x2", "calculadora escala 5x2", "quantos funcionários preciso 5x2"). O resultado termina com: **"Quer a escala pronta? Gere grátis."**

---

## 8. Arquitetura

### 8.1 Visão geral

```mermaid
flowchart LR
    subgraph Clientes
        G[Gestor<br/>web]
        F[Funcionário<br/>PWA]
        C[Contador<br/>web]
    end

    subgraph App [Laravel]
        WEB[Web + API]
        Q[[Filas · Horizon]]
        RV[Reverb<br/>WebSocket]
        DOC[Documentos<br/>PDF + assinatura]
        AFD[Importador AFD]
    end

    subgraph Solver [Serviço de escalas · Java]
        API2[API REST]
        TF[Timefold<br/>SolverManager]
    end

    G & F & C --> WEB
    G & F <-->|ao vivo| RV
    WEB --> Q
    Q -->|POST /solve| API2 --> TF
    TF -->|callbacks: melhor solução, fim| WEB
    WEB --> RV
    WEB --> PG[(PostgreSQL)]
    Q --> RD[(Redis)]
    DOC --> S3[(Armazenamento<br/>de arquivos)]
    WEB --> WA[WhatsApp / e-mail / push]
```

### 8.2 Por que Laravel + Java (e não uma stack só)

| Camada | Tecnologia | Por quê |
|---|---|---|
| Produto (telas, contas, permissões, documentos, cobrança, notificações) | **Laravel 13** | Produtividade altíssima para SaaS: autenticação, filas, agendamentos, e-mails, broadcasting, PDFs, cobrança, tudo maduro |
| Otimização de escalas | **Java + Spring Boot + Timefold** | O melhor solver de escalas do ecossistema é Java |

**Alternativa considerada:** tudo em Java (Spring). Mais simples de operar, mas você perderia produtividade nas telas de produto e a oportunidade de voltar ao Laravel. **Outra alternativa:** solver em PHP. Não existe nada equivalente ao Timefold em PHP.

### 8.3 Comunicação entre Laravel e o solver

1. Laravel cria um `schedule_run` (status `QUEUED`) e despacha um job.
2. O job chama `POST /solve` no serviço Java com o problema completo (funcionários, turnos, regras) e um `runId`.
3. O Java resolve de forma assíncrona (`SolverManager`) com tempo limite (ex.: 30 s) e envia callbacks:
   - `POST /webhooks/solver/{runId}/progress` a cada melhor solução (no máximo 1 a cada 500 ms);
   - `POST /webhooks/solver/{runId}/done` com a solução final e a pontuação.
4. Laravel salva, transmite pelo Reverb para a tela do gestor e marca `DONE`.

**Segurança:** callbacks assinados com HMAC (segredo compartilhado), e o serviço Java fica numa rede privada, sem exposição pública.

**Por que HTTP com callback e não fila compartilhada:** o serviço Java fica independente de detalhes do Laravel (formato dos jobs, Horizon) e pode ser testado sozinho com `curl`. **Alternativa:** Redis Streams entre os dois (você já domina pelo Pit Wall). Vale um ADR.

**O serviço Java é stateless:** recebe o problema inteiro e devolve a solução. Não acessa o banco do Laravel. Isso facilita testes e permite escalar horizontalmente.

### 8.4 Multiempresa (multi-tenancy)

Hierarquia:

```
Escritório contábil (opcional)
 └── Empresa (CNPJ)
      └── Unidade (loja, filial)
           └── Funcionários, turnos, escalas
```

- **Banco único com `company_id`** em todas as tabelas de negócio + *global scopes* do Eloquent para filtrar automaticamente.
- **Testes obrigatórios de isolamento:** um usuário da empresa A **nunca** pode ver dados da empresa B. Esse é o bug mais grave possível num SaaS.
- Contador: usuário com acesso a várias empresas via tabela de vínculo, com troca de contexto no painel.

**Alternativa:** um banco por empresa (pacotes como `stancl/tenancy`). Isolamento mais forte, mas operação muito mais complexa para o início. Documentar a decisão.

### 8.5 PWA do funcionário

- Mesmo app Laravel, rotas e layout próprios para celular.
- Login sem senha: **link mágico** enviado por WhatsApp/SMS/e-mail, ou código de 6 dígitos. Funcionário de loja não vai lembrar senha.
- Instalável na tela inicial, com notificações push (Web Push).

### 8.6 Frontend

**Livewire 4** (decidido no ADR 0002) para o painel do gestor e o app do funcionário (o jeito mais "Laravel" de fazer interface reativa, e uma boa habilidade para o currículo), com **Alpine.js** para interações locais. A grade de escala com arrastar e soltar pode ser um componente JavaScript isolado (ex.: SortableJS) dentro do Livewire.

**Alternativa considerada:** Inertia + Vue (você já conhece Vue/Nuxt). Descartada no ADR 0002.

---

## 9. Modelo de dados (PostgreSQL)

```sql
-- Contas e organização
accounting_firms (id, name, cnpj, created_at)
companies        (id, accounting_firm_id NULL, legal_name, trade_name, cnpj, plan, created_at)
units            (id, company_id, name, timezone, opening_hours JSONB)
users            (id, name, email, phone, password NULL)
memberships      (user_id, company_id NULL, accounting_firm_id NULL, role)  -- owner, manager, accountant, employee

-- Pessoas
employees        (id, company_id, unit_id, user_id NULL, name, cpf_hash, role_title,
                  contract_weekly_minutes, hourly_cost_cents, hired_at, active)
skills           (id, company_id, name)                         -- caixa, abertura, cozinha...
employee_skills  (employee_id, skill_id)
availability     (id, employee_id, weekday, start_time, end_time, kind)   -- UNAVAILABLE, PREFERRED

-- Regras e demanda
rule_sets        (id, company_id NULL, version, valid_from, rules JSONB, source)  -- NULL = padrão do sistema
coverage_needs   (id, unit_id, weekday, start_time, end_time, skill_id NULL, min_people)

-- Escalas
schedules        (id, unit_id, period_start, period_end, rule_set_id, status, published_at, version)
                 -- status: DRAFT, PUBLISHED, ARCHIVED
shifts           (id, schedule_id, employee_id NULL, starts_at, ends_at, skill_id NULL,
                  pinned BOOLEAN, source)                        -- SOLVER, MANUAL, SWAP, COVER
schedule_runs    (id, schedule_id, status, score_hard, score_medium, score_soft,
                  started_at, finished_at, error)
violations       (id, schedule_id, shift_id NULL, employee_id NULL, rule, severity, message)

-- Dia a dia
absences         (id, employee_id, starts_at, ends_at, kind, status, attachment_path NULL)
                 -- kind: SICK, PERSONAL, VACATION, LEAVE
swap_requests    (id, requester_shift_id, target_shift_id, status, decided_by, decided_at)
cover_requests   (id, shift_id, original_employee_id, chosen_employee_id NULL, status)
vacations        (id, employee_id, starts_on, ends_on, status)

-- Ponto e horas
punch_imports    (id, unit_id, file_path, file_hash UNIQUE, rep_identifier, imported_at, status)
punches          (id, employee_id, punched_at, source_import_id, nsr)   -- NSR = número sequencial do registro
timesheet_days   (id, employee_id, date, planned_minutes, worked_minutes, overtime_minutes,
                  night_minutes, late_minutes, status)
hour_bank_entries(id, employee_id, date, minutes, reason, expires_on)

-- Documentos
document_templates (id, company_id NULL, kind, version, body_markdown, reviewed_by, reviewed_at)
documents        (id, employee_id, template_id, rendered_pdf_path, content_hash, status)
signatures       (id, document_id, signer_user_id, signed_at, ip, user_agent, evidence JSONB)

-- Auditoria
audit_logs       (id, company_id, user_id, action, subject_type, subject_id, changes JSONB, created_at)
```

**Observações de design:**
- `cpf_hash` em vez de CPF puro na maioria das consultas; o CPF real fica criptografado (cast `encrypted` do Laravel) para os documentos. Minimização de dados (LGPD).
- `punch_imports.file_hash UNIQUE`: importar o mesmo AFD duas vezes não duplica marcações (idempotência).
- `schedules.version` + escalas publicadas **imutáveis**: alterar uma escala publicada cria uma nova versão. Isso dá histórico para auditoria e para disputas trabalhistas.

---

## 10. Importação de AFD (planejado × realizado)

O **AFD (Arquivo Fonte de Dados)** é o arquivo padronizado que todo registrador de ponto homologado exporta, com as marcações em ordem e um número sequencial (NSR). Ao importar o AFD do relógio que o cliente já tem, o RH na Mão compara a escala com o que realmente aconteceu **sem precisar ser, ele mesmo, um sistema de ponto**.

Etapas:
1. Upload do arquivo pelo gestor (ou envio automático, numa fase futura).
2. **Parser seguindo o leiaute oficial vigente** (Portaria 671/2021 e alterações; existem versões de leiaute diferentes, e o parser deve detectar e suportar as principais).
3. Vincular cada marcação ao funcionário (por CPF/PIS conforme o leiaute).
4. Montar pares entrada/saída por dia, detectar marcações ímpares (esquecimento) e gerar pendências para o gestor resolver.
5. Calcular `timesheet_days`: trabalhado, extra, noturno, atraso, falta.

**Atenção:** o RH na Mão, nessa fase, **não gera** o espelho de ponto oficial nem o AEJ. Ele é uma ferramenta de **gestão e conferência**. Gerar os arquivos oficiais exige atuar como Programa de Tratamento de Registro de Ponto, com os requisitos da Portaria 671. Deixar isso claro na interface e nos termos de uso.

---

## 11. Documentos e assinatura eletrônica

- **Modelos em Markdown com variáveis** (`{{funcionario.nome}}`, `{{jornada.semanal}}`, `{{escala.resumo}}`), versionados e com registro de **quem revisou juridicamente e quando**. Nenhum modelo vai para produção sem revisão de advogado trabalhista.
- Renderização em PDF (ex.: `spatie/laravel-pdf` ou Browsershot).
- **Hash SHA-256 do PDF** gravado no momento da geração: prova de que o documento assinado é o mesmo que foi gerado.
- **Assinatura eletrônica com trilha de auditoria:** autenticação do funcionário (link mágico + código), data e hora, IP, dispositivo, hash do documento, aceite explícito. Um certificado de conclusão em PDF é anexado ao final.
- A modalidade de assinatura adequada para cada tipo de documento deve ser validada com advogado. **Alternativa:** integrar com um serviço de assinatura eletrônica especializado, transferindo parte do risco jurídico.

---

## 12. LGPD e segurança

| Ponto | Medida |
|---|---|
| **Atestados médicos** são dados de saúde (dado sensível) | Acesso restrito a gestor autorizado; armazenamento privado; URLs temporárias assinadas; política de retenção; registrar acessos no `audit_logs` |
| CPF e dados pessoais | Criptografia em repouso (cast `encrypted`), minimização, nunca em logs nem em URLs |
| Isolamento entre empresas | Global scopes + **testes automatizados de isolamento** em todas as rotas |
| Papéis e permissões | Policies do Laravel; funcionário só vê a própria escala e pedidos |
| Termos de uso e política de privacidade | Definir papéis (empresa cliente = controladora; RH na Mão = operadora), revisar com advogado |
| Exclusão de dados | Fluxo de exportação e exclusão por empresa e por funcionário |
| Comunicação Laravel ↔ Java | Rede privada + HMAC nos callbacks |
| Auditoria | Toda alteração em escala publicada, documento ou ponto fica registrada |

---

## 13. Notificações

| Evento | Canal |
|---|---|
| Escala publicada ou alterada | Push + WhatsApp (link) |
| Pedido de troca recebido / decidido | Push |
| Convite para cobrir uma falta | Push + WhatsApp (resposta rápida) |
| Documento para assinar | WhatsApp + e-mail |
| Alerta de conformidade crítico | E-mail + painel do gestor |
| Fechamento do mês | E-mail para gestor e contador |

**WhatsApp:** usar a API oficial do WhatsApp Business (via Meta ou um provedor oficial). Mensagens iniciadas pela empresa exigem **modelos aprovados**, e há custo por conversa. Começar com e-mail + push e um botão "compartilhar no WhatsApp" (sem custo) na v1.

---

## 14. Planos (estrutura, valores a definir)

| Plano | Para quem | Inclui |
|---|---|---|
| **Diagnóstico** | Qualquer pessoa | Calculadora 5x2, sem cadastro |
| **Grátis** | Até 5 funcionários, 1 unidade | Gerador de escalas, app do funcionário |
| **Essencial** | Por funcionário/mês | + cobertura de faltas, trocas, conformidade completa, documentos |
| **Completo** | Por funcionário/mês | + AFD, banco de horas, exportação para folha, várias unidades |
| **Contador** | Escritórios contábeis | Painel multiempresa, condições especiais para os clientes indicados |

Cobrança recorrente com Pix e cartão (provedor de pagamentos, ou o MoneyX no futuro). **Pesquisar os preços da concorrência e conversar com potenciais clientes antes de definir valores.**

---

## 15. Estrutura do repositório

```
rh-na-mao/
├── app/                         # Laravel 13
│   ├── app/
│   │   ├── Domain/
│   │   │   ├── Companies/       # empresas, unidades, membros, tenancy
│   │   │   ├── Employees/       # funcionários, competências, disponibilidade
│   │   │   ├── Rules/           # rule sets, validador de conformidade em PHP (validação rápida no editor)
│   │   │   ├── Scheduling/      # escalas, turnos, runs, integração com o solver
│   │   │   ├── Absences/        # faltas, cobertura, trocas, férias
│   │   │   ├── Timekeeping/     # AFD, timesheet, banco de horas, exportação
│   │   │   ├── Documents/       # modelos, PDF, assinatura
│   │   │   └── Billing/
│   │   ├── Livewire/            # telas
│   │   └── Http/                # API, webhooks do solver
│   ├── database/migrations/
│   └── tests/                   # Pest
├── solver/                      # Java 21+ · Spring Boot · Timefold
│   └── src/main/java/dev/arthur/rhnamao/
│       ├── domain/              # Employee, Shift, ShiftAssignment, Schedule, RuleSet
│       ├── constraints/         # ScheduleConstraintProvider (uma restrição por método)
│       ├── api/                 # /solve, /cover-suggestions
│       └── callback/            # envio de progresso e resultado com HMAC
├── infra/docker-compose.yml     # postgres, redis, app, solver, reverb, horizon
├── docs/
│   ├── plano.md                 # este documento
│   ├── regras-de-jornada.md     # fonte de verdade das regras, com referências e data de revisão
│   └── decisoes/                # ADRs
└── README.md
```

**Validação duplicada de propósito:** o editor manual precisa avisar violações **instantaneamente**, sem esperar o solver. Por isso existe um **validador de regras em PHP** para o feedback imediato, e o solver em Java para a otimização. Os dois devem passar no **mesmo conjunto de casos de teste** (arquivos JSON compartilhados em `docs/` ou `fixtures/`), para garantir que concordam.

---

## 16. Testes

| Camada | O quê | Ferramentas |
|---|---|---|
| Restrições do solver | Cada restrição isolada com casos que passam e que violam | `ConstraintVerifier` (Timefold), JUnit 5 |
| Qualidade da solução | Cenários reais (loja 10 func., mercado 40 func.): a solução tem 0 *hard*, cobertura esperada e termina no tempo limite | JUnit + fixtures |
| Validador PHP × solver Java | Mesmos casos JSON, mesmo veredito | Pest + JUnit lendo os mesmos arquivos |
| Isolamento multiempresa | Usuário de A não acessa recurso de B, em **todas** as rotas | Pest (teste gerado para cada rota) |
| Diagnóstico | Fórmulas com valores conhecidos | Pest |
| Parser AFD | Arquivos de exemplo de cada leiaute, linhas inválidas, NSR fora de ordem, reimportação | Pest |
| Documentos | Variáveis preenchidas, hash estável, trilha de assinatura | Pest |
| Fluxos | Gerar e publicar escala, falta com cobertura, troca de folga | Pest + Laravel Dusk (ou Playwright) |

CI com GitHub Actions rodando as duas suítes a cada push.

---

## 17. Plano de execução

> **Contexto de tempo:** a regra entra em vigor em meados de dezembro de 2026 e a segunda etapa (40h) vem ao longo de 2027. Lançar o diagnóstico **o quanto antes** captura a busca do momento; o produto completo pode vir em seguida.

### Fase 0 — Fundação
Monorepo, Laravel + Pest, Spring Boot + Timefold, docker-compose, CI, autenticação, empresas/unidades com isolamento testado.
✅ **Pronto quando:** dois usuários de empresas diferentes não enxergam nada um do outro, comprovado por teste.

### Fase 1 — Diagnóstico 5x2 público ⭐ (lançar já)
Página pública, cálculo, três cenários, captura de e-mail, SEO básico, aviso legal.
✅ **Pronto quando:** está no ar com domínio próprio e você mostrou para 5 donos de comércio.

### Fase 2 — Cadastros
Funcionários (com importação de planilha), competências, disponibilidade, horário de funcionamento, cobertura mínima, conjunto de regras padrão.
✅ **Pronto quando:** uma loja de 10 funcionários é cadastrada em menos de 5 minutos.

### Fase 3 — Motor de escalas ⭐
Modelagem Timefold, restrições *hard/medium/soft* com testes, API `/solve`, callbacks, grade se montando ao vivo via Reverb.
✅ **Pronto quando:** a escala de uma semana para 15 funcionários sai sem nenhuma violação *hard* em menos de 30 s, e o gestor assiste à grade se montando.

### Fase 4 — Editor, conformidade e publicação
Arrastar e soltar, validador PHP em tempo real, painel de violações, publicação com versão imutável.
✅ **Pronto quando:** mover um turno que quebra o descanso de 11h mostra o alerta na hora.

### Fase 5 — App do funcionário
PWA, login por link mágico, minha escala, notificações, exportar para agenda.
✅ **Pronto quando:** um funcionário recebe o link, abre no celular e vê a escala sem criar senha.
**→ Aqui o produto já pode ter os primeiros clientes reais.**

### Fase 6 — Faltas, coberturas e trocas ⭐
Registro de falta com atestado, sugestão de substitutos, convite e confirmação, troca de folga com validação.
✅ **Pronto quando:** uma falta é coberta em menos de 2 minutos do aviso à confirmação do substituto.

### Fase 7 — Documentos da mudança de jornada
Modelos revisados por advogado, PDF, hash, assinatura com trilha, painel de quem assinou.
✅ **Pronto quando:** 10 funcionários assinam o aditivo pelo celular e o gestor vê o status de cada um.

### Fase 8 — Painel ao vivo e plano de transição 42h → 40h
Quem está trabalhando agora, custo previsto, simulação das duas etapas.

### Fase 9 — Cobrança
Planos, período de teste, Pix e cartão, limites por plano.
✅ **Pronto quando:** um cliente consegue assinar e pagar sozinho.

### Fase 10 — Ponto: AFD, banco de horas e exportação para folha
Parser AFD, planejado × realizado, pendências, banco de horas, exportações.

### Fase 11 — Painel do contador
Multiempresa, convites, fechamento do mês por cliente, status da transição 5x2.

### Fase 12 — Férias e expansão
Planejamento de férias; estudo de viabilidade do REP-P (INPI + Portaria 671); integrações com sistemas de folha.

**Corte mínimo para vender:** Fases 0 a 6 + 9.

---

## 18. Métricas de produto

| Métrica | Por quê |
|---|---|
| Diagnósticos feitos → contas criadas | Eficiência da porta de entrada |
| Tempo até a primeira escala publicada | Ativação (meta: < 10 min) |
| % de escalas publicadas sem violação *hard* | Qualidade do motor |
| Funcionários ativos no app / funcionários cadastrados | Adoção real dentro da empresa |
| Faltas cobertas pelo sistema por mês | Valor no dia a dia (retenção) |
| Contadores ativos e empresas por contador | Força do canal |
| Conversão grátis → pago e cancelamentos | Saúde do negócio |

---

## 19. Riscos

| Risco | Mitigação |
|---|---|
| **Erro de regra trabalhista** gerar prejuízo ao cliente | Regras parametrizadas e versionadas, revisão jurídica e contábil, linguagem de "simulação/planejamento", termos de uso claros, `docs/regras-de-jornada.md` com fontes e data de revisão |
| Concorrentes grandes lançarem recursos de 5x2 | Velocidade, foco no pequeno negócio sem sistema, onboarding de 10 minutos, canal dos contadores |
| Solver lento ou com soluções ruins em casos reais | Tempo limite, testes com cenários reais, *warm start* a partir da escala anterior |
| Mudança da lei ou novas regras (12x36, convenções) | Rule sets versionados; acompanhar a regulamentação |
| Dados sensíveis (atestados) vazarem | Seção 12; armazenamento privado, acesso auditado |
| Escopo enorme | Seguir as fases; o corte mínimo para vender está definido |
| Dependência do WhatsApp (custo e modelos) | Começar com push + e-mail + botão de compartilhar |
| Restrições do seu contrato de trabalho | O produto não atende o ramo hoteleiro (cláusula de não concorrência); confira também cláusulas de propriedade intelectual sobre projetos pessoais |

---

## 20. Próximos passos imediatos

1. **Validar** com 3 a 5 donos de comércio e 1 ou 2 contadores: como estão se preparando para a 5x2? O diagnóstico ajudaria? Pagariam pela escala automática?
2. Definir o nome e registrar o domínio.
3. **Fase 1 no ar** (diagnóstico público) o quanto antes, para pegar a busca do momento.
4. Encontrar um advogado trabalhista e um contador para revisar as regras padrão e os modelos de documento.
5. Estudar o exemplo oficial de *employee scheduling* do Timefold antes da Fase 3.

---

*Este documento descreve um produto de planejamento e gestão. Não constitui orientação jurídica, trabalhista ou contábil. As regras de jornada devem ser validadas por profissionais habilitados e conforme a convenção coletiva de cada categoria.*

# Fase 2 — Cadastros (com a etapa de entrada E0)

> Plano aprovado em 12/12/2026. Cada etapa fecha com `composer test` verde e para para revisão.
> Critério de pronto da fase (docs/plano.md, seção 17): **uma loja de 10 funcionários é cadastrada em menos de 5 minutos.**

## Princípios desta fase

- **Simples de usar:** cada tela faz uma coisa, com o próximo passo sempre claro.
- **Tutoriais curtos só onde a tela é trabalhosa:** um cartão "Como funciona" com 2 a 4 passos,
  que a pessoa pode fechar e reabrir quando quiser. O estado fica salvo por usuário (vale em
  qualquer aparelho). Telas simples não ganham tutorial: excesso de ajuda também atrapalha.
  Telas com tutorial previsto: painel inicial, cobertura da unidade, importação de planilha e
  disponibilidade.

## Decisões

| Tema | Decisão |
|---|---|
| Modo escuro | Removido por enquanto; só o tema claro da marca |
| URLs | Em português: `/painel`, `/unidades`, `/configuracoes` (login e cadastro mantêm `/login` e `/register`) |
| Importação | Colar linhas do Excel/Google Planilhas ou enviar CSV (sem `.xlsx` por enquanto) |
| Salário por funcionário | Opcional |
| CPF | Não coletado na Fase 2 (só será necessário nos documentos da Fase 7; minimização LGPD) |
| Traduções | Arquivos gerados uma vez com o laravel-lang e mantidos no repositório |

## Etapas

### E0 · A entrada do produto
- Telas de login, cadastro, senha, verificação de e-mail, 2FA, configurações, validação e e-mails em pt-BR.
- Tema claro da marca no app e nas telas de login (a escala `zinc` do Flux passa a usar os tons quentes).
- Menu sem os links do starter kit, com a marca e em português.
- URLs em português.
- Painel inicial com lista de passos e o primeiro tutorial.

### F2-E1 · Modelo de pessoas
`employees` (nome, cargo, unidade, jornada contratual em minutos, salário mensal em centavos opcional,
admissão, ativo), `skills` e `employee_skills`. Escopo por empresa, policies (dono e gerente cadastram),
desativar em vez de apagar.

### F2-E2 · Tela de funcionários
Lista com busca e filtros, criar/editar em painel lateral, competências como etiquetas criadas ao digitar,
estados vazio, erro, carregando e sucesso.

### F2-E3 · Importação de planilha (com tutorial)
Colar do Excel/Google Planilhas ou enviar CSV → prévia com erro por linha → confirmar → importa em transação.
Modelo para baixar, aviso de duplicado (mesmo nome), limite de 500 linhas.

### F2-E4 · Horário e cobertura da unidade (com tutorial)
`coverage_needs` (dia, faixa, competência opcional, mínimo de pessoas). Reaproveita o modo rápido e a grade
do Diagnóstico 5x2 e mostra ao vivo "você precisa de pelo menos N pessoas; cadastrou M".

### F2-E5 · Disponibilidade e regras (com tutorial na disponibilidade)
Disponibilidade por funcionário ("não pode" / "prefere"). `rule_sets` versionado (vigência e fonte), com o
padrão do sistema vindo de `config/jornada.php`; a empresa vê "Regras em uso" só para leitura.

### F2-E6 · Lista de passos completa e prova do critério de pronto
Passos do painel marcados pelos cadastros, teste de ponta a ponta (conta → horário → cobertura → colar
10 funcionários → pronto para gerar) e teste manual cronometrado.

## Como ficou (implementado em 12/12/2026)

| Tela | URL | Tutorial |
|---|---|---|
| Equipe (lista, busca, filtros, painel lateral) | `/equipe` | não |
| Colar da planilha / CSV | `/equipe/importar` (modelo em `/equipe/modelo.csv`) | sim |
| Disponibilidade da pessoa | `/equipe/{id}/disponibilidade` | sim |
| Horário e cobertura da unidade | `/unidades/{id}/horario` | sim |
| Regras em uso (só leitura) | `/configuracoes/regras` | não |

Decisões tomadas durante a implementação:
- **Tempo em minutos desde 00:00** em `availabilities` e `coverage_needs` (em vez de `time`), como no
  diagnóstico (ADR 0004). Faixas que viram a madrugada continuam fora.
- **Competência na cobertura:** "em todo horário aberto, pelo menos N pessoas com X". Grava uma linha com
  `skill_id` por faixa, com `min_people` = menor valor entre N e o total da faixa. A contagem de pessoas
  usa só as linhas sem competência.
- **Disponibilidade:** períodos do mesmo dia não se sobrepõem (nem "não pode" com "prefere").
- **Importação:** linhas com erro não entram; nome repetido (na empresa ou na planilha) é pulado por
  padrão, com opção de importar mesmo assim; sem coluna de horas, usa a jornada semanal em vigor.
- **Regras:** `config/jornada.php` é a origem; `php artisan regras:publicar-padrao` cria uma nova versão
  em `rule_sets` só quando algo mudou. Versão publicada não é editada. Sem versão no banco, o sistema
  usa o config direto.
- **Editor de horário compartilhado:** o Diagnóstico 5x2 e a cobertura da unidade usam o mesmo trait
  (`App\Livewire\Concerns\EditsWeeklyCoverage`) e a mesma marcação
  (`livewire/partials/coverage-editor.blade.php`).
- O critério de pronto tem teste automático (`tests/Feature/Onboarding/ReadyForFirstScheduleTest.php`);
  falta o teste manual cronometrado.

## Fora da Fase 2
Serviço Java/Timefold (Fase 3), log de auditoria (Fase 4), convite do funcionário para o app (Fase 5).

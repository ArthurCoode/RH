# Fase 3 — Motor de escalas

> Implementada em 12/12/2026. Critério de pronto (docs/plano.md, seção 17): **a escala de uma semana para
> 15 funcionários sai sem nenhuma violação hard em menos de 30 s, e o gestor assiste à grade se montando.**
> Decisões técnicas: [ADR 0005](decisoes/0005-servico-de-escalas.md).

## Como fica para o gestor

| Tela | URL | O que faz |
|---|---|---|
| Escala | `/unidades/{id}/escala?semana=AAAA-MM-DD` | Escolhe a semana, gera, acompanha a grade se montando, vê onde faltou gente |
| Menu "Escala" | `/escala` | Abre a escala da primeira unidade |
| Painel | `/painel` | O passo 5 "Gere a primeira escala" agora funciona e fecha a configuração |

A tela tem tutorial (é a mais "chatinha"). Enquanto o gerador roda, mostra o tempo, se ainda há regra
quebrada e quanto falta cobrir, com o botão **Parar e usar a melhor**. No fim, mostra a grade pessoa × dia
(horário, horas e intervalo), o total da semana com hora extra, e a lista **Onde faltou gente** em
português ("Terça, das 17:00 às 19:00: faltou 1 pessoa com Caixa").

## Etapas

| Etapa | Conteúdo | Onde |
|---|---|---|
| F3-E1 | Serviço Java (sem framework), `/health`, `/solve`, `/solve/{id}/stop`, HMAC, JAR único | `solver/` |
| F3-E2 | Modelo pessoa-dia e restrições hard: indisponibilidade, jornada diária máxima, folgas da semana, descanso entre jornadas | `solver/.../constraints` |
| F3-E3 | Medium: cobertura mínima por faixa e competência. Soft: hora extra (dia e semana), horas do contrato sem uso, horário preferido | idem |
| F3-E4 | Laravel: `schedules`, `schedule_runs`, `shifts`; montagem do problema; cliente assinado; webhook assinado | `app/Domain/Scheduling` |
| F3-E5 | Tela de escala com a grade ao vivo, pendências e tutorial; passo 5 do painel | `app/Livewire/Schedules` |
| F3-E6 | Teste de qualidade/tempo (15 pessoas), contrato compartilhado, CI do Java, docker | `fixtures/`, `.github/`, `infra/` |

## Regras novas em `config/jornada.php` (publicadas como versão 2)

- `inter_shift_rest_minutes = 660` (CLT, art. 66).
- `breaks`: acima de 6h, 1h; acima de 4h, 15 min (CLT, art. 71). O intervalo fica dentro do turno e não
  conta como trabalho.
- `scheduling` (produto, não lei): passo de 30 min, durações testadas, 25 s de busca (antes 30; a folga garante os 30 s com envio e gravação), 5 s sem melhora.

## Como rodar localmente

```bash
# 1. Gere um segredo e coloque o MESMO valor no app/.env (SOLVER_SECRET=...) e no terminal do serviço
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"

# 2. Serviço de escalas (Java 21+)
cd solver
./mvnw -q package -DskipTests
SOLVER_SECRET=<segredo> java -Xmx512m -jar target/solver.jar     # ouve em 127.0.0.1:8095

# 3. App (outro terminal)
cd app && php artisan serve --port=8010
```

O serviço chama o app de volta em `APP_URL` (ou `SOLVER_CALLBACK_URL`). Com `php artisan serve --port=8010`,
use `APP_URL=http://127.0.0.1:8010` ou `SOLVER_CALLBACK_URL=http://127.0.0.1:8010`.

## Limitações conhecidas (próximas fases)

- O intervalo não é descontado da cobertura (a pessoa conta como presente no turno inteiro).
- Sem turnos que passam da meia-noite, sem rodízio de domingos e sem olhar a semana anterior
  (descanso de domingo para segunda entre semanas).
- Sem edição manual, travar turno ou publicar (Fase 4). Gerar de novo substitui a versão anterior.
- Funcionário ainda não vê a escala (Fase 5).

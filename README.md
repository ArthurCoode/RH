# RH na Mão

Gestão de jornada e pessoas para pequenos negócios brasileiros. A porta de entrada é a mudança da escala 6x1 para a 5x2 (EC 141/2026).

- **Plano completo do produto:** [`docs/plano.md`](docs/plano.md)
- **Decisões de arquitetura:** [`docs/decisoes/`](docs/decisoes)
- **Como rodar e desenvolver:** [`docs/desenvolvimento.md`](docs/desenvolvimento.md)
- **Regras de jornada (fontes e status de revisão):** [`docs/regras-de-jornada.md`](docs/regras-de-jornada.md)

## Estrutura

```
app/      Laravel 13 + Livewire 4 (produto)
solver/   Java 21 + Timefold (motor de escalas)
fixtures/ contrato JSON entre o app e o solver, lido pelos testes dos dois lados
infra/    docker-compose do ambiente local
docs/     plano, decisões e regras
```

## Status

| Fase | Situação |
|---|---|
| 0 — Fundação (Laravel, CI, empresas e isolamento) | feita |
| 1 — Diagnóstico 5x2 público | feita, falta domínio e deploy |
| 2 — Cadastros (equipe, planilha, disponibilidade, cobertura, regras) | feita |
| 3 — Motor de escalas ([`docs/fase-3.md`](docs/fase-3.md)) | feita |
| 4 — Editor, conformidade e publicação ([`docs/fase-4.md`](docs/fase-4.md)) | feita |
| 5 em diante | a fazer |

> Ferramenta de planejamento. Não é orientação jurídica, trabalhista ou contábil.

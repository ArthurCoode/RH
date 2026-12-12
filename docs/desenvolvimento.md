# Desenvolvimento

## Requisitos

- PHP 8.5 com `pdo_pgsql`
- Composer 2
- Node 22 ou mais novo
- Docker com Compose

## Primeira vez

```bash
# 1. Banco e e-mail locais (Postgres na porta 5452 e Mailpit na 8035)
docker compose -f infra/docker-compose.yml up -d

# 2. Aplicação
cd app
composer install
cp .env.example .env          # depois preencha DB_PASSWORD=rh_local_dev
php artisan key:generate
php artisan migrate
php artisan db:seed           # empresas e contas de demonstração (ver DatabaseSeeder)
npm install && npm run build
```

As portas fogem do padrão de propósito (5452, 1035 e 8035), para não colidir com outros projetos que já usam 5432, 1025 e 8025.

## Dia a dia

| O quê | Comando (dentro de `app/`) |
|---|---|
| Servidor, fila, logs e Vite juntos | `composer dev` |
| Só o servidor | `php artisan serve --port=8010` |
| Tudo o que o CI roda | `composer test` (Pint, Larastan nível 7 e Pest) |
| Só os testes | `php artisan test` |
| Corrigir a formatação | `composer lint` |
| E-mails enviados | http://localhost:8035 |

Os testes usam o banco `rh_na_mao_testing`, criado automaticamente pelo container na primeira subida (`infra/postgres/init`). O `RefreshDatabase` apaga e recria as tabelas desse banco. Nunca aponte os testes para outro banco.

## Contas de demonstração

As contas são definidas em `app/database/seeders/DatabaseSeeder.php`:
- **Padaria Demo:** um dono, um funcionário e duas unidades.
- **Mercado Demo:** outra empresa, para testar o isolamento.

## Convenções

- **Código de domínio** fica em `app/app/Domain/<Contexto>/`.
- **Todo modelo com `company_id`** usa a trait `BelongsToCompany` (ADR 0003).
- **Rotas logadas com dados de empresa** ficam no grupo com o middleware `company` em `routes/web.php`. Elas entram automaticamente no `TenantIsolationTest`. Rota nova com um parâmetro de modelo novo exige cadastrar esse modelo no `resourceFactories()` do teste.
- **Jobs com dados de empresa** recebem `companyId` e usam o middleware de job `WithCompanyContext`.
- **Tempo e dinheiro** ficam em minutos e centavos inteiros (ADR 0004).
- **Números da lei** ficam em `config/jornada.php`, nunca no código do cálculo.
- **Commits** seguem Conventional Commits.

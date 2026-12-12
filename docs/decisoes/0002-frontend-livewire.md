# ADR 0002 — Frontend com Livewire 4 e o starter kit oficial

- **Status:** aceita
- **Data:** 2026-12-11

## Contexto
O plano original citava Livewire 3. Em dezembro de 2026, a versão estável é o Livewire 4 (4.4.x). A alternativa era Inertia + Vue.

## Decisão
- **Livewire 4 + Alpine.js + Tailwind CSS 4**.
- Base: o starter kit oficial `laravel/livewire-starter-kit`, que já traz autenticação com Fortify e componentes Flux.
- O visual do Flux é adaptado aos tokens da marca (`resources/css/app.css`).

## Alternativas
- **Inertia + Vue:** dá mais controle no cliente, mas exige duas camadas (API e SPA) e mais código para telas de formulário. Isso não compensa num produto feito principalmente de formulários e painéis.

## Consequências
- Telas reativas sem escrever API.
- Interações muito ricas, como a grade com arrastar e soltar, viram componentes JavaScript isolados dentro do Livewire.

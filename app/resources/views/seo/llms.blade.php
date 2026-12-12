# RH na Mão

> Escala 5x2 automática para pequenos negócios brasileiros. O Diagnóstico 5x2, uma calculadora grátis, mostra quantos funcionários faltam na escala 5x2 e quanto custa resolver; o produto monta a escala, confere as regras de jornada, cobre faltas e mostra a escala no celular da equipe.

Conteúdo revisado em {{ $reviewedAt }}. Estimativas para planejamento; não é orientação jurídica, trabalhista ou contábil.

## Páginas

- [Diagnóstico 5x2 (calculadora da escala 5x2)]({{ route('diagnostic') }}): grátis, sem cadastro. Informe dias, horário, pessoas trabalhando ao mesmo tempo e tamanho da equipe.
- [Criar conta grátis]({{ route('register') }}): para gerar a escala pronta.

## A escala 5x2 em resumo

- Emenda Constitucional 141/2026: encerra a escala 6x1; cada funcionário passa a ter 2 folgas remuneradas por semana.
- Jornada semanal: de 44 horas para 42 horas na vigência (meados de dezembro de 2026) e depois para 40 horas, sem redução de salário.
- Convenção ou acordo coletivo pode prever regime compensatório diferente.

## Como calcular quantos funcionários a escala 5x2 exige

1. Para cada dia aberto, some as horas de cobertura (pessoas ao mesmo tempo × horas abertas).
2. Divida pela jornada diária (8h24 na etapa de 42 horas; 8h na de 40 horas) e arredonde para cima. Nunca menos que o número de pessoas do horário mais movimentado.
3. Some os dias da semana e divida por 5 (cada pessoa trabalha 5 dias), arredondando para cima.

Exemplo: aberto de segunda a sábado, das 8h às 18h, com 3 pessoas ao mesmo tempo, na etapa de 42 horas. São 30 horas de cobertura por dia; 30 ÷ 8,4 = 3,6, ou seja, 4 pessoas por dia. Na semana, 6 × 4 = 24 turnos; 24 ÷ 5 = 4,8, ou seja, pelo menos 5 funcionários.

## Recursos do produto

@foreach ($features as $feature)
- {{ $feature['title'] }}: {{ $feature['text'] }}
@endforeach

## Perguntas frequentes

@foreach ($faq as $item)
### {{ $item['q'] }}

{{ $item['a'] }}

@endforeach

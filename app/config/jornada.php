<?php

/*
|--------------------------------------------------------------------------
| Regras de jornada padrão (PROVISÓRIAS)
|--------------------------------------------------------------------------
|
| Fonte de verdade documental: docs/regras-de-jornada.md.
| Desde a Fase 2, estes valores são a ORIGEM do padrão do sistema na tabela
| versionada `rule_sets`: depois de mudar algo aqui, rode
| `php artisan regras:publicar-padrao` para criar uma nova versão.
|
| ⚠️ Nenhum valor abaixo foi revisado por advogado trabalhista ou contador.
|
*/

return [

    'source' => 'Padrão provisório RH na Mão — pendente de revisão jurídica e contábil',

    'reviewed_at' => null,

    // Etapas da EC 141/2026. Na 5x2: dias trabalhados × jornada diária = limite semanal.
    'stages' => [
        '42h' => [
            'weekly_max_minutes' => 2520,
            // 8h24 por dia: pressupõe acordo de compensação. Validar com advogado.
            'daily_normal_max_minutes' => 504,
        ],
        '40h' => [
            'weekly_max_minutes' => 2400,
            'daily_normal_max_minutes' => 480,
        ],
    ],

    // Etapa em vigor, usada no cadastro (cobertura, contagem de pessoas).
    'current_stage' => '42h',

    'work_days_per_week' => 5,

    // CLT, art. 59.
    'daily_overtime_max_minutes' => 120,

    // Constituição, art. 7º, XVI.
    'overtime_premium_percent' => 50,

    // CLT, art. 66: descanso mínimo entre o fim de uma jornada e o início da próxima.
    'inter_shift_rest_minutes' => 660,

    // CLT, art. 71: trabalho ACIMA de above_minutes exige break_minutes de intervalo
    // (acima de 6h: 1h; acima de 4h até 6h: 15 min). O intervalo não conta como trabalho.
    'breaks' => [
        ['above_minutes' => 360, 'break_minutes' => 60],
        ['above_minutes' => 240, 'break_minutes' => 15],
    ],

    // Escolhas do produto para o gerador de escalas (NÃO são regras da lei).
    'scheduling' => [
        // Um turno pode começar a cada 30 min, a partir da abertura ou do fechamento.
        'step_minutes' => 30,
        // Durações de trabalho testadas, além da jornada normal e da normal com extras.
        'work_lengths_minutes' => [240, 360, 420, 480],
        // Tempo máximo de busca e tempo sem melhora antes de parar.
        'spent_seconds' => 25, // busca; com envio e gravação, a escala sai em menos de 30 s
        'unimproved_seconds' => 5,
    ],

    'diagnostic' => [
        // Encargos sobre a folha (FGTS, férias + 1/3, 13º, INSS patronal quando houver).
        // Ordem de grandeza: ~30% no Simples Nacional (comércio), ~70% no Lucro Presumido/Real.
        'default_charges_percent' => 30,
    ],

];

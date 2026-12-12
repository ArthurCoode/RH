<?php

/*
|--------------------------------------------------------------------------
| Regras de jornada padrão (PROVISÓRIAS)
|--------------------------------------------------------------------------
|
| Fonte de verdade documental: docs/regras-de-jornada.md.
| Na Fase 2 estes valores migram para a tabela versionada `rule_sets`;
| até lá, ficam aqui para que nenhum número da lei fique escrito no código.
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

    'work_days_per_week' => 5,

    // CLT, art. 59.
    'daily_overtime_max_minutes' => 120,

    // Constituição, art. 7º, XVI.
    'overtime_premium_percent' => 50,

    'diagnostic' => [
        // Encargos sobre a folha (FGTS, férias + 1/3, 13º, INSS patronal quando houver).
        // Ordem de grandeza: ~30% no Simples Nacional (comércio), ~70% no Lucro Presumido/Real.
        'default_charges_percent' => 30,
    ],

];

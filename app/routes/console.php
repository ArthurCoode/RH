<?php

use App\Domain\Rules\PublishDefaultRuleSet;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('regras:publicar-padrao', function (PublishDefaultRuleSet $publish) {
    ['rule_set' => $ruleSet, 'created' => $created] = $publish->handle();

    $created
        ? $this->info("Padrão do sistema publicado: versão {$ruleSet->version}, vigente a partir de {$ruleSet->valid_from->format('d/m/Y')}.")
        : $this->comment("Nada mudou: o padrão do sistema continua na versão {$ruleSet->version}.");
})->purpose('Publica config/jornada.php como nova versão das regras padrão (rule_sets)');

<?php

namespace App\Domain\Onboarding;

use App\Domain\Companies\Models\Unit;

/**
 * Passos para a empresa chegar à primeira escala. Cada fase liga o seu passo
 * ("available") e passa a calcular se ele foi concluído ("done").
 *
 * Roda dentro do contexto da empresa ativa: as consultas já vêm filtradas.
 */
final class SetupChecklist
{
    /**
     * @return list<SetupStep>
     */
    public function steps(): array
    {
        $hasUnit = Unit::query()->exists();

        return [
            new SetupStep(
                title: 'Crie sua conta',
                description: 'Sua empresa já está no RH na Mão.',
                done: true,
                available: true,
            ),
            new SetupStep(
                title: 'Confira suas unidades',
                description: 'Cada loja ou filial tem sua própria escala. Já criamos a primeira para você.',
                done: $hasUnit,
                available: true,
                href: route('units.index'),
                action: 'Ver unidades',
            ),
            new SetupStep(
                title: 'Informe o horário e a cobertura',
                description: 'Quando a loja abre e quantas pessoas cada horário precisa.',
                done: false,
                available: false,
            ),
            new SetupStep(
                title: 'Cadastre sua equipe',
                description: 'Digite ou cole a lista direto da planilha.',
                done: false,
                available: false,
            ),
            new SetupStep(
                title: 'Gere a primeira escala',
                description: 'Pronta em segundos, com duas folgas para cada pessoa.',
                done: false,
                available: false,
            ),
        ];
    }
}

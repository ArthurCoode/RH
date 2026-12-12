<?php

namespace App\Domain\Onboarding;

use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Models\Shift;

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
        $units = Unit::query()->orderBy('name')->get(['id', 'name']);
        $unitsWithCoverage = CoverageNeed::query()->distinct()->pluck('unit_id')->all();
        $pendingUnit = $units->first(fn (Unit $unit) => ! in_array($unit->id, $unitsWithCoverage, true));
        $activeEmployees = Employee::query()->active()->count();
        $hasSchedule = Shift::query()->exists();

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
                done: $units->isNotEmpty(),
                available: true,
                href: route('units.index'),
                action: 'Ver unidades',
            ),
            new SetupStep(
                title: 'Informe o horário e a cobertura',
                description: $units->count() > 1 && $pendingUnit !== null
                    ? "Falta a unidade {$pendingUnit->name}: quando abre e quantas pessoas cada horário precisa."
                    : 'Quando a loja abre e quantas pessoas cada horário precisa.',
                done: $units->isNotEmpty() && $pendingUnit === null,
                available: $units->isNotEmpty(),
                href: ($pendingUnit ?? $units->first()) === null ? null : route('units.coverage', $pendingUnit ?? $units->first()),
                action: 'Informar horário',
            ),
            new SetupStep(
                title: 'Cadastre sua equipe',
                description: $activeEmployees > 0
                    ? "{$activeEmployees} ".($activeEmployees === 1 ? 'pessoa cadastrada' : 'pessoas cadastradas').'. Marque a disponibilidade de quem tem restrição de horário.'
                    : 'Digite ou cole a lista direto da planilha.',
                done: $activeEmployees > 0,
                available: true,
                href: $activeEmployees > 0 ? route('employees.index') : route('employees.import'),
                action: $activeEmployees > 0 ? 'Ver equipe' : 'Cadastrar equipe',
            ),
            new SetupStep(
                title: 'Gere a primeira escala',
                description: $hasSchedule
                    ? 'Sua primeira escala está pronta. Gere as próximas semanas quando quiser.'
                    : 'Pronta em segundos, com duas folgas para cada pessoa.',
                done: $hasSchedule,
                available: true,
                href: route('schedules.index'),
                action: $hasSchedule ? 'Ver escala' : 'Gerar escala',
            ),
        ];
    }

    /**
     * Tudo o que depende da empresa está feito; falta só o que ainda não existe.
     *
     * @param  list<SetupStep>  $steps
     */
    public static function isReady(array $steps): bool
    {
        foreach ($steps as $step) {
            if ($step->available && ! $step->done) {
                return false;
            }
        }

        return true;
    }
}

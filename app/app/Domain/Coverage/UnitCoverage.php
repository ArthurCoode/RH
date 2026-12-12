<?php

namespace App\Domain\Coverage;

use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Diagnostics\CoverageBand;
use App\Domain\Diagnostics\InvalidDiagnosticInput;
use Illuminate\Support\Facades\DB;

/**
 * Lê e grava a cobertura de uma unidade.
 *
 * As faixas gerais (sem competência) dizem quantas pessoas a unidade precisa.
 * Cada exigência de competência vira uma linha por faixa, com
 * min_people = menor valor entre a exigência e o total da faixa.
 */
final class UnitCoverage
{
    public const int MAX_SKILL_NEEDS = 5;

    /**
     * @return list<CoverageBand>
     */
    public function bands(Unit $unit): array
    {
        $needs = CoverageNeed::query()
            ->where('unit_id', $unit->id)
            ->whereNull('skill_id')
            ->orderBy('weekday')
            ->orderBy('start_minute')
            ->get();

        return array_values(array_map(fn (CoverageNeed $need) => $need->toBand(), $needs->all()));
    }

    /**
     * @return list<SkillNeed>
     */
    public function skillNeeds(Unit $unit): array
    {
        $needs = [];

        $rows = CoverageNeed::query()->where('unit_id', $unit->id)->whereNotNull('skill_id')->orderBy('skill_id')->get();

        foreach ($rows->groupBy('skill_id') as $skillId => $ofSkill) {
            $needs[] = new SkillNeed((int) $skillId, (int) $ofSkill->max('min_people'));
        }

        return $needs;
    }

    public function exists(Unit $unit): bool
    {
        return CoverageNeed::query()->where('unit_id', $unit->id)->exists();
    }

    /**
     * Substitui toda a cobertura da unidade.
     *
     * @param  list<CoverageBand>  $bands
     * @param  list<SkillNeed>  $skillNeeds
     *
     * @throws InvalidDiagnosticInput
     */
    public function save(Unit $unit, array $bands, array $skillNeeds = []): void
    {
        $this->assertValid($bands, $skillNeeds);

        DB::transaction(function () use ($unit, $bands, $skillNeeds): void {
            CoverageNeed::query()->where('unit_id', $unit->id)->delete();

            foreach ($bands as $band) {
                $this->insert($unit, $band, null, $band->minPeople);

                foreach ($skillNeeds as $need) {
                    $this->insert($unit, $band, $need->skillId, min($need->people, $band->minPeople));
                }
            }
        });
    }

    private function insert(Unit $unit, CoverageBand $band, ?int $skillId, int $people): void
    {
        CoverageNeed::query()->create([
            'unit_id' => $unit->id,
            'weekday' => $band->weekday,
            'start_minute' => $band->startMinute,
            'end_minute' => $band->endMinute,
            'skill_id' => $skillId,
            'min_people' => $people,
        ]);
    }

    /**
     * @param  list<CoverageBand>  $bands
     * @param  list<SkillNeed>  $skillNeeds
     */
    private function assertValid(array $bands, array $skillNeeds): void
    {
        if ($bands === []) {
            throw new InvalidDiagnosticInput('Marque pelo menos um dia em que a unidade abre.');
        }

        CoverageBand::assertNoOverlaps($bands);

        if (count($skillNeeds) > self::MAX_SKILL_NEEDS) {
            throw new InvalidDiagnosticInput('Informe no máximo '.self::MAX_SKILL_NEEDS.' competências obrigatórias.');
        }

        $skillIds = array_map(fn (SkillNeed $need) => $need->skillId, $skillNeeds);

        if (count($skillIds) !== count(array_unique($skillIds))) {
            throw new InvalidDiagnosticInput('Cada competência só pode aparecer uma vez.');
        }

        foreach ($skillNeeds as $need) {
            if ($need->people < 1 || $need->people > CoverageBand::MAX_PEOPLE) {
                throw new InvalidDiagnosticInput('Cada competência obrigatória precisa de 1 a '.CoverageBand::MAX_PEOPLE.' pessoas.');
            }
        }
    }
}

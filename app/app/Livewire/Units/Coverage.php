<?php

namespace App\Livewire\Units;

use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\SkillNeed;
use App\Domain\Coverage\UnitCoverage;
use App\Domain\Diagnostics\DiagnosticCalculator;
use App\Domain\Diagnostics\InvalidDiagnosticInput;
use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Domain\Rules\CurrentRuleSet;
use App\Livewire\Concerns\EditsWeeklyCoverage;
use App\Support\BrazilianFormat;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Horário e cobertura da unidade: o mesmo editor do Diagnóstico 5x2, agora
 * salvo em coverage_needs, com a conta ao vivo de quantas pessoas a 5x2 exige.
 */
#[Title('Horário e cobertura')]
class Coverage extends Component
{
    use EditsWeeklyCoverage;

    public Unit $unit;

    /** @var array<int|string, mixed> [{skill: string, people: string}] */
    public array $skillNeeds = [];

    public function mount(Unit $unit, UnitCoverage $coverage): void
    {
        $this->authorize('view', $unit);

        $this->unit = $unit;
        $this->week = $this->defaultWeek();
        $this->fillFromBands($coverage->bands($unit));

        $names = Skill::query()->pluck('name', 'id');

        $this->skillNeeds = array_map(fn (SkillNeed $need) => [
            'skill' => (string) ($names[$need->skillId] ?? ''),
            'people' => (string) $need->people,
        ], $coverage->skillNeeds($unit));
    }

    /**
     * @return array{required: int|null, registered: int, error: string|null, skills: list<array{name: string, people: int, available: int}>, weeklyMinutes: int, weeklyMax: int, workDays: int, atOnce: int|null}
     */
    #[Computed]
    public function summary(): array
    {
        $registered = Employee::query()->active()->where('unit_id', $this->unit->id)->count();

        $parameters = app(CurrentRuleSet::class)->for($this->unit->company_id)->parameters();
        $weeklyMinutes = 0;
        $atOnce = null;

        try {
            $bands = $this->coverageBands();
            $required = (new DiagnosticCalculator)->requiredEmployees($bands, $parameters);
            $weeklyMinutes = array_sum(array_map(fn ($band) => $band->personMinutes(), $bands));
            $atOnce = $this->mode === self::MODE_SIMPLE && $bands !== [] ? $bands[0]->minPeople : null;
            $error = null;
        } catch (InvalidDiagnosticInput $e) {
            $required = null;
            $error = $e->getMessage();
        }

        $skills = [];

        foreach ($this->normalizedSkillNeeds() as $need) {
            if ($need['skill'] === '') {
                continue;
            }

            $skills[] = [
                'name' => Skill::normalizeName($need['skill']),
                'people' => max(1, (int) $need['people']),
                'available' => Employee::query()->active()->where('unit_id', $this->unit->id)
                    ->whereHas('skills', fn ($query) => $query->whereRaw('lower(name) = ?', [mb_strtolower(Skill::normalizeName($need['skill']))]))
                    ->count(),
            ];
        }

        return [
            'required' => $required,
            'registered' => $registered,
            'error' => $error,
            'skills' => $skills,
            'weeklyMinutes' => $weeklyMinutes,
            'weeklyMax' => $parameters->weeklyMaxMinutes,
            'workDays' => $parameters->workDaysPerWeek,
            'atOnce' => $atOnce,
        ];
    }

    /**
     * @return Collection<int, string>
     */
    #[Computed]
    public function skillOptions(): Collection
    {
        return Skill::query()->orderBy('name')->pluck('name');
    }

    public function addSkillNeed(): void
    {
        $needs = $this->normalizedSkillNeeds();

        if (count($needs) < UnitCoverage::MAX_SKILL_NEEDS) {
            $needs[] = ['skill' => '', 'people' => '1'];
        }

        $this->skillNeeds = $needs;
    }

    public function removeSkillNeed(int $index): void
    {
        $needs = $this->normalizedSkillNeeds();
        unset($needs[$index]);
        $this->skillNeeds = array_values($needs);
    }

    public function save(UnitCoverage $coverage): void
    {
        $this->authorize('update', $this->unit);
        $this->resetErrorBag();

        try {
            $bands = $this->coverageBands();
            $needs = [];

            foreach ($this->normalizedSkillNeeds() as $need) {
                if (trim($need['skill']) === '') {
                    continue;
                }

                $people = filter_var($need['people'], FILTER_VALIDATE_INT);

                if ($people === false) {
                    throw new InvalidDiagnosticInput('Informe quantas pessoas precisam de cada competência.');
                }

                if (mb_strlen(Skill::normalizeName($need['skill'])) > Skill::MAX_LENGTH) {
                    throw new InvalidDiagnosticInput('Cada competência pode ter até '.Skill::MAX_LENGTH.' caracteres.');
                }

                $needs[] = new SkillNeed(Skill::findOrCreateByName($need['skill'])->id, $people);
            }

            $coverage->save($this->unit, $bands, $needs);
        } catch (InvalidDiagnosticInput $e) {
            $this->addError('coverage', $e->getMessage());

            return;
        }

        unset($this->summary, $this->skillOptions);

        Flux::toast(variant: 'success', text: 'Horário e cobertura salvos.');
    }

    public function render(): View
    {
        $this->normalizeCoverageState();
        $this->skillNeeds = $this->normalizedSkillNeeds();

        $parameters = app(CurrentRuleSet::class)->for($this->unit->company_id)->parameters();
        $team = Employee::query()->active()->where('unit_id', $this->unit->id)->count();

        return view('livewire.units.coverage', [
            'weekdays' => Weekday::cases(),
            'dailyLimit' => BrazilianFormat::duration($parameters->dailyNormalMaxMinutes),
            // A explicação da conta fica no cartão "Tamanho da equipe"; aqui, só o aviso.
            'peopleHelp' => ['explanation' => null, 'warning' => $this->peopleAtOnceHelp($parameters, $team)['warning']],
        ]);
    }

    /**
     * @return list<array{skill: string, people: string}>
     */
    private function normalizedSkillNeeds(): array
    {
        $needs = [];

        foreach (array_slice(array_values($this->skillNeeds), 0, UnitCoverage::MAX_SKILL_NEEDS) as $need) {
            $needs[] = [
                'skill' => $this->scalarString($need, 'skill'),
                'people' => $this->scalarString($need, 'people'),
            ];
        }

        return $needs;
    }
}

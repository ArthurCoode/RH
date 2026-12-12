<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Enums\MembershipRole;
use App\Domain\Companies\Models\Unit;
use App\Domain\Coverage\Models\CoverageNeed;
use App\Domain\Coverage\UnitCoverage;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Livewire\Tutorial;
use App\Livewire\Units\Coverage;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->company = app(RegisterCompanyOwner::class)->handle($this->owner, 'Padaria');
    $this->unit = Unit::withoutGlobalScopes()->where('company_id', $this->company->id)->firstOrFail();

    $this->actingAs($this->owner)
        ->get(route('units.coverage', $this->unit))
        ->assertOk()
        ->assertSeeLivewire(Tutorial::class);
});

it('saves the quick mode as one band per open day and reloads it the same way', function () {
    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->assertSet('mode', Coverage::MODE_SIMPLE)
        ->set('opensAt', '07:00')
        ->set('closesAt', '19:00')
        ->set('peopleAtOnce', '2')
        ->call('save')
        ->assertHasNoErrors();

    $needs = CoverageNeed::query()->orderBy('weekday')->get();

    expect($needs)->toHaveCount(6) // segunda a sábado, o padrão
        ->and($needs->first()?->start_minute)->toBe(420)
        ->and($needs->first()?->end_minute)->toBe(1140)
        ->and($needs->first()?->min_people)->toBe(2);

    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->assertSet('mode', Coverage::MODE_SIMPLE)
        ->assertSet('opensAt', '07:00')
        ->assertSet('peopleAtOnce', '2')
        ->assertSet('openDays', [1, 2, 3, 4, 5, 6]);
});

it('reopens the detailed grid when the days differ', function () {
    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->call('useDetailedMode')
        ->call('addBand', 1)
        ->set('week.1.bands.0.end', '12:00')
        ->set('week.1.bands.1.start', '12:00')
        ->set('week.1.bands.1.end', '18:00')
        ->set('week.1.bands.1.people', '4')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->assertSet('mode', Coverage::MODE_DETAILED)
        ->assertSet('week.1.bands.1.people', '4');
});

it('shows live how many people the 5x2 needs against the active team', function () {
    Employee::factory()->for($this->unit)->count(2)->create();
    Employee::factory()->for($this->unit)->inactive()->create();

    // 6 dias × 10 h × 3 pessoas: 4 pessoas por dia; 24 pessoas-dia / 5 = 5 pessoas.
    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->set('opensAt', '08:00')
        ->set('closesAt', '18:00')
        ->set('peopleAtOnce', '3')
        ->assertSee('Para ter 3 pessoas na loja ao mesmo tempo, a equipe precisa de pelo menos')
        ->assertSeeHtml('>5</strong>')
        ->assertSee('A loja aberta soma 180 h de trabalho por semana')
        ->assertSee('Esse número não precisa mudar.')
        ->assertSee('2 pessoas ativas cadastradas')
        ->assertSee('Faltam 3 pessoas');
});

it('stores a required skill for every band, capped at the band size', function () {
    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->set('peopleAtOnce', '2')
        ->call('addSkillNeed')
        ->set('skillNeeds.0.skill', 'caixa')
        ->set('skillNeeds.0.people', '3')
        ->call('save')
        ->assertHasNoErrors();

    $caixa = Skill::query()->sole();
    $skillRows = CoverageNeed::query()->where('skill_id', $caixa->id)->get();

    expect($caixa->name)->toBe('Caixa')
        ->and($skillRows)->toHaveCount(6)
        ->and($skillRows->pluck('min_people')->unique()->all())->toBe([2]);

    $needs = app(UnitCoverage::class)->skillNeeds($this->unit);
    expect($needs[0]->skillId)->toBe($caixa->id);
});

it('explains invalid hours instead of saving', function () {
    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->set('closesAt', '06:00')
        ->call('save')
        ->assertHasErrors('coverage');

    expect(CoverageNeed::query()->count())->toBe(0);
});

it('lets employees see but not change the coverage', function () {
    $employee = User::factory()->memberOf($this->company, MembershipRole::Employee)->create();
    $this->actingAs($employee)->get(route('units.coverage', $this->unit))->assertOk();

    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->call('save')
        ->assertForbidden();
});

it('keeps people at once and team size apart, live', function () {
    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->set('openDays', [1, 2, 3, 4, 5, 6])
        ->set('opensAt', '07:00')
        ->set('closesAt', '19:00')
        ->set('peopleAtOnce', '3')
        ->assertSee('Não é o total da equipe.')
        ->assertSee('Tamanho da equipe')
        ->assertSee('Para ter 3 pessoas na loja ao mesmo tempo, a equipe precisa de pelo menos')
        ->assertSeeHtml('>6</strong>');
});

it('warns when the number looks like the whole team instead of people at once', function () {
    Employee::factory()->count(4)->for($this->unit)->create();

    Livewire::test(Coverage::class, ['unit' => $this->unit])
        ->set('peopleAtOnce', '2')
        ->assertDontSee('não o total da equipe (4)')
        ->set('peopleAtOnce', '4')
        ->assertSee('Esse número é de pessoas trabalhando juntas, não o total da equipe (4). Confira se é isso mesmo.');
});

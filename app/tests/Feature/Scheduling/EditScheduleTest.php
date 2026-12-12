<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use App\Domain\Scheduling\Actions\PublishSchedule;
use App\Domain\Scheduling\Editing\BreakCalculator;
use App\Domain\Scheduling\Editing\ShiftChange;
use App\Domain\Scheduling\Editing\ShiftEditor;
use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Enums\ScheduleStatus;
use App\Domain\Scheduling\Enums\ShiftSource;
use App\Domain\Scheduling\Models\Schedule;
use App\Domain\Scheduling\Models\ScheduleVersion;
use App\Domain\Scheduling\Models\Shift;
use App\Domain\Scheduling\ScheduleActionRefused;
use App\Livewire\Schedules\Show;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * F4-E2 a E5: editar à mão, arrastar, desfazer, travar, conferir e publicar.
 * Semana de 14/12 (segunda). Cobertura: segunda a sábado, 07:00–19:00, 2 pessoas, 1 caixa.
 */
beforeEach(function () {
    Carbon::setTestNow('2026-12-10 09:00:00');
    configureSolver();
    $this->setup = companyReadyToSchedule(4);
    $this->unit = $this->setup['unit'];
    [$this->ana, $this->bia] = $this->setup['employees']->all();
    $this->ana->update(['name' => 'Ana']);
    $this->bia->update(['name' => 'Bia']);
    $this->week = CarbonImmutable::parse('2026-12-14');
    $this->actingAs($this->setup['owner']);
});

function weekShift(Employee $employee, int $weekday): ?Shift
{
    return Shift::query()->where('employee_id', $employee->id)->whereDate('date', CarbonImmutable::parse('2026-12-14')->addDays($weekday - 1)->toDateString())->first();
}

function putShift(Unit $unit, Employee $employee, int $weekday, int $start, int $end): void
{
    app(ShiftEditor::class)->apply($unit, CarbonImmutable::parse('2026-12-14'), ShiftChange::save($employee->id, $weekday, $start, $end));
}

it('computes the mandatory break from the rules for a typed shift', function () {
    $breaks = BreakCalculator::for(app(CurrentRuleSet::class)->for($this->setup['company']->id));

    expect($breaks->breakForSpan(540))->toBe(60)  // 09:00 de turno: 8 h + 1 h
        ->and($breaks->breakForSpan(300))->toBe(15) // 05:00: 4 h 45 + 15 min
        ->and($breaks->breakForSpan(240))->toBe(0);
});

it('warns before saving when a new shift breaks the 11 h rest, then saves it locked', function () {
    putShift($this->unit, $this->ana, 1, 780, 1320); // segunda 13:00–22:00

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->call('edit', $this->ana->id, 2)
        ->assertSet('editorOpen', true)
        ->assertSet('formEmployee', (string) $this->ana->id)
        ->set('formStart', '07:00')
        ->set('formEnd', '15:00')
        ->assertSee('Isso quebra regra obrigatória')
        ->assertSee('Ana sai às 22:00 de segunda e entraria às 07:00 de terça: são 9 h de descanso, o mínimo é 11 h.')
        ->assertSee('Salvar mesmo assim')
        ->set('formStart', '09:00')
        ->set('formEnd', '17:00')
        ->assertDontSee('Isso quebra regra obrigatória')
        ->assertSee('Nenhuma regra obrigatória quebrada.')
        ->assertSee('7 h de trabalho + 1 h de intervalo')
        ->set('formStart', '07:00')
        ->call('saveShift')
        ->assertSet('editorOpen', false)
        ->assertSee('Essa mudança quebra regra obrigatória')
        ->assertSee('Desfazer');

    $shift = weekShift($this->ana, 2);
    expect($shift->start_minute)->toBe(420)
        ->and($shift->end_minute)->toBe(1020)
        ->and($shift->break_minutes)->toBe(60)
        ->and($shift->source)->toBe(ShiftSource::Manual)
        ->and($shift->pinned)->toBeTrue();
});

it('shows the alert right away when a dragged shift breaks the rest, and undoes it', function () {
    putShift($this->unit, $this->ana, 1, 780, 1320);
    putShift($this->unit, $this->bia, 2, 420, 900);

    $page = Livewire::test(Show::class, ['unit' => $this->unit]);

    expect($page->instance()->riskyTargets(app(ShiftEditor::class), $this->bia->id, 2))
        ->toContain($this->ana->id.'-2')
        ->not->toContain($this->bia->id.'-3');

    $page->call('move', $this->bia->id, 2, $this->ana->id, 2)
        ->assertSee('Essa mudança quebra regra obrigatória')
        ->assertSee('Ana sai às 22:00 de segunda e entraria às 07:00 de terça');

    expect(weekShift($this->ana, 2)?->start_minute)->toBe(420)
        ->and(weekShift($this->bia, 2))->toBeNull();

    $page->call('undoLast')->assertDontSee('Essa mudança quebra regra obrigatória');

    expect(weekShift($this->bia, 2)?->start_minute)->toBe(420)
        ->and(weekShift($this->ana, 2))->toBeNull();
});

it('swaps two shifts when one is dropped on the other', function () {
    putShift($this->unit, $this->ana, 3, 420, 900);
    putShift($this->unit, $this->bia, 3, 600, 1140);

    Livewire::test(Show::class, ['unit' => $this->unit])->call('move', $this->ana->id, 3, $this->bia->id, 3);

    expect(weekShift($this->ana, 3)->start_minute)->toBe(600)
        ->and(weekShift($this->bia, 3)->start_minute)->toBe(420);
});

it('turns a shift into a day off', function () {
    putShift($this->unit, $this->ana, 4, 420, 900);

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->call('edit', $this->ana->id, 4)
        ->call('removeShift')
        ->assertSee('Agora é folga.');

    expect(weekShift($this->ana, 4))->toBeNull();
});

it('refuses impossible changes with a clear message', function () {
    $editor = app(ShiftEditor::class);

    expect(fn () => $editor->apply($this->unit, $this->week, ShiftChange::save($this->ana->id, 1, 900, 600)))
        ->toThrow(ScheduleActionRefused::class, 'O fim precisa ser depois do início')
        ->and(fn () => $editor->apply($this->unit, $this->week, ShiftChange::save($this->ana->id, 1, 600, 615)))
        ->toThrow(ScheduleActionRefused::class, 'pelo menos 30 min')
        ->and(fn () => $editor->apply($this->unit, $this->week, ShiftChange::remove($this->ana->id, 1)))
        ->toThrow(ScheduleActionRefused::class, 'Esse dia já é folga.');

    $this->ana->forceFill(['active' => false])->save();
    expect(fn () => $editor->apply($this->unit, $this->week, ShiftChange::save($this->ana->id, 1, 420, 900)))
        ->toThrow(ScheduleActionRefused::class, 'Escolha uma pessoa ativa desta unidade.');
});

it('does not edit while the schedule is being generated', function () {
    putShift($this->unit, $this->ana, 1, 420, 900);
    $schedule = Schedule::query()->firstOrFail();
    $schedule->runs()->create(['public_id' => (string) Str::uuid(), 'status' => RunStatus::Running, 'started_at' => now()]);

    expect(fn () => putShift($this->unit, $this->bia, 1, 420, 900))
        ->toThrow(ScheduleActionRefused::class, 'Espere terminar para editar.');
});

it('cannot touch people from another company', function () {
    $intruder = User::factory()->create();
    $other = app(RegisterCompanyOwner::class)->handle($intruder, 'Outra loja');
    $stranger = app(CurrentCompany::class)->runAs($other, fn () => Employee::factory()->for(Unit::query()->firstOrFail())->create());
    app(CurrentCompany::class)->set($this->setup['company']);
    putShift($this->unit, $this->ana, 1, 420, 900);

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->call('move', $this->ana->id, 1, $stranger->id, 1)
        ->assertHasErrors('board');

    expect(weekShift($this->ana, 1))->not->toBeNull()
        ->and(Shift::withoutGlobalScopes()->where('employee_id', $stranger->id)->exists())->toBeFalse();
});

it('only publishes without broken mandatory rules, and freezes the version', function () {
    putShift($this->unit, $this->ana, 1, 780, 1320);
    putShift($this->unit, $this->ana, 2, 420, 900); // 9 h de descanso

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->assertSee('Para publicar, corrija as regras obrigatórias quebradas')
        ->call('publish')
        ->assertHasErrors('publish');

    expect(ScheduleVersion::query()->count())->toBe(0);

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->call('edit', $this->ana->id, 2)
        ->set('formStart', '09:00')
        ->set('formEnd', '17:00')
        ->call('saveShift')
        ->call('publish')
        ->assertHasNoErrors()
        ->assertSee('Publicada · versão 1')
        ->assertSee('Versão 1 · valendo');

    $schedule = Schedule::query()->firstOrFail();
    $version = ScheduleVersion::query()->firstOrFail();

    expect($schedule->status)->toBe(ScheduleStatus::Published)
        ->and($version->published_by)->toBe($this->setup['owner']->id)
        ->and($version->shifts)->toHaveCount(2)
        ->and($version->shifts[0])->toMatchArray(['employeeName' => 'Ana', 'date' => '2026-12-14', 'start' => 780, 'end' => 1320])
        ->and($version->content_hash)->toBe(PublishSchedule::hash($schedule, $version->rule_set_id, $version->shifts))
        ->and(fn () => $version->update(['number' => 9]))->toThrow(LogicException::class)
        ->and(fn () => $version->delete())->toThrow(LogicException::class);

    // Mexer depois de publicar: volta a rascunho, a versão 1 continua valendo.
    putShift($this->unit, $this->bia, 3, 420, 900);

    expect($schedule->fresh()->status)->toBe(ScheduleStatus::Draft)
        ->and(ScheduleVersion::query()->count())->toBe(1);

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->assertSee('Rascunho · a versão 1 publicada continua valendo')
        ->call('publish')
        ->assertSee('Publicada · versão 2');
});

it('refuses to publish an empty or already published schedule', function () {
    $schedule = Schedule::query()->create(['unit_id' => $this->unit->id, 'week_start' => '2026-12-14', 'status' => 'draft']);

    expect(fn () => app(PublishSchedule::class)->handle($schedule, null))->toThrow(ScheduleActionRefused::class, 'A escala está vazia.');

    putShift($this->unit, $this->ana, 1, 420, 900);
    app(PublishSchedule::class)->handle($schedule, null);

    expect(fn () => app(PublishSchedule::class)->handle($schedule->fresh(), null))->toThrow(ScheduleActionRefused::class, 'já está publicada');
});

it('keeps locked adjustments when generating again, and can unlock them', function () {
    putShift($this->unit, $this->ana, 1, 600, 1140);

    $page = Livewire::test(Show::class, ['unit' => $this->unit])
        ->assertSee('1 ajuste travado')
        ->assertSee('Gerar de novo mantendo ajustes');

    $page->call('unpinAll')->assertDontSee('1 ajuste travado')->assertSee('Gerar de novo');

    expect(weekShift($this->ana, 1)->pinned)->toBeFalse();
});

it('builds the schedule by hand from an empty week', function () {
    Livewire::test(Show::class, ['unit' => $this->unit])
        ->assertSee('Se preferir, toque numa célula da grade para montar à mão.')
        ->call('edit', $this->bia->id, 6)
        ->assertSet('formStart', '07:00')
        ->assertSet('formEnd', '16:24')
        ->call('saveShift')
        ->assertSee('Turno salvo.');

    expect(Schedule::query()->firstOrFail()->status)->toBe(ScheduleStatus::Draft)
        ->and(weekShift($this->bia, 6)->end_minute)->toBe(984);
});

it('points each panel item at the cell it is about', function () {
    putShift($this->unit, $this->ana, 1, 780, 1320);
    putShift($this->unit, $this->ana, 2, 420, 900);

    Livewire::test(Show::class, ['unit' => $this->unit])
        ->assertSeeHtml("highlight('cell-{$this->ana->id}-2')")
        ->assertSeeHtml("highlight('day-3')")
        ->assertSeeHtml('id="cell-'.$this->ana->id.'-2"');
});

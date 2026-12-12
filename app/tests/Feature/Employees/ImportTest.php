<?php

use App\Domain\Companies\Actions\RegisterCompanyOwner;
use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Livewire\Employees\Import;
use App\Livewire\Tutorial;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->company = app(RegisterCompanyOwner::class)->handle($this->owner, 'Mercadinho');
    $this->unit = Unit::withoutGlobalScopes()->where('company_id', $this->company->id)->firstOrFail();

    $this->actingAs($this->owner)->get(route('employees.import'))->assertOk()->assertSeeLivewire(Tutorial::class);
});

it('imports the valid rows and shows what is wrong in the others', function () {
    $pasted = "Nome\tCargo\tHoras\tCompetências\n"
        ."Ana Souza\tAtendente\t42\tCaixa, Abertura\n"
        ."B\tRepositor\t42\t\n"                // nome curto demais
        ."Carla Dias\tCaixa\t99\tCaixa\n"     // horas acima do limite
        ."Diego Lima\t\t\t\n";                  // sem horas: usa o padrão

    $component = Livewire::test(Import::class)
        ->set('text', $pasted)
        ->call('showPreview')
        ->assertSet('step', Import::STEP_PREVIEW)
        ->assertSee('Informe o nome (pelo menos 2 letras).')
        ->assertSee('As horas por semana devem ficar entre 1 e 44.')
        ->assertSee('(padrão)')
        ->assertSee('Importar 2 pessoas');

    $component->call('import')->assertRedirect(route('employees.index'));

    expect(Employee::query()->orderBy('name')->pluck('name')->all())->toBe(['Ana Souza', 'Diego Lima'])
        ->and(Employee::query()->where('name', 'Diego Lima')->value('contract_weekly_minutes'))->toBe(2520)
        ->and(Skill::query()->orderBy('name')->pluck('name')->all())->toBe(['Abertura', 'Caixa']);
});

it('warns about repeated names and skips them unless told otherwise', function () {
    Employee::factory()->for($this->unit)->create(['name' => 'Ana Souza']);

    Livewire::test(Import::class)
        ->set('text', "ana souza\nBruno\nBruno\n")
        ->call('showPreview')
        ->assertSee('Já está na equipe')
        ->assertSee('Repetido na planilha')
        ->assertSee('Importar 1 pessoa')
        ->set('skipDuplicates', false)
        ->assertSee('Importar 3 pessoas');
});

it('imports a CSV file sent by upload', function () {
    $file = UploadedFile::fake()->createWithContent('equipe.csv', "Nome;Cargo;Horas por semana\nAna;Atendente;40\nBruno;Padeiro;42\n");

    Livewire::test(Import::class)
        ->set('file', $file)
        ->assertSet('step', Import::STEP_PREVIEW)
        ->call('import');

    expect(Employee::query()->count())->toBe(2);
});

it('asks for something to import and enforces the row limit', function () {
    Livewire::test(Import::class)
        ->call('showPreview')
        ->assertHasErrors('text')
        ->set('text', implode("\n", array_map(fn ($i) => "Pessoa {$i}", range(1, 501))))
        ->call('showPreview')
        ->assertSee('o limite é 500 por vez');

    expect(Employee::query()->count())->toBe(0);
});

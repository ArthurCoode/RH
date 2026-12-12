<?php

namespace App\Livewire\Employees;

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Actions\SaveEmployee;
use App\Domain\Employees\EmployeeDraft;
use App\Domain\Employees\InvalidEmployeeData;
use App\Domain\Employees\Models\Employee;
use App\Domain\Employees\Models\Skill;
use App\Support\BrazilianFormat;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Equipe: lista com busca e filtros; criar e editar num painel lateral.
 * Tudo filtrado pela empresa ativa (CompanyScope).
 */
#[Title('Equipe')]
class Index extends Component
{
    public const string STATUS_ACTIVE = 'ativos';

    public const string STATUS_INACTIVE = 'inativos';

    #[Url(as: 'busca', except: '')]
    public string $search = '';

    #[Url(as: 'situacao', except: self::STATUS_ACTIVE)]
    public string $status = self::STATUS_ACTIVE;

    #[Url(as: 'unidade', except: '')]
    public string $unitFilter = '';

    #[Url(as: 'competencia', except: '')]
    public string $skillFilter = '';

    /** Funcionário em edição; null = criando. */
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $roleTitle = '';

    public string $unitId = '';

    public string $weeklyHours = '';

    public string $salary = '';

    public string $hiredOn = '';

    /** @var array<int|string, mixed> Competências do formulário (texto; relido em normalizedSkills()). */
    public array $skills = [];

    public string $skillInput = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Employee::class);
    }

    /**
     * @return Collection<int, Employee>
     */
    #[Computed]
    public function employees(): Collection
    {
        $search = trim($this->search);

        return Employee::query()
            ->with(['skills', 'unit'])
            ->when($this->status !== 'todos', fn ($query) => $query->where('active', $this->status !== self::STATUS_INACTIVE))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'ilike', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('role_title', 'ilike', '%'.addcslashes($search, '%_\\').'%')))
            ->when(ctype_digit($this->unitFilter), fn ($query) => $query->where('unit_id', (int) $this->unitFilter))
            ->when(ctype_digit($this->skillFilter), fn ($query) => $query->whereHas('skills', fn ($skills) => $skills->whereKey((int) $this->skillFilter)))
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function totalCount(): int
    {
        return Employee::query()->count();
    }

    /**
     * @return Collection<int, Unit>
     */
    #[Computed]
    public function units(): Collection
    {
        return Unit::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Skill>
     */
    #[Computed]
    public function skillOptions(): Collection
    {
        return Skill::query()->orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('create', Employee::class);

        $this->resetForm();
        $this->unitId = (string) ($this->units()->first()->id ?? '');
        $this->weeklyHours = (string) intdiv((int) config('jornada.stages.'.config('jornada.current_stage').'.weekly_max_minutes'), 60);

        Flux::modal('employee-form')->show();
    }

    public function edit(int $id): void
    {
        $employee = Employee::query()->with('skills')->findOrFail($id);
        $this->authorize('update', $employee);

        $this->resetForm();
        $this->editingId = $employee->id;
        $this->name = $employee->name;
        $this->roleTitle = $employee->role_title ?? '';
        $this->unitId = (string) $employee->unit_id;
        $this->weeklyHours = $this->hoursInput($employee->contract_weekly_minutes);
        $this->salary = $employee->monthly_salary_cents === null ? '' : number_format($employee->monthly_salary_cents / 100, 2, ',', '.');
        $this->hiredOn = $employee->hired_on?->toDateString() ?? '';
        $this->skills = $employee->skills->pluck('name')->values()->all();

        Flux::modal('employee-form')->show();
    }

    public function addSkill(): void
    {
        $this->skills = EmployeeDraft::cleanSkills([...$this->normalizedSkills(), ...explode(',', $this->skillInput)]);
        $this->skillInput = '';
    }

    public function removeSkill(int $index): void
    {
        $skills = $this->normalizedSkills();
        unset($skills[$index]);
        $this->skills = array_values($skills);
    }

    public function save(SaveEmployee $saveEmployee): void
    {
        $employee = $this->editingId === null ? null : Employee::query()->findOrFail($this->editingId);
        $employee === null ? $this->authorize('create', Employee::class) : $this->authorize('update', $employee);

        // Etiqueta digitada e não confirmada com Enter também conta.
        if (trim($this->skillInput) !== '') {
            $this->addSkill();
        }

        $this->resetErrorBag();

        $unit = ctype_digit($this->unitId) ? Unit::query()->find((int) $this->unitId) : null;

        if ($unit === null) {
            $this->addError('unitId', 'Escolha a unidade.');

            return;
        }

        try {
            $draft = EmployeeDraft::fromInput($this->name, $this->roleTitle, $this->weeklyHours, $this->salary, $this->hiredOn, $this->normalizedSkills());
        } catch (InvalidEmployeeData $e) {
            foreach ($e->errors as $field => $message) {
                $this->addError(self::FIELD_MAP[$field] ?? $field, $message);
            }

            return;
        }

        $saved = $saveEmployee->handle($draft, $unit, $employee);

        Flux::modal('employee-form')->close();
        Flux::toast(variant: 'success', text: $employee === null ? "{$saved->name} entrou na equipe." : 'Alterações salvas.');

        $this->resetForm();
        unset($this->employees, $this->totalCount, $this->skillOptions);
    }

    public function deactivate(int $id): void
    {
        $this->setActive($id, false);
    }

    public function reactivate(int $id): void
    {
        $this->setActive($id, true);
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'unitFilter', 'skillFilter');
    }

    public function render(): View
    {
        $this->skills = $this->normalizedSkills();

        return view('livewire.employees.index');
    }

    /** Campo do domínio → propriedade do formulário. */
    private const array FIELD_MAP = [
        'name' => 'name',
        'role_title' => 'roleTitle',
        'weekly_hours' => 'weeklyHours',
        'salary' => 'salary',
        'hired_on' => 'hiredOn',
        'skills' => 'skills',
    ];

    private function setActive(int $id, bool $active): void
    {
        $employee = Employee::query()->findOrFail($id);
        $this->authorize('update', $employee);

        $employee->update(['active' => $active]);
        unset($this->employees);

        Flux::toast(
            variant: 'success',
            text: $active ? "{$employee->name} voltou para a equipe." : "{$employee->name} foi desativado(a). O histórico continua guardado.",
        );
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'roleTitle', 'unitId', 'weeklyHours', 'salary', 'hiredOn', 'skills', 'skillInput');
        $this->resetErrorBag();
    }

    /**
     * @return list<string>
     */
    private function normalizedSkills(): array
    {
        return array_values(array_filter(
            array_map(fn (mixed $skill) => is_scalar($skill) ? (string) $skill : '', $this->skills),
            fn (string $skill) => $skill !== '',
        ));
    }

    private function hoursInput(int $minutes): string
    {
        return $minutes % 60 === 0 ? (string) intdiv($minutes, 60) : BrazilianFormat::minutesToTime($minutes);
    }
}

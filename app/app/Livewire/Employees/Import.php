<?php

namespace App\Livewire\Employees;

use App\Domain\Companies\Models\Unit;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Employees\Actions\ImportEmployees;
use App\Domain\Employees\Import\ImportPreview;
use App\Domain\Employees\Import\PreviewRow;
use App\Domain\Employees\Import\SheetParser;
use App\Domain\Employees\Import\SheetTooLarge;
use App\Domain\Employees\Models\Employee;
use App\Domain\Rules\CurrentRuleSet;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Importação da equipe: colar da planilha ou enviar CSV → prévia → importar.
 *
 * A prévia é sempre recalculada no servidor a partir do texto: nada do que o
 * navegador manda é tratado como já validado.
 */
#[Title('Importar equipe')]
class Import extends Component
{
    use WithFileUploads;

    public const int MAX_TEXT_LENGTH = 200_000;

    public const string STEP_INPUT = 'input';

    public const string STEP_PREVIEW = 'preview';

    public string $step = self::STEP_INPUT;

    public string $text = '';

    #[Validate('nullable|file|mimes:csv,txt|max:512')]
    public ?TemporaryUploadedFile $file = null;

    public string $unitId = '';

    public bool $skipDuplicates = true;

    public function mount(): void
    {
        $this->authorize('create', Employee::class);

        $this->unitId = (string) ($this->units()->first()->id ?? '');
    }

    /**
     * @return Collection<int, Unit>
     */
    #[Computed]
    public function units(): Collection
    {
        return Unit::query()->orderBy('name')->get();
    }

    #[Computed]
    public function defaultWeeklyMinutes(): int
    {
        $current = app(CurrentCompany::class);

        return app(CurrentRuleSet::class)->for($current->has() ? $current->id() : null)->parameters()->weeklyMaxMinutes;
    }

    /**
     * @return array{rows: list<PreviewRow>, error: string|null, has_header: bool}
     */
    #[Computed]
    public function preview(): array
    {
        if (mb_strlen($this->text) > self::MAX_TEXT_LENGTH) {
            return ['rows' => [], 'error' => 'O texto é grande demais. Importe até '.SheetParser::MAX_ROWS.' pessoas por vez.', 'has_header' => false];
        }

        try {
            $sheet = app(SheetParser::class)->parse($this->text);
        } catch (SheetTooLarge $e) {
            return ['rows' => [], 'error' => $e->getMessage(), 'has_header' => false];
        }

        if ($sheet->rows === []) {
            return ['rows' => [], 'error' => 'Não encontramos nenhuma linha. Cole pelo menos um nome.', 'has_header' => $sheet->hasHeader];
        }

        return [
            'rows' => app(ImportPreview::class)->build($sheet->rows, $this->defaultWeeklyMinutes()),
            'error' => null,
            'has_header' => $sheet->hasHeader,
        ];
    }

    public function updatedFile(): void
    {
        $this->validateOnly('file');

        if ($this->file !== null) {
            $this->text = (string) file_get_contents($this->file->getRealPath());
            $this->file = null;
            $this->showPreview();
        }
    }

    public function showPreview(): void
    {
        $this->authorize('create', Employee::class);

        if (trim($this->text) === '') {
            $this->addError('text', 'Cole as linhas da planilha ou envie um arquivo CSV.');

            return;
        }

        unset($this->preview);
        $this->step = self::STEP_PREVIEW;
    }

    public function backToInput(): void
    {
        $this->step = self::STEP_INPUT;
    }

    public function import(ImportEmployees $importEmployees): void
    {
        $this->authorize('create', Employee::class);

        $unit = ctype_digit($this->unitId) ? Unit::query()->find((int) $this->unitId) : null;

        if ($unit === null) {
            $this->addError('unitId', 'Escolha a unidade.');

            return;
        }

        $preview = $this->preview();

        if ($preview['error'] !== null) {
            $this->step = self::STEP_INPUT;
            $this->addError('text', $preview['error']);

            return;
        }

        $imported = $importEmployees->handle($preview['rows'], $unit, $this->skipDuplicates);

        if ($imported === 0) {
            Flux::toast(variant: 'warning', text: 'Nenhuma pessoa foi importada. Confira as linhas com problema.');

            return;
        }

        Flux::toast(variant: 'success', text: trans_choice(':count pessoa entrou na equipe.|:count pessoas entraram na equipe.', $imported, ['count' => $imported]));

        $this->redirectRoute('employees.index', navigate: true);
    }

    public function render(): View
    {
        if (! in_array($this->step, [self::STEP_INPUT, self::STEP_PREVIEW], true)) {
            $this->step = self::STEP_INPUT;
        }

        return view('livewire.employees.import');
    }
}

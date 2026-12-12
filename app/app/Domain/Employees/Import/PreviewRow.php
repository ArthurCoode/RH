<?php

namespace App\Domain\Employees\Import;

use App\Domain\Employees\EmployeeDraft;

/**
 * Resultado da prévia de uma linha: pronta para importar (draft), com erros,
 * e/ou com aviso de nome repetido.
 */
final readonly class PreviewRow
{
    /**
     * @param  array<string, string>  $errors
     */
    public function __construct(
        public SheetRow $row,
        public ?EmployeeDraft $draft,
        public array $errors,
        public bool $usedDefaultHours,
        public ?string $duplicate,
    ) {}

    public function isValid(): bool
    {
        return $this->draft !== null;
    }
}

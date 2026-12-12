<?php

namespace App\Domain\Employees\Import;

use App\Domain\Employees\EmployeeDraft;
use App\Domain\Employees\InvalidEmployeeData;
use App\Domain\Employees\Models\Employee;
use App\Support\BrazilianFormat;

/**
 * Valida cada linha com a mesma regra do cadastro manual (EmployeeDraft) e
 * marca nomes que já existem na empresa ou se repetem na própria planilha.
 */
final class ImportPreview
{
    public const string DUPLICATE_EXISTING = 'existing';

    public const string DUPLICATE_IN_SHEET = 'sheet';

    /**
     * @param  list<SheetRow>  $rows
     * @return list<PreviewRow>
     */
    public function build(array $rows, int $defaultWeeklyMinutes): array
    {
        $existing = array_flip(Employee::query()->pluck('name')->map(fn (string $name) => self::key($name))->all());
        $seen = [];
        $preview = [];

        foreach ($rows as $row) {
            $usedDefaultHours = trim($row->weeklyHours) === '';
            $hours = $usedDefaultHours ? BrazilianFormat::minutesToTime($defaultWeeklyMinutes) : $row->weeklyHours;

            try {
                $draft = EmployeeDraft::fromInput($row->name, $row->roleTitle, $hours, $row->salary, $row->hiredOn, $row->skills);
                $errors = [];
            } catch (InvalidEmployeeData $e) {
                $draft = null;
                $errors = $e->errors;
            }

            $key = self::key($row->name);
            $duplicate = match (true) {
                $key === '' => null,
                isset($existing[$key]) => self::DUPLICATE_EXISTING,
                isset($seen[$key]) => self::DUPLICATE_IN_SHEET,
                default => null,
            };
            $seen[$key] = true;

            $preview[] = new PreviewRow($row, $draft, $errors, $usedDefaultHours, $duplicate);
        }

        return $preview;
    }

    private static function key(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}

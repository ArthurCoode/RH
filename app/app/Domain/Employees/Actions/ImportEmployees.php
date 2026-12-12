<?php

namespace App\Domain\Employees\Actions;

use App\Domain\Companies\Models\Unit;
use App\Domain\Employees\Import\PreviewRow;
use Illuminate\Support\Facades\DB;

/**
 * Grava as linhas válidas da prévia numa única transação: ou entram todas,
 * ou nenhuma (uma falha no meio não deixa a equipe pela metade).
 */
final readonly class ImportEmployees
{
    public function __construct(private SaveEmployee $saveEmployee) {}

    /**
     * @param  list<PreviewRow>  $preview
     * @return int quantas pessoas foram importadas
     */
    public function handle(array $preview, Unit $unit, bool $skipDuplicates): int
    {
        return DB::transaction(function () use ($preview, $unit, $skipDuplicates): int {
            $imported = 0;

            foreach ($preview as $row) {
                if ($row->draft === null || ($skipDuplicates && $row->duplicate !== null)) {
                    continue;
                }

                $this->saveEmployee->handle($row->draft, $unit);
                $imported++;
            }

            return $imported;
        });
    }
}

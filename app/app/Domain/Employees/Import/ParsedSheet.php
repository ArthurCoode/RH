<?php

namespace App\Domain\Employees\Import;

final readonly class ParsedSheet
{
    /**
     * @param  list<SheetRow>  $rows
     */
    public function __construct(
        public array $rows,
        public bool $hasHeader,
    ) {}
}

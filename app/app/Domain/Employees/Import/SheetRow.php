<?php

namespace App\Domain\Employees\Import;

/**
 * Uma linha da planilha, ainda como texto. $line é o número da linha no
 * que a pessoa colou (para ela achar o erro na própria planilha).
 */
final readonly class SheetRow
{
    /**
     * @param  list<string>  $skills
     */
    public function __construct(
        public int $line,
        public string $name,
        public string $roleTitle,
        public string $weeklyHours,
        public array $skills,
        public string $salary,
        public string $hiredOn,
    ) {}
}

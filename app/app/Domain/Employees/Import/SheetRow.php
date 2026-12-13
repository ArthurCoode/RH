<?php

namespace App\Domain\Employees\Import;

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

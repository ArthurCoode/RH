<?php

namespace App\Domain\Employees\Import;

use RuntimeException;

final class SheetTooLarge extends RuntimeException
{
    public function __construct(public readonly int $rows)
    {
        parent::__construct("A planilha tem {$rows} linhas; o limite é ".SheetParser::MAX_ROWS.' por vez. Divida em partes.');
    }
}

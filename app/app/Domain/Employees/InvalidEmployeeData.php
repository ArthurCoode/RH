<?php

namespace App\Domain\Employees;

use RuntimeException;

final class InvalidEmployeeData extends RuntimeException
{
    /**
     * @param  array<string, string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}

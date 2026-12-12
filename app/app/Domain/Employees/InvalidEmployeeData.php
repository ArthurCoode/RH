<?php

namespace App\Domain\Employees;

use RuntimeException;

/**
 * Dados de funcionário inválidos, com uma mensagem por campo
 * (name, role_title, weekly_hours, salary, hired_on, skills).
 */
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

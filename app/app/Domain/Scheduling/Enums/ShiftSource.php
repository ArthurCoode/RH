<?php

namespace App\Domain\Scheduling\Enums;

enum ShiftSource: string
{
    case Solver = 'solver';
    case Manual = 'manual';
}

<?php

namespace App\Domain\Diagnostics;

enum ScenarioKind: string
{
    case Hire = 'hire';
    case Overtime = 'overtime';
    case ReduceHours = 'reduce_hours';
}

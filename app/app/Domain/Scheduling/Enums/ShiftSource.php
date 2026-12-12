<?php

namespace App\Domain\Scheduling\Enums;

/**
 * De onde veio o turno. MANUAL, SWAP e COVER chegam nas próximas fases.
 */
enum ShiftSource: string
{
    case Solver = 'solver';
    case Manual = 'manual';
}

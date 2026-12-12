<?php

namespace App\Domain\Scheduling\Enums;

/**
 * De onde veio o turno: do gerador ou de um ajuste do gestor. Troca e cobertura chegam
 * nas próximas fases.
 */
enum ShiftSource: string
{
    case Solver = 'solver';
    case Manual = 'manual';
}

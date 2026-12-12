<?php

namespace App\Domain\Scheduling\Enums;

enum RunStatus: string
{
    case Running = 'running';
    case Done = 'done';
    case Failed = 'failed';
    case Stopped = 'stopped';

    public function isActive(): bool
    {
        return $this === self::Running;
    }

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Montando',
            self::Done => 'Pronta',
            self::Failed => 'Falhou',
            self::Stopped => 'Interrompida',
        };
    }
}

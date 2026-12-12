<?php

namespace App\Domain\Scheduling\Editing;

/**
 * O que o gestor quer mudar na semana. Os turnos são identificados por pessoa + dia
 * (uma pessoa tem no máximo um turno por dia).
 */
final readonly class ShiftChange
{
    public const string SAVE = 'save';

    public const string REMOVE = 'remove';

    public const string MOVE = 'move';

    public const string RESTORE = 'restore';

    /**
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $snapshot
     */
    private function __construct(
        public string $kind,
        public int $employeeId = 0,
        public int $weekday = 0,
        public int $start = 0,
        public int $end = 0,
        public ?int $fromEmployeeId = null,
        public ?int $fromWeekday = null,
        public array $snapshot = [],
    ) {}

    /**
     * Cria ou altera o turno de employeeId no weekday. Com from*, o turno sai de lá (mudou
     * de pessoa ou de dia); se o destino já tinha turno, os dois trocam de lugar.
     */
    public static function save(int $employeeId, int $weekday, int $start, int $end, ?int $fromEmployeeId = null, ?int $fromWeekday = null): self
    {
        return new self(self::SAVE, $employeeId, $weekday, $start, $end, $fromEmployeeId, $fromWeekday);
    }

    /** Vira folga. */
    public static function remove(int $employeeId, int $weekday): self
    {
        return new self(self::REMOVE, $employeeId, $weekday);
    }

    /** Arrastar e soltar: mesmo horário, outra pessoa ou outro dia. */
    public static function move(int $fromEmployeeId, int $fromWeekday, int $toEmployeeId, int $toWeekday): self
    {
        return new self(self::MOVE, $toEmployeeId, $toWeekday, fromEmployeeId: $fromEmployeeId, fromWeekday: $fromWeekday);
    }

    /**
     * Desfazer: volta cada pessoa-dia ao que era antes.
     *
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $snapshot
     */
    public static function restore(array $snapshot): self
    {
        return new self(self::RESTORE, snapshot: $snapshot);
    }
}

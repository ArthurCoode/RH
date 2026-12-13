<?php

namespace App\Domain\Scheduling\Editing;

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

    public static function save(int $employeeId, int $weekday, int $start, int $end, ?int $fromEmployeeId = null, ?int $fromWeekday = null): self
    {
        return new self(self::SAVE, $employeeId, $weekday, $start, $end, $fromEmployeeId, $fromWeekday);
    }

    public static function remove(int $employeeId, int $weekday): self
    {
        return new self(self::REMOVE, $employeeId, $weekday);
    }

    public static function move(int $fromEmployeeId, int $fromWeekday, int $toEmployeeId, int $toWeekday): self
    {
        return new self(self::MOVE, $toEmployeeId, $toWeekday, fromEmployeeId: $fromEmployeeId, fromWeekday: $fromWeekday);
    }

    /**
     * @param  array<string, array{start: int, end: int, break: int, source: string, pinned: bool}|null>  $snapshot
     */
    public static function restore(array $snapshot): self
    {
        return new self(self::RESTORE, snapshot: $snapshot);
    }
}

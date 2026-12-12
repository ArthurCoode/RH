<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Employees\Models\Employee;
use App\Domain\Scheduling\Enums\ShiftSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Turno de uma pessoa num dia: das start_minute às end_minute, com break_minutes de
 * intervalo dentro dele (o intervalo não conta como trabalho).
 *
 * @property int $id
 * @property int $company_id
 * @property int $schedule_id
 * @property int $employee_id
 * @property Carbon $date
 * @property int $start_minute
 * @property int $end_minute
 * @property int $break_minutes
 * @property ShiftSource $source
 * @property bool $pinned
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Employee $employee
 * @property-read Schedule $schedule
 */
#[Fillable(['schedule_id', 'employee_id', 'date', 'start_minute', 'end_minute', 'break_minutes', 'source', 'pinned'])]
class Shift extends Model
{
    use BelongsToCompany;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'start_minute' => 'integer',
            'end_minute' => 'integer',
            'break_minutes' => 'integer',
            'source' => ShiftSource::class,
            'pinned' => 'boolean',
        ];
    }

    public function workMinutes(): int
    {
        return $this->end_minute - $this->start_minute - $this->break_minutes;
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}

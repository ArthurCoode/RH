<?php

namespace App\Domain\Employees\Models;

use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Diagnostics\Weekday;
use App\Domain\Employees\Enums\AvailabilityKind;
use App\Support\BrazilianFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * "Às segundas, das 08:00 às 12:00, não pode" (estuda) ou "prefere".
 *
 * @property int $id
 * @property int $company_id
 * @property int $employee_id
 * @property Weekday $weekday
 * @property int $start_minute
 * @property int $end_minute
 * @property AvailabilityKind $kind
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['weekday', 'start_minute', 'end_minute', 'kind'])]
class Availability extends Model
{
    use BelongsToCompany;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => Weekday::class,
            'start_minute' => 'integer',
            'end_minute' => 'integer',
            'kind' => AvailabilityKind::class,
        ];
    }

    public function isAllDay(): bool
    {
        return $this->start_minute === 0 && $this->end_minute === 1440;
    }

    public function periodLabel(): string
    {
        return $this->isAllDay()
            ? 'o dia todo'
            : 'das '.BrazilianFormat::minutesToTime($this->start_minute).' às '.BrazilianFormat::minutesToTime($this->end_minute);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

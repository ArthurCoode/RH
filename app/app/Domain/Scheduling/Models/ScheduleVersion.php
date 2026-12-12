<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Versão publicada de uma escala: cópia congelada dos turnos (com o nome de cada pessoa
 * no momento da publicação). Não muda e não é apagada pela aplicação.
 *
 * @property int $id
 * @property int $company_id
 * @property int $schedule_id
 * @property int $number
 * @property int|null $rule_set_id
 * @property list<array{employeeId: int, employeeName: string, date: string, start: int, end: int, breakMinutes: int}> $shifts
 * @property string $content_hash
 * @property int|null $published_by
 * @property Carbon $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Schedule $schedule
 * @property-read User|null $publisher
 */
#[Fillable(['schedule_id', 'number', 'rule_set_id', 'shifts', 'content_hash', 'published_by', 'published_at'])]
class ScheduleVersion extends Model
{
    use BelongsToCompany;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Uma versão publicada não muda. Publique uma nova versão.'));
        static::deleting(fn () => throw new LogicException('Uma versão publicada não é apagada.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'shifts' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}

<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Companies\Tenancy\BelongsToCompany;
use App\Domain\Scheduling\Enums\RunStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Uma execução do gerador. snapshot guarda a última solução recebida (turnos,
 * buracos de cobertura e regras quebradas) para a tela mostrar a grade ao vivo.
 *
 * @property int $id
 * @property int $company_id
 * @property int $schedule_id
 * @property string $public_id
 * @property int|null $requested_by
 * @property RunStatus $status
 * @property int|null $score_hard
 * @property int|null $score_medium
 * @property int|null $score_soft
 * @property array{assignments?: list<array<string, int>>, gaps?: list<array<string, int|null>>, hardViolations?: list<array{constraint: string, count: int}>}|null $snapshot
 * @property int $progress_count
 * @property int|null $elapsed_ms
 * @property string|null $error
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Schedule $schedule
 */
#[Fillable(['schedule_id', 'public_id', 'requested_by', 'status', 'score_hard', 'score_medium', 'score_soft', 'snapshot', 'progress_count', 'elapsed_ms', 'error', 'started_at', 'finished_at'])]
class ScheduleRun extends Model
{
    use BelongsToCompany;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'score_hard' => 'integer',
            'score_medium' => 'integer',
            'score_soft' => 'integer',
            'snapshot' => 'array',
            'progress_count' => 'integer',
            'elapsed_ms' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /**
     * @return list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int}>
     */
    public function assignments(): array
    {
        /** @var list<array{employeeId: int, weekday: int, start: int, end: int, breakMinutes: int, workMinutes: int}> */
        return $this->snapshot['assignments'] ?? [];
    }

    /**
     * @return list<array{weekday: int, start: int, end: int, skillId: int|null, missing: int}>
     */
    public function gaps(): array
    {
        /** @var list<array{weekday: int, start: int, end: int, skillId: int|null, missing: int}> */
        return $this->snapshot['gaps'] ?? [];
    }

    /**
     * @return list<array{constraint: string, count: int}>
     */
    public function hardViolations(): array
    {
        /** @var list<array{constraint: string, count: int}> */
        return $this->snapshot['hardViolations'] ?? [];
    }
}

<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\Enums\RunStatus;
use App\Domain\Scheduling\Models\Schedule;

/**
 * Run que ficou "montando" muito além do tempo limite: o serviço caiu ou o callback
 * se perdeu. Marca como falha para o gestor poder tentar de novo.
 */
final class ExpireStaleRuns
{
    public const int GRACE_SECONDS = 60;

    public function handle(Schedule $schedule): int
    {
        $limit = (int) config('jornada.scheduling.spent_seconds') + self::GRACE_SECONDS;

        return $schedule->runs()
            ->where('status', RunStatus::Running->value)
            ->where('started_at', '<', now()->subSeconds($limit))
            ->update([
                'status' => RunStatus::Failed->value,
                'error' => 'O gerador de escalas não respondeu a tempo. Tente de novo.',
                'finished_at' => now(),
                'updated_at' => now(),
            ]);
    }
}

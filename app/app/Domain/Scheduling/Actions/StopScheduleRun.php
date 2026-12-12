<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\Solver\SolverClient;
use App\Domain\Scheduling\Solver\SolverUnavailable;

/**
 * "Parar e usar a melhor até agora": o serviço encerra a busca e manda o resultado final.
 */
final readonly class StopScheduleRun
{
    public function __construct(private SolverClient $client) {}

    /**
     * @throws SolverUnavailable
     */
    public function handle(ScheduleRun $run): void
    {
        if (! $run->isActive()) {
            return;
        }

        $this->client->stop($run->public_id);
    }
}

<?php

namespace App\Domain\Scheduling\Solver;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Fala com o serviço de escalas. Só dispara o trabalho: o resultado volta por
 * callback (SolverWebhookController), então a requisição do gestor não fica presa.
 */
final class SolverClient
{
    /**
     * @param  array<string, mixed>  $problem
     *
     * @throws SolverUnavailable
     */
    public function start(array $problem): void
    {
        $this->post('/solve', json_encode($problem, JSON_THROW_ON_ERROR));
    }

    /**
     * @throws SolverUnavailable
     */
    public function stop(string $runId): void
    {
        $this->post('/solve/'.rawurlencode($runId).'/stop', '', allowNotFound: true);
    }

    private function post(string $path, string $body, bool $allowNotFound = false): void
    {
        $signature = SolverSignature::fromConfig();

        try {
            $response = Http::baseUrl(rtrim((string) config('services.solver.url'), '/'))
                ->timeout((int) config('services.solver.timeout_seconds', 5))
                ->withHeaders($signature->headers($body))
                ->withBody($body, 'application/json')
                ->acceptJson()
                ->post($path);
        } catch (ConnectionException) {
            throw SolverUnavailable::unreachable();
        }

        if ($response->successful() || ($allowNotFound && $response->status() === 404)) {
            return;
        }

        report(new \RuntimeException("Serviço de escalas respondeu {$response->status()}: ".mb_substr($response->body(), 0, 500)));

        throw match (true) {
            $response->serverError() => SolverUnavailable::unreachable(),
            $response->status() === 404 => SolverUnavailable::wrongAddress(),
            default => SolverUnavailable::rejected($response->status()),
        };
    }
}

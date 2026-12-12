<?php

namespace App\Http\Controllers;

use App\Domain\Companies\Models\Company;
use App\Domain\Companies\Tenancy\CompanyScope;
use App\Domain\Companies\Tenancy\CurrentCompany;
use App\Domain\Scheduling\Actions\ApplySolverCallback;
use App\Domain\Scheduling\Models\ScheduleRun;
use App\Domain\Scheduling\Solver\SolverSignature;
use App\Domain\Scheduling\Solver\SolverUnavailable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Recebe o progresso e o resultado do serviço de escalas.
 *
 * Não tem sessão nem usuário: quem prova a origem é a assinatura HMAC do corpo.
 * Depois de validar, roda com a empresa do run ativa, como qualquer outro código.
 */
class SolverWebhookController extends Controller
{
    public function __invoke(Request $request, string $run, ApplySolverCallback $apply, CurrentCompany $current): Response
    {
        try {
            $signature = SolverSignature::fromConfig();
        } catch (SolverUnavailable) {
            abort(503);
        }

        $body = $request->getContent();

        if (! $signature->verify($request->header(SolverSignature::TIMESTAMP_HEADER), $request->header(SolverSignature::SIGNATURE_HEADER), $body)) {
            abort(401);
        }

        // Sem empresa ativa ainda: a busca pelo id público ignora o filtro por empresa
        // e descobre de qual empresa é o run. Daí em diante, tudo roda filtrado por ela.
        $scheduleRun = ScheduleRun::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('public_id', $run)
            ->first();

        abort_if($scheduleRun === null, 404);

        $payload = json_decode($body, true);
        abort_unless(is_array($payload) && ($payload['runId'] ?? null) === $run, 422);

        $company = Company::query()->findOrFail($scheduleRun->company_id);

        $current->runAs($company, fn () => $apply->handle($scheduleRun, $payload));

        return response()->noContent();
    }
}

<?php

namespace App\Http\Middleware;

use App\Domain\Companies\Models\Membership;
use App\Domain\Companies\Tenancy\CurrentCompany;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ativa a empresa do usuário logado (alias de rota: "company").
 *
 * Precisa rodar ANTES do SubstituteBindings (ver bootstrap/app.php): o route
 * model binding de modelos da empresa já depende da empresa ativa.
 */
class SetCurrentCompany
{
    public const string SESSION_KEY = 'current_company_id';

    public function __construct(private readonly CurrentCompany $currentCompany) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_if($user === null, Response::HTTP_UNAUTHORIZED);

        $membership = $this->resolveMembership($user->memberships()->getQuery(), $request);
        abort_if($membership === null, Response::HTTP_FORBIDDEN, 'Sua conta não está vinculada a nenhuma empresa.');

        $request->session()->put(self::SESSION_KEY, $membership->company_id);
        $this->currentCompany->set($membership->company, $membership->role);

        return $next($request);
    }

    /**
     * Usa a empresa guardada na sessão se o usuário ainda tiver vínculo com ela;
     * senão, cai para o vínculo mais antigo.
     *
     * @param  Builder<Membership>  $memberships
     */
    private function resolveMembership(Builder $memberships, Request $request): ?Membership
    {
        $sessionCompanyId = $request->session()->get(self::SESSION_KEY);

        if (is_numeric($sessionCompanyId)) {
            $fromSession = (clone $memberships)->with('company')->where('company_id', (int) $sessionCompanyId)->first();

            if ($fromSession !== null) {
                return $fromSession;
            }
        }

        return $memberships->with('company')->oldest('id')->first();
    }
}

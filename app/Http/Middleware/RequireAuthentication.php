<?php

namespace App\Http\Middleware;

use App\Http\Attributes\PublicEndpoint;
use App\Http\Problems\ProblemException;
use App\Http\Problems\ProblemType;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RequireAuthentication
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Auth::forgetGuards();

        if (PublicEndpoint::covers($request->route()) || Auth::check()) {
            return $next($request);
        }

        if ($request->bearerToken() === null) {
            throw new ProblemException(ProblemType::Unauthenticated, "Jeton d'accès absent : connectez-vous avec POST /v1/tokens.", ['WWW-Authenticate' => 'Bearer']);
        }

        throw new ProblemException(ProblemType::Unauthenticated, "Jeton d'accès invalide ou expiré : reconnectez-vous avec POST /v1/tokens.", ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
    }
}

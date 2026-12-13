<?php

namespace App\Http\Middleware;

use App\Http\Attributes\AllowPartners;
use App\Http\Attributes\AllowRoles;
use App\Http\Attributes\PublicEndpoint;
use App\Http\Problems\ProblemException;
use App\Http\Problems\ProblemType;
use App\Models\PartnerToken;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizeRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        if (PublicEndpoint::covers($route)) {
            return $next($request);
        }

        /** @var User|PartnerToken|null $principal */
        $principal = $request->user();

        if ($principal instanceof User && AllowRoles::on($route)?->permits($principal->role) === true) {
            return $next($request);
        }

        if ($principal instanceof PartnerToken && AllowPartners::on($route)) {
            return $next($request);
        }

        throw new ProblemException(ProblemType::Forbidden, 'Votre rôle ne donne pas accès à cette route.');
    }
}

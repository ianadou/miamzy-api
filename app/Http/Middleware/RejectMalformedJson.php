<?php

namespace App\Http\Middleware;

use App\Exceptions\MalformedJsonException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RejectMalformedJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $body = $request->getContent();

        if ($request->isJson() && $body !== '' && ! json_validate($body)) {
            throw new MalformedJsonException;
        }

        return $next($request);
    }
}

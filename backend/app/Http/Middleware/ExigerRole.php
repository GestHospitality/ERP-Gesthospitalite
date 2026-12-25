<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Contrôle d'accès par rôle : ->middleware('role:CUI,SAL'). ADM passe partout. */
class ExigerRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()?->aUnRole(...$roles)) {
            throw new HttpException(403);
        }

        return $next($request);
    }
}

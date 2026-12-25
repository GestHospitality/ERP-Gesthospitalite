<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\ExigerRole;
use App\Http\Middleware\JsonUnicode;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [JsonUnicode::class]);
        $middleware->alias(['role' => ExigerRole::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Format d'erreur commun à toute l'API : {"code", "message", "details"}
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            [$status, $code, $message, $details] = match (true) {
                $e instanceof BusinessRuleException => [$e->status, $e->ruleCode, $e->getMessage(), $e->details],
                $e instanceof ValidationException => [422, 'VALIDATION_ERROR', 'Données invalides.', $e->errors()],
                $e instanceof AuthenticationException => [401, 'UNAUTHENTICATED', 'Authentification requise.', []],
                $e instanceof QueryException && $e->getCode() === '23000' => [422, 'INTEGRITY', 'Impossible : cet élément est utilisé ailleurs.', []],
                $e instanceof HttpExceptionInterface => match ($e->getStatusCode()) {
                    403 => [403, 'FORBIDDEN', 'Droit insuffisant.', []],
                    404 => [404, 'NOT_FOUND', 'Ressource introuvable.', []],
                    default => [$e->getStatusCode(), 'HTTP_ERROR', $e->getMessage() ?: 'Erreur HTTP.', []],
                },
                default => [500, 'SERVER_ERROR', 'Erreur interne du serveur.',
                    config('app.debug') ? ['exception' => $e->getMessage()] : []],
            };

            return response()->json(compact('code', 'message', 'details'), $status);
        });
    })->create();

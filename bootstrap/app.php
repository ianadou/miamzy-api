<?php

use App\Exceptions\OrderAlreadyPaidException;
use App\Http\Middleware\RejectMalformedJson;
use App\Http\Problems\ProblemException;
use App\Http\Problems\ProblemType;
use App\Http\Problems\RenderProblem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [RejectMalformedJson::class]);
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->map(OrderAlreadyPaidException::class, fn (OrderAlreadyPaidException $exception) => new ProblemException(ProblemType::Conflict, $exception->getMessage()));
        $exceptions->map(ThrottleRequestsException::class, fn (ThrottleRequestsException $exception) => new ProblemException(
            ProblemType::TooManyRequests,
            sprintf('Limite de %d requêtes par minute atteinte : réessayez dans %d secondes.', $exception->getHeaders()['X-RateLimit-Limit'], $exception->getHeaders()['Retry-After']),
            $exception->getHeaders(),
        ));
        $exceptions->render(new RenderProblem);
    })->create();

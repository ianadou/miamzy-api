<?php

use App\Exceptions\AccountLockedException;
use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\NotOwnCourierException;
use App\Exceptions\OrderAlreadyPaidException;
use App\Exceptions\OrderNotDeliverableException;
use App\Exceptions\RestaurantNotCoveredException;
use App\Http\Middleware\AuthorizeRole;
use App\Http\Middleware\RejectMalformedJson;
use App\Http\Middleware\RequireAuthentication;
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
        $middleware->api(append: [RequireAuthentication::class, AuthorizeRole::class, RejectMalformedJson::class]);
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->map(AccountLockedException::class, fn (AccountLockedException $exception) => new ProblemException(ProblemType::TooManyRequests, $exception->getMessage(), ['Retry-After' => $exception->retryAfterSeconds]));
        $exceptions->map(InvalidCredentialsException::class, fn (InvalidCredentialsException $exception) => new ProblemException(ProblemType::InvalidCredentials, $exception->getMessage(), ['WWW-Authenticate' => 'Bearer']));
        $exceptions->map(OrderNotDeliverableException::class, fn (OrderNotDeliverableException $exception) => new ProblemException(ProblemType::Conflict, $exception->getMessage()));
        $exceptions->map(NotOwnCourierException::class, fn (NotOwnCourierException $exception) => new ProblemException(ProblemType::Forbidden, $exception->getMessage()));
        $exceptions->map(RestaurantNotCoveredException::class, fn (RestaurantNotCoveredException $exception) => new ProblemException(ProblemType::Forbidden, $exception->getMessage()));
        $exceptions->map(OrderAlreadyPaidException::class, fn (OrderAlreadyPaidException $exception) => new ProblemException(ProblemType::Conflict, $exception->getMessage()));
        $exceptions->map(ThrottleRequestsException::class, fn (ThrottleRequestsException $exception) => new ProblemException(
            ProblemType::TooManyRequests,
            sprintf('Limite de %d requêtes par minute atteinte : réessayez dans %d secondes.', $exception->getHeaders()['X-RateLimit-Limit'], $exception->getHeaders()['Retry-After']),
            $exception->getHeaders(),
        ));
        $exceptions->render(new RenderProblem);
    })->create();

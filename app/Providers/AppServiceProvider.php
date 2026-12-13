<?php

namespace App\Providers;

use App\Auth\JsonWebTokens;
use App\Auth\PartnerTokens;
use App\Auth\UserTokens;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        JsonResource::withoutWrapping();

        Auth::viaRequest('jwt', function (Request $request) {
            $token = $request->bearerToken();

            return $token === null ? null : app(UserTokens::class)->user($token) ?? app(PartnerTokens::class)->find($token);
        });

        RateLimiter::for('api', function (Request $request) {
            $access = $request->isMethodSafe() ? 'reads' : 'writes';

            return Limit::perMinute(config()->integer("miamzy.rate_limit.{$access}"))->by($access.':'.$request->ip());
        });

        RateLimiter::for('positions', function (Request $request) {
            $subject = app(JsonWebTokens::class)->verify((string) $request->bearerToken())['sub'] ?? null;
            $sender = is_string($subject) ? "jeton:{$subject}" : "anonyme:{$request->ip()}";

            return Limit::perMinute(config()->integer('miamzy.rate_limit.positions'))->by($request->route('courierId').':'.$sender);
        });
    }
}

<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        JsonResource::withoutWrapping();

        RateLimiter::for('api', function (Request $request) {
            $access = $request->isMethodSafe() ? 'reads' : 'writes';

            return Limit::perMinute(config()->integer("miamzy.rate_limit.{$access}"))->by($access.':'.$request->ip());
        });

        RateLimiter::for('positions', function (Request $request) {
            return Limit::perMinute(config()->integer('miamzy.rate_limit.positions'))->by((string) $request->route('courierId'));
        });
    }
}

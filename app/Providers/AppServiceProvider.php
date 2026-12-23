<?php

namespace App\Providers;

use App\Services\Cbms\CbmsGateway;
use App\Services\Cbms\HttpCbmsGateway;
use App\Services\Cbms\NullCbmsGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CbmsGateway::class, function () {
            $c = config('services.cbms');

            return $c['url'] && $c['username']
                ? new HttpCbmsGateway($c['url'], $c['username'], (string) $c['password'])
                : new NullCbmsGateway;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

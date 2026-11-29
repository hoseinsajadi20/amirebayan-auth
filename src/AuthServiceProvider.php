<?php

namespace AmirBayan\Auth;

use AmirBayan\Auth\Contracts\CentralAuthContract;
use AmirBayan\Auth\Guards\AmirGuard;
use AmirBayan\Auth\Middleware\AuthenticateWithAmir;
use AmirBayan\Auth\Services\CentralAuthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/amir-auth.php', 'amir-auth');
        $this->app['config']->set('auth.guards.amir', array_merge(
            ['driver' => 'amir'],
            $this->app['config']->get('auth.guards.amir', [])
        ));
        $this->app->singleton(CentralAuthContract::class, fn ($app) => new CentralAuthService($app['config']->get('amir-auth')));
        $this->app->bind('amir-auth.guard', fn ($app) => $app['auth']->guard('amir'));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/amir-auth.php' => config_path('amir-auth.php')], 'amir-auth-config');
        Auth::extend('amir', fn ($app, $name, array $config) => new AmirGuard($app->make(CentralAuthContract::class), $app['request']));
        $this->app['router']->aliasMiddleware('auth.amir', AuthenticateWithAmir::class);
    }
}

<?php

namespace Systha\Jwellery;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Systha\Jwellery\Domains\Auth\Middleware\JwtAuthenticate;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Auth\Services\JwtService;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider as SharedServiceProvider;
use Systha\Jwellery\Domains\Shared\Models\Vendor;

class JwelleryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once __DIR__.'/Support/legacy.php';
        require_once __DIR__.'/Support/helpers.php';

        $this->mergeConfigFrom(
            __DIR__.'/../config/jwellery.php',
            'jwellery'
        );

        $this->app->singleton(JwtService::class);
    }

    public function boot(Router $router): void
    {
        $secret = config('jwellery.jwt.secret');

        if (is_string($secret) && $secret !== '') {
            config()->set('jwt.secret', $secret);
        }

        if (config()->has('jwellery.jwt.ttl')) {
            config()->set(
                'jwt.ttl',
                max(1, (int) ceil((int) config('jwellery.jwt.ttl', 3600) / 60))
            );
        }

        Relation::enforceMorphMap([
            'users' => User::class,
            'clients' => Client::class,
            'vendors' => Vendor::class,
            'service_providers' => SharedServiceProvider::class,
        ]);

        $router->aliasMiddleware(
            'jwellery.jwt',
            JwtAuthenticate::class
        );

        $this->loadRoutesFrom(
            __DIR__.'/../routes/api.php'
        );

        $this->publishes([
            __DIR__.'/../config/jwellery.php' => config_path('jwellery.php'),
        ], 'jwellery-config');
    }
}

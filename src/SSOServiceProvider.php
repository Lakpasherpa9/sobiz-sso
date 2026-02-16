<?php

namespace Sobiz\LaravelSSO;

use Illuminate\Support\ServiceProvider;
use Sobiz\LaravelSSO\Console\InstallCommand;
use Sobiz\LaravelSSO\Console\ConfigCommand;
use Sobiz\LaravelSSO\Console\UninstallCommand;
use Sobiz\LaravelSSO\Http\Middleware\VerifyJWT;

class SSOServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register()
    {
        // Merge config
        $this->mergeConfigFrom(__DIR__.'/../config/sso.php', 'sso');

        // Register services
        $this->app->singleton('sso', function ($app) {
            return new SSOManager($app);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot()
    {
        // Publish config
        $this->publishes([
            __DIR__.'/../config/sso.php' => config_path('sso.php'),
        ], 'sso-config');

        // Publish migrations
        $this->publishes([
            __DIR__.'/database/migrations/' => database_path('migrations'),
        ], 'sso-migrations');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/sso'),
        ], 'sso-views');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sso');

        // Load routes
        $this->loadRoutesFrom(__DIR__.'/../routes/sso.php');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                ConfigCommand::class,
                UninstallCommand::class,
            ]);
        }

        // Register middleware
        $router = $this->app['router'];
        $router->aliasMiddleware('sso.auth', VerifyJWT::class);
    }
}
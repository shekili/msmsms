<?php

namespace Shekili\MsmSms;

use Illuminate\Support\ServiceProvider;

class MsmSmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/msm-sms.php',
            'msm-sms'
        );

        $this->app->singleton(MsmSms::class, function ($app) {
            return new MsmSms($app['config']['msm-sms']);
        });

        $this->app->alias(MsmSms::class, 'msm-sms');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            // Config publish
            $this->publishes([
                __DIR__ . '/../config/msm-sms.php' => config_path('msm-sms.php'),
            ], 'msm-sms-config');

            // Migration publish
            $this->publishes([
                __DIR__ . '/../database/migrations/' => database_path('migrations'),
            ], 'msm-sms-migrations');
        }

        // Migration-u avtomatik yüklə (publish etmədən işləsin)
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}

<?php

declare(strict_types=1);

namespace PiShift\Live\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use PiShift\Live\Client;

/** Binds the client from config/pishift-live.php (PISHIFT_LIVE_KEY, PISHIFT_LIVE_URL). */
final class PiShiftLiveServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/pishift-live.php', 'pishift-live');

        $this->app->singleton(Client::class, function (Application $app) {
            /** @var array{key: string|null, url: string, timeout: float|int} $config */
            $config = $app->make('config')->get('pishift-live');

            return new Client((string) $config['key'], $config['url'], timeout: (float) $config['timeout']);
        });
        $this->app->alias(Client::class, 'pishift-live');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../../config/pishift-live.php' => $this->app->configPath('pishift-live.php')], 'pishift-live-config');
        }
    }
}

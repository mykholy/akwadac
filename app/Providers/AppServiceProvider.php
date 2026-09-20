<?php

namespace App\Providers;

use App\Domain\Providers\Services\ProviderRegistry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ProviderRegistry::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Factory::guessFactoryNamesUsing(function (string $modelName) {
            $baseName = class_basename($modelName);

            return 'Database\\Factories\\'.$baseName.'Factory';
        });
    }
}

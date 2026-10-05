<?php

declare(strict_types=1);

namespace App\Providers;

use App\Llm\LlmProvider;
use App\Llm\LlmProviderFactory;
use App\Llm\LlmService;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LlmProviderFactory::class);
        $this->app->bind(LlmProvider::class, fn ($app): LlmProvider => $app->make(LlmProviderFactory::class)->create());
        $this->app->bind(
            LlmService::class,
            fn ($app): LlmService => new LlmService($app->make(LlmProvider::class), $app->make(LlmProviderFactory::class)),
        );
    }

    public function boot(): void {}
}

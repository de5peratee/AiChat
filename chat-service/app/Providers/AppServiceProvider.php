<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Chat;
use App\Models\Message;
use App\Policies\ChatPolicy;
use App\Policies\MessagePolicy;
use App\Streaming\ArrayStreamChannel;
use App\Streaming\RedisStreamChannel;
use App\Streaming\StreamChannel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // prod — Redis-листы, тесты — in-memory канал (STREAM_DRIVER=array)
        $this->app->bind(StreamChannel::class, function (): StreamChannel {
            return config('services.stream_driver') === 'array'
                ? new ArrayStreamChannel
                : new RedisStreamChannel;
        });
    }

    public function boot(): void
    {
        Gate::policy(Chat::class, ChatPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\WorldRecord;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Сброс кэшей мира после правок в админке: chat-service (world:*) и публичный
 * каталог world-service, иначе до 60 секунд работают старые название/описание/NSFW.
 * Ошибки не пробрасываем — страница админки не должна ломаться из-за кэша.
 */
final class WorldCacheObserver
{
    public function updated(WorldRecord $world): void
    {
        $this->purge($world);
    }

    public function deleted(WorldRecord $world): void
    {
        $this->purge($world);
    }

    private function purge(WorldRecord $world): void
    {
        $headers = ['X-Internal-Token' => (string) config('services.internal_secret')];

        try {
            Http::withHeaders($headers)
                ->timeout(2)
                ->delete(rtrim((string) config('services.chat_url'), '/')."/api/v1/internal/worlds/{$world->getKey()}/cache");
        } catch (Throwable) {
            // Кэш не критичен
        }

        try {
            Http::withHeaders($headers)
                ->timeout(2)
                ->post(rtrim((string) config('services.world_url'), '/').'/api/v1/internal/cache/worlds/clear');
        } catch (Throwable) {
            // Кэш не критичен
        }
    }
}

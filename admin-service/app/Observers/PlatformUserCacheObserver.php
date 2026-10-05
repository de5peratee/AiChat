<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\PlatformUser;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Сброс кэша пользователя в chat-service после правок в админке,
 * иначе до 60 секунд работают старые имя/план/18+ (AuthClient).
 */
final class PlatformUserCacheObserver
{
    public function updated(PlatformUser $user): void
    {
        $this->purge($user);
    }

    public function deleted(PlatformUser $user): void
    {
        $this->purge($user);
    }

    private function purge(PlatformUser $user): void
    {
        try {
            Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                ->timeout(2)
                ->delete(rtrim((string) config('services.chat_url'), '/')."/api/v1/internal/users/{$user->getKey()}/cache");
        } catch (Throwable) {
            // Кэш не критичен: ошибку не пробрасываем, страница админки не должна ломаться
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AdminActivity;
use App\Models\AdminUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use MoonShine\Laravel\MoonShineAuth;

/** Единая точка записи действий администраторов в журнал. */
final class AdminActivityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(string $action, string $description, ?Model $subject = null, array $meta = []): void
    {
        try {
            /** @var AdminUser|null $user */
            $user = MoonShineAuth::getGuard()->user();

            AdminActivity::query()->create([
                'user_id' => $user?->getKey(),
                'user_name' => $user?->name ?? 'system',
                'action' => $action,
                'subject_type' => $subject !== null ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_strimwidth($description, 0, 255, '…'),
                'meta' => $meta === [] ? null : $meta,
                'ip' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // Журнал не должен ломать основное действие
            Log::warning('admin_activity_failed', ['error' => $e->getMessage(), 'action' => $action]);
        }
    }
}

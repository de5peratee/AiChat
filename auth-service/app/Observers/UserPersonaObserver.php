<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\UserPersona;

/**
 * Инвариант TICKET-003: ровно одна is_default=true на юзера.
 * - Первая персона юзера всегда становится default.
 * - Смена флага снимает его с остальных.
 * - Удаление default передаёт флаг старейшей оставшейся.
 */
final class UserPersonaObserver
{
    public function creating(UserPersona $persona): void
    {
        if (! $persona->user()->exists()) {
            return;
        }
        $hasAny = UserPersona::where('user_id', $persona->user_id)->exists();
        if (! $hasAny) {
            $persona->is_default = true;
        }
        // Снимаем прежний default ДО INSERT — иначе нарушится partial unique (TICKET-088).
        if ($persona->is_default) {
            $this->clearDefaults((int) $persona->user_id);
        }
    }

    public function updating(UserPersona $persona): void
    {
        if ($persona->isDirty('is_default') && $persona->is_default) {
            $this->clearDefaults((int) $persona->user_id, (int) $persona->id);
        }
    }

    public function deleted(UserPersona $persona): void
    {
        if (! $persona->is_default) {
            return;
        }
        $next = UserPersona::where('user_id', $persona->user_id)->oldest()->first();
        if ($next !== null) {
            $next->updateQuietly(['is_default' => true]);
        }
    }

    private function clearDefaults(int $userId, ?int $exceptId = null): void
    {
        $query = UserPersona::where('user_id', $userId)->where('is_default', true);
        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }
        $query->update(['is_default' => false]);
    }
}

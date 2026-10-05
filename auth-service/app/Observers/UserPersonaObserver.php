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
    }

    public function created(UserPersona $persona): void
    {
        if ($persona->is_default) {
            $this->resetOthers($persona);
        }
    }

    public function updating(UserPersona $persona): void
    {
        if ($persona->isDirty('is_default') && $persona->is_default) {
            $this->resetOthers($persona);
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

    private function resetOthers(UserPersona $persona): void
    {
        UserPersona::where('user_id', $persona->user_id)
            ->where('id', '!=', $persona->id)
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }
}

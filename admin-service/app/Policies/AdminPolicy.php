<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;

/**
 * Базовая политика админки: супер-админ (роль Admin) может всё,
 * остальные (например, Moderator) — только просмотр; изменения запрещены.
 * Модерация жалоб идёт через отдельные контроллеры и разрешена всем админам.
 */
final class AdminPolicy
{
    public function before(AdminUser $user, string $ability): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(AdminUser $user): bool
    {
        return true;
    }

    public function view(AdminUser $user): bool
    {
        return true;
    }

    public function create(AdminUser $user): bool
    {
        return false;
    }

    public function update(AdminUser $user): bool
    {
        return false;
    }

    public function delete(AdminUser $user): bool
    {
        return false;
    }

    public function massDelete(AdminUser $user): bool
    {
        return false;
    }
}

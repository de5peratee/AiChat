<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;

/**
 * Раздел «AI-провайдеры» — только супер-админ (в отличие от просмотровых ресурсов),
 * управление токенами не должно быть доступно модератору.
 */
final class AiProviderPolicy
{
    public function before(AdminUser $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(AdminUser $user): bool
    {
        return false;
    }

    public function view(AdminUser $user): bool
    {
        return false;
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

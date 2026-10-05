<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\AdminUser;
use Illuminate\Http\Request;

trait AuthorizesAdmin
{
    /** Управляющие действия (данные пользователей, миров, чатов, кредитов) — только супер-админ. */
    protected function requireSuperAdmin(Request $request): AdminUser
    {
        /** @var AdminUser|null $user */
        $user = $request->user('moonshine');
        abort_unless($user instanceof AdminUser && $user->isSuperAdmin(), 403);

        return $user;
    }

    /** Модерация доступна любому админу (роли Admin и Moderator). */
    protected function requireAdmin(Request $request): AdminUser
    {
        /** @var AdminUser|null $user */
        $user = $request->user('moonshine');
        abort_unless($user instanceof AdminUser, 403);

        return $user;
    }
}

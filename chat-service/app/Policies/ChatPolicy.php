<?php

declare(strict_types=1);

namespace App\Policies;

use App\Auth\ServiceIdentity;
use App\Models\Chat;

final class ChatPolicy
{
    public function view(?ServiceIdentity $identity, Chat $chat): bool
    {
        return $chat->isOwnedBy($identity);
    }

    public function update(?ServiceIdentity $identity, Chat $chat): bool
    {
        return $chat->isOwnedBy($identity);
    }

    public function delete(?ServiceIdentity $identity, Chat $chat): bool
    {
        return $chat->isOwnedBy($identity);
    }
}

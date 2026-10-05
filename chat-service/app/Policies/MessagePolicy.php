<?php

declare(strict_types=1);

namespace App\Policies;

use App\Auth\ServiceIdentity;
use App\Models\Chat;
use App\Models\Message;

final class MessagePolicy
{
    public function view(?ServiceIdentity $identity, Message $message): bool
    {
        return $this->isParticipant($identity, $message->chat);
    }

    public function update(?ServiceIdentity $identity, Message $message): bool
    {
        return $this->isParticipant($identity, $message->chat);
    }

    public function delete(?ServiceIdentity $identity, Message $message): bool
    {
        return $this->isParticipant($identity, $message->chat);
    }

    /** Хук модерации: pre-check перед постановкой генерации (TICKET-023). */
    public function send(?ServiceIdentity $identity, Chat $chat): bool
    {
        return $this->isParticipant($identity, $chat);
    }

    private function isParticipant(?ServiceIdentity $identity, ?Chat $chat): bool
    {
        return $chat !== null && $chat->isOwnedBy($identity);
    }
}

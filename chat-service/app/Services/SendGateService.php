<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\ServiceIdentity;
use App\Exceptions\AgeConfirmationRequiredException;
use App\Exceptions\DailyLimitExceededException;
use App\Models\Chat;

/**
 * Ворота перед созданием чата/отправкой сообщения (TICKET-023):
 * NSFW-возраст и дневной лимит — дешёвый отказ до любой дорогой работы.
 */
final class SendGateService
{
    public function __construct(
        private readonly WorldClient $worlds,
        private readonly AuthClient $auth,
        private readonly UsageService $usage,
    ) {}

    public function assertCanCreateChat(int $worldId, ServiceIdentity $identity): void
    {
        $world = $this->worlds->world($worldId);
        if ($world !== null && ($world['nsfw'] ?? false) === true) {
            $this->assertAgeConfirmed($identity->id);
        }
    }

    public function assertCanSend(Chat $chat, ServiceIdentity $identity): void
    {
        $world = $this->worlds->world((int) $chat->world_id);
        if ($world !== null && ($world['nsfw'] ?? false) === true) {
            $this->assertAgeConfirmed($identity->id);
        }

        $retryAfter = $this->usage->exceeded($identity->id);
        if ($retryAfter !== null) {
            throw new DailyLimitExceededException($retryAfter);
        }
    }

    private function assertAgeConfirmed(int $userId): void
    {
        $user = $this->auth->user($userId);
        // Если в кэше «не подтверждён» — перечитываем: возраст мог быть подтверждён только что
        if (($user['age_confirmed'] ?? false) !== true) {
            $user = $this->auth->user($userId, fresh: true);
        }
        if (($user['age_confirmed'] ?? false) !== true) {
            throw new AgeConfirmationRequiredException;
        }
    }
}

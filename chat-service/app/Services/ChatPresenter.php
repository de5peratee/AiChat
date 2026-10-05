<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Chat;

/** Обогащение чата кросс-сервисными данными для ответов (кэш WorldClient 60с). */
final class ChatPresenter
{
    public function __construct(private readonly WorldClient $worlds) {}

    public function present(Chat $chat): Chat
    {
        $world = $this->worlds->world((int) $chat->world_id);
        $chat->setAttribute('world_title', $world['title'] ?? null);

        if ($chat->persona_id !== null) {
            $persona = $this->worlds->persona((int) $chat->world_id, (int) $chat->persona_id);
            $chat->setAttribute('persona_name', $persona['name'] ?? null);
        }

        if ($chat->current_location_id !== null) {
            foreach ($this->worlds->locations((int) $chat->world_id) as $location) {
                if ((int) $location['id'] === (int) $chat->current_location_id) {
                    $chat->setAttribute('current_location', [
                        'id' => $location['id'],
                        'name' => $location['name'],
                    ]);
                    break;
                }
            }
        }

        return $chat;
    }
}

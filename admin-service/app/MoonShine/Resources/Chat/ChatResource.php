<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat;

use App\Models\ChatRecord;
use App\MoonShine\Resources\BaseResource;
use App\MoonShine\Resources\Chat\Pages\ChatDetailPage;
use App\MoonShine\Resources\Chat\Pages\ChatFormPage;
use App\MoonShine\Resources\Chat\Pages\ChatIndexPage;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Чаты (chat_db.chats, read-only) — узел связи: владелец, мир, жалобы, AI-запросы.
 *
 * @extends BaseResource<ChatRecord, ChatIndexPage, null, ChatDetailPage>
 */
#[Icon('chat-bubble-left-right')]
final class ChatResource extends BaseResource
{
    protected string $model = ChatRecord::class;

    protected string $column = 'title';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'Чаты';
    }

    public function getUriKey(): string
    {
        return 'chats';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            ChatIndexPage::class,
            ChatFormPage::class,
            ChatDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'title'];
    }
}

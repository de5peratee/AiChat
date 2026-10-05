<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Moderation;

use App\Models\ModerationRecord;
use App\MoonShine\Resources\Moderation\Pages\ModerationIndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Flagged-сообщения (chat_db.moderations): что и почему поймал модератор.
 *
 * @extends ModelResource<ModerationRecord, ModerationIndexPage, null, null>
 */
#[Icon('shield-exclamation')]
#[Group('Модерация', 'shield-check')]
#[Order(2)]
final class ModerationResource extends ModelResource
{
    protected string $model = ModerationRecord::class;

    protected string $column = 'flag';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'Модерация';
    }

    public function getUriKey(): string
    {
        return 'moderations';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::UPDATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            ModerationIndexPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'flag'];
    }
}

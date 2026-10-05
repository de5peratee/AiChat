<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Moderation;

use App\Models\ModerationRecord;
use App\MoonShine\Resources\BaseResource;
use App\MoonShine\Resources\Moderation\Pages\ModerationDetailPage;
use App\MoonShine\Resources\Moderation\Pages\ModerationIndexPage;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Flagged-сообщения (chat_db.moderations): что и почему поймал модератор.
 *
 * @extends BaseResource<ModerationRecord, ModerationIndexPage, null, ModerationDetailPage>
 */
#[Icon('shield-exclamation')]
final class ModerationResource extends BaseResource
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
            ModerationDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'flag'];
    }
}

<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\AiRequest;

use App\Models\AiRequestRecord;
use App\MoonShine\Resources\AiRequest\Pages\AiRequestDetailPage;
use App\MoonShine\Resources\AiRequest\Pages\AiRequestIndexPage;
use App\MoonShine\Resources\BaseResource;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * AI-запросы (ai_db.ai_requests): провайдер, модель, токены, латентность, статус.
 *
 * @extends BaseResource<AiRequestRecord, AiRequestIndexPage, null, AiRequestDetailPage>
 */
#[Icon('cpu-chip')]
final class AiRequestResource extends BaseResource
{
    protected string $model = AiRequestRecord::class;

    protected string $column = 'model';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'AI-запросы';
    }

    public function getUriKey(): string
    {
        return 'ai-requests';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::UPDATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            AiRequestIndexPage::class,
            AiRequestDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'model'];
    }
}

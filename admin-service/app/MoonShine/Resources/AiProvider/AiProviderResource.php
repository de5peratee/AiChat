<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\AiProvider;

use App\Models\LlmProviderRecord;
use App\MoonShine\Resources\AiProvider\Pages\AiProviderDetailPage;
use App\MoonShine\Resources\AiProvider\Pages\AiProviderIndexPage;
use App\MoonShine\Resources\BaseResource;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Реестр LLM-провайдеров (ai_db.llm_providers, TICKET-025): чтение-проекция,
 * все изменения — через internal API ai-orchestrator (TICKET-026).
 *
 * @extends BaseResource<LlmProviderRecord, AiProviderIndexPage, null, AiProviderDetailPage>
 */
#[Icon('cpu-chip')]
final class AiProviderResource extends BaseResource
{
    protected string $model = LlmProviderRecord::class;

    protected string $column = 'name';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'AI-провайдеры';
    }

    public function getUriKey(): string
    {
        return 'ai-providers';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::UPDATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            AiProviderIndexPage::class,
            AiProviderDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['slug', 'name'];
    }
}

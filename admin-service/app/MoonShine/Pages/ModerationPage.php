<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\AiRequestRecord;
use App\Models\CreditsLedgerRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use MoonShine\Laravel\Pages\Page;

/**
 * Единая страница модерации (TICKET-023/024): жалобы, flagged-сообщения,
 * AI-метрики, кредиты и пользователи — на MoonShine-каркасе (auth/layout/menu).
 */
final class ModerationPage extends Page
{
    protected string $title = 'Модерация';

    protected string $subtitle = 'Жалобы, flagged-сообщения, AI-метрики и кредиты';

    protected string $view = 'admin.moderation';

    /** Контент рендерится кастомным Blade-шаблоном (view + viewData) */
    protected function components(): iterable
    {
        return [];
    }

    /** @return array<string, mixed> */
    protected function viewData(): array
    {
        return [
            'reports' => ReportRecord::query()->orderByDesc('id')->limit(30)->get(),
            'openReports' => ReportRecord::query()->where('status', 'open')->count(),
            'moderations' => ModerationRecord::query()->orderByDesc('id')->limit(20)->get(),
            'flaggedCount' => ModerationRecord::query()->where('action', 'block')->count(),
            'aiRequests' => AiRequestRecord::query()->orderByDesc('id')->limit(20)->get(),
            'credits' => CreditsLedgerRecord::query()->orderByDesc('id')->limit(20)->get(),
            'users' => PlatformUser::query()->orderByDesc('id')->limit(20)->get(),
        ];
    }
}

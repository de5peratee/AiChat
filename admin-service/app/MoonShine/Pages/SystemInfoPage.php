<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\AdminUser;
use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\WorldRecord;
use App\MoonShine\Components\InfoList;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Models\MoonshineUserRole;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\UI\Components\Layout\Box;

/** «О системе»: реальные версии, конфигурация сервисов и факты из БД. */
#[SkipMenu]
final class SystemInfoPage extends Page
{
    public function getTitle(): string
    {
        return 'О системе';
    }

    public function getUriKey(): string
    {
        return 'system-info';
    }

    /**
     * @return list<ComponentContract>
     */
    protected function components(): iterable
    {
        $lastAi = AiRequestRecord::query()->orderByDesc('id')->first();

        return [
            Box::make('Окружение', [InfoList::make('Окружение', [
                ['label' => 'PHP', 'value' => PHP_VERSION],
                ['label' => 'Laravel', 'value' => app()->version()],
                ['label' => 'Окружение', 'value' => (string) app()->environment()],
                ['label' => 'Часовой пояс', 'value' => (string) config('app.timezone')],
                ['label' => 'Локаль админки', 'value' => (string) config('moonshine.locale')],
                ['label' => 'Кеш / очередь', 'value' => config('cache.default').' / '.config('queue.default')],
            ])]),

            Box::make('Сервисы', [InfoList::make('Сервисы', [
                ['label' => 'Авторизация', 'value' => (string) config('services.auth_url')],
                ['label' => 'Миры', 'value' => (string) config('services.world_url')],
                ['label' => 'Чаты', 'value' => (string) config('services.chat_url')],
                ['label' => 'AI-оркестратор', 'value' => (string) config('services.ai_url')],
                ['label' => 'Realtime', 'value' => (string) config('services.realtime_url')],
            ])]),

            Box::make('AI', [InfoList::make('AI', [
                ['label' => 'Последний провайдер', 'value' => $lastAi?->provider ?? '—'],
                ['label' => 'Последняя модель', 'value' => $lastAi?->model ?? '—'],
                ['label' => 'Всего AI-запросов', 'value' => (string) AiRequestRecord::query()->count()],
                ['label' => 'Последний запрос', 'value' => $lastAi?->created_at?->format('d.m.Y H:i') ?? '—'],
            ])]),

            Box::make('Данные и доступ', [InfoList::make('Данные и доступ', [
                ['label' => 'Пользователи', 'value' => (string) PlatformUser::query()->count()],
                ['label' => 'Миры', 'value' => (string) WorldRecord::query()->count()],
                ['label' => 'Чаты', 'value' => (string) ChatRecord::query()->count()],
                ['label' => 'Открытые жалобы', 'value' => (string) ReportRecord::query()->where('status', 'open')->count()],
                ['label' => 'Администраторы', 'value' => (string) AdminUser::query()->count()],
                ['label' => 'Роли', 'value' => MoonshineUserRole::query()->pluck('name')->implode(', ') ?: '—'],
            ])]),
        ];
    }
}

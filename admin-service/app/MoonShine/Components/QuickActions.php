<?php

declare(strict_types=1);

namespace App\MoonShine\Components;

use App\Models\AdminUser;
use MoonShine\Laravel\MoonShineAuth;
use MoonShine\UI\Components\MoonShineComponent;

/**
 * Быстрые действия в сайдбаре: частые операции по категориям.
 * Список строится из реально существующих разделов и роутов.
 */
final class QuickActions extends MoonShineComponent
{
    protected string $view = 'admin.quick-actions';

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        /** @var AdminUser|null $user */
        $user = MoonShineAuth::getGuard()->user();
        $isSuper = $user instanceof AdminUser && $user->isSuperAdmin();

        $resource = fn (string $uri, string $page = 'index'): string => route('moonshine.resource.page', [
            'resourceUri' => $uri,
            'pageUri' => $page,
        ]);

        $groups = [];

        if ($isSuper) {
            $groups[] = [
                'label' => 'Создать', 'icon' => 'plus-circle',
                'items' => [
                    ['label' => 'Администратора', 'icon' => 'user-plus', 'url' => $resource('admins', 'form'), 'hint' => 'Новый доступ в панель'],
                ],
            ];
        }

        $groups[] = [
            'label' => 'Разделы', 'icon' => 'squares-2x2',
            'items' => [
                ['label' => 'Пользователи', 'icon' => 'users', 'url' => $resource('users'), 'hint' => 'Тарифы, 18+, админы'],
                ['label' => 'Жалобы', 'icon' => 'flag', 'url' => $resource('reports'), 'hint' => 'Модерация контента'],
                ['label' => 'Чаты', 'icon' => 'chat-bubble-left-right', 'url' => $resource('chats'), 'hint' => 'Пины, архивы, удаление'],
                ['label' => 'Миры', 'icon' => 'globe-alt', 'url' => $resource('worlds'), 'hint' => 'Доступ, 18+, избранное'],
            ],
        ];

        $groups[] = [
            'label' => 'Мониторинг', 'icon' => 'signal',
            'items' => [
                ['label' => 'Состояние системы', 'icon' => 'heart', 'url' => route('moonshine.page', ['pageUri' => 'health']), 'hint' => 'Сервисы, БД, очередь'],
                ['label' => 'Журнал действий', 'icon' => 'clock', 'url' => $resource('activity'), 'hint' => 'Кто что менял'],
                ['label' => 'AI-запросы', 'icon' => 'cpu-chip', 'url' => $resource('ai-requests'), 'hint' => 'Модели, ошибки, латентность'],
            ],
        ];

        if ($isSuper) {
            $groups[] = [
                'label' => 'Обслуживание', 'icon' => 'wrench-screwdriver',
                'items' => [
                    ['label' => 'Очистить кеш', 'icon' => 'arrow-path', 'url' => null, 'action' => route('admin.system.cache-clear'), 'hint' => 'Кеш приложения админки'],
                ],
            ];
        }

        return ['groups' => $groups];
    }
}

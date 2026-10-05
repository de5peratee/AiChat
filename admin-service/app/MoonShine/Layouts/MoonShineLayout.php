<?php

declare(strict_types=1);

namespace App\MoonShine\Layouts;

use App\Models\AdminUser;
use App\MoonShine\Pages\HealthPage;
use App\MoonShine\Pages\SystemInfoPage;
use App\MoonShine\Resources\Activity\ActivityResource;
use App\MoonShine\Resources\AiProvider\AiProviderResource;
use App\MoonShine\Resources\AiRequest\AiRequestResource;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\CreditsLedger\CreditsLedgerResource;
use App\MoonShine\Resources\Moderation\ModerationResource;
use App\MoonShine\Resources\MoonShineUser\MoonShineUserResource;
use App\MoonShine\Resources\MoonShineUserRole\MoonShineUserRoleResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\Report\ReportResource;
use App\MoonShine\Resources\World\WorldResource;
use MoonShine\AssetManager\Css;
use MoonShine\ColorManager\ColorManager;
use MoonShine\ColorManager\Palettes\SkyPalette;
use MoonShine\Contracts\ColorManager\ColorManagerContract;
use MoonShine\Contracts\ColorManager\PaletteContract;
use MoonShine\Laravel\Layouts\AppLayout;
use MoonShine\Laravel\MoonShineAuth;
use MoonShine\MenuManager\MenuDivider;
use MoonShine\MenuManager\MenuItem;
use MoonShine\UI\Components\Layout\Logo;

final class MoonShineLayout extends AppLayout
{
    /**
     * @var null|class-string<PaletteContract>
     */
    protected ?string $palette = SkyPalette::class;

    protected function assets(): array
    {
        return [
            ...parent::assets(),
            Css::make('/css/admin.css'),
        ];
    }

    /**
     * Навигация по смыслу: плашки-разделы + пункты (без сворачиваемых «папок»).
     *
     * @return list<MoonShine\MenuManager\MenuElement>
     */
    protected function menu(): array
    {
        $user = MoonShineAuth::getGuard()->user();
        $isSuper = $user instanceof AdminUser && $user->isSuperAdmin();

        $system = [];

        if ($isSuper) {
            $system[] = MenuItem::make(MoonShineUserResource::class, 'Администраторы', 'user-circle');
            $system[] = MenuItem::make(MoonShineUserRoleResource::class, 'Роли', 'key');
            $system[] = MenuItem::make(AiProviderResource::class, 'AI-провайдеры', 'cpu-chip');
        }

        $system[] = MenuItem::make(ActivityResource::class, 'Журнал действий', 'clock');
        $system[] = MenuItem::make(HealthPage::class, 'Состояние системы', 'heart');
        $system[] = MenuItem::make(SystemInfoPage::class, 'О системе', 'information-circle');

        return [
            MenuDivider::make('Модерация'),
            MenuItem::make(ReportResource::class, 'Жалобы', 'flag'),
            MenuItem::make(ModerationResource::class, 'Заблокированные', 'shield-exclamation'),

            MenuDivider::make('Контент'),
            MenuItem::make(ChatResource::class, 'Чаты', 'chat-bubble-left-right'),
            MenuItem::make(WorldResource::class, 'Миры', 'globe-alt'),

            MenuDivider::make('Платформа'),
            MenuItem::make(PlatformUserResource::class, 'Пользователи', 'users'),
            MenuItem::make(AiRequestResource::class, 'AI-запросы', 'cpu-chip'),
            MenuItem::make(CreditsLedgerResource::class, 'Кредиты', 'banknotes'),

            MenuDivider::make('Система'),
            ...$system,
        ];
    }

    /** Светлая тема — тёмный логотип, тёмная — перламутровый (см. public/img). */
    protected function getLogoComponent(): Logo
    {
        $logo = Logo::make(
            $this->getHomeUrl(),
            $this->getLogo(),
            $this->getLogo(small: true),
        );

        $logo->darkLogo = asset('img/logo-dark.svg');
        $logo->darkLogoSmall = asset('img/icon-dark.svg');

        return $logo;
    }

    protected function getFooterCopyright(): string
    {
        return '© '.now()->year.' Sopire';
    }

    /**
     * @param  ColorManager  $colorManager
     */
    protected function colors(ColorManagerContract $colorManager): void
    {
        parent::colors($colorManager);
    }
}

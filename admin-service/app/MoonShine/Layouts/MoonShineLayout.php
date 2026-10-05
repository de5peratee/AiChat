<?php

declare(strict_types=1);

namespace App\MoonShine\Layouts;

use App\MoonShine\Resources\AiRequest\AiRequestResource;
use App\MoonShine\Resources\CreditsLedger\CreditsLedgerResource;
use App\MoonShine\Resources\Moderation\ModerationResource;
use App\MoonShine\Resources\PlatformUser\PlatformUserResource;
use App\MoonShine\Resources\Report\ReportResource;
use MoonShine\AssetManager\Css;
use MoonShine\ColorManager\ColorManager;
use MoonShine\ColorManager\Palettes\SkyPalette;
use MoonShine\Contracts\ColorManager\ColorManagerContract;
use MoonShine\Contracts\ColorManager\PaletteContract;
use MoonShine\Laravel\Layouts\AppLayout;
use MoonShine\MenuManager\MenuItem;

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
            Css::make('/css/admin.css')->defer(),
        ];
    }

    protected function menu(): array
    {
        return [
            ...parent::menu(),
            MenuItem::make(ReportResource::class, 'Жалобы', 'flag'),
            MenuItem::make(ModerationResource::class, 'Модерация', 'shield-exclamation'),
            MenuItem::make(PlatformUserResource::class, 'Пользователи', 'users'),
            MenuItem::make(AiRequestResource::class, 'AI-запросы', 'cpu-chip'),
            MenuItem::make(CreditsLedgerResource::class, 'Кредиты', 'banknotes'),
        ];
    }

    /**
     * @param  ColorManager  $colorManager
     */
    protected function colors(ColorManagerContract $colorManager): void
    {
        parent::colors($colorManager);

        // $colorManager->primary('#00000');
    }
}

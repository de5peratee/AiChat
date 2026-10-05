<?php

declare(strict_types=1);

namespace App\Providers;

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
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;

class MoonShineServiceProvider extends ServiceProvider
{
    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $core
            ->resources([
                MoonShineUserResource::class,
                MoonShineUserRoleResource::class,
                ReportResource::class,
                ModerationResource::class,
                ChatResource::class,
                WorldResource::class,
                PlatformUserResource::class,
                AiRequestResource::class,
                CreditsLedgerResource::class,
                ActivityResource::class,
                AiProviderResource::class,
            ])
            ->pages([
                ...$core->getConfig()->getPages(),
                HealthPage::class,
                SystemInfoPage::class,
            ]);
    }
}

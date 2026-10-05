<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AdminActivity;
use App\Models\AdminUser;
use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\Models\CreditsLedgerRecord;
use App\Models\LlmProviderRecord;
use App\Models\ModerationRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\WorldRecord;
use App\Observers\AdminActivityObserver;
use App\Observers\PlatformUserCacheObserver;
use App\Observers\WorldCacheObserver;
use App\Policies\AdminPolicy;
use App\Policies\AiProviderPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;

final class AppServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    private const AUDITED = [
        PlatformUser::class,
        WorldRecord::class,
        ChatRecord::class,
        ReportRecord::class,
        AdminUser::class,
    ];

    /** @var list<class-string> */
    private const POLICY_MODELS = [
        PlatformUser::class,
        WorldRecord::class,
        ChatRecord::class,
        ReportRecord::class,
        AiRequestRecord::class,
        CreditsLedgerRecord::class,
        ModerationRecord::class,
        AdminActivity::class,
        AdminUser::class,
        MoonshineUser::class,
        MoonshineUserRole::class,
    ];

    public function register(): void {}

    public function boot(): void
    {
        // Права: супер-админ (роль Admin) может всё, остальные — только просмотр.
        foreach (self::POLICY_MODELS as $model) {
            Gate::policy($model, AdminPolicy::class);
        }

        // Управление AI-провайдерами — только супер-админ
        Gate::policy(LlmProviderRecord::class, AiProviderPolicy::class);

        // Аудит изменений управляемых сущностей (см. ADMIN.md §Activity).
        foreach (self::AUDITED as $model) {
            $model::observe(AdminActivityObserver::class);
        }

        // Сброс кэша имени/плана/18+ в chat-service после правок пользователя
        PlatformUser::observe(PlatformUserCacheObserver::class);

        // Сброс кэшей мира (chat-service + публичный каталог) после правок мира
        WorldRecord::observe(WorldCacheObserver::class);

        // TICKET-002: общий API-лимит 60/мин (ключ — юзер, иначе IP), честный 429 с Retry-After.
        RateLimiter::for('api', function (Request $request): Limit {
            /** @var array{id: int}|null $user */
            $user = $request->attributes->get('gateway_user');

            return Limit::perMinute(60)
                ->by($user !== null ? 'user:'.$user['id'] : 'ip:'.$request->ip())
                ->response(fn (): JsonResponse => response()->json(
                    ['message' => 'Too many requests.'],
                    429,
                    ['Retry-After' => '60'],
                ));
        });
    }
}

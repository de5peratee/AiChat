<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\AiProvider\Pages;

use App\Models\LlmProviderRecord;
use App\MoonShine\Resources\AiProvider\AiProviderResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Password;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use MoonShine\UI\Fields\Url;

/**
 * Карточка провайдера: полные данные + управление (редактирование, вкл/выкл, дефолт, ping, удаление).
 *
 * @extends DetailPage<AiProviderResource>
 */
final class AiProviderDetailPage extends DetailPage
{
    use TranslatesAdminValues;

    public function getUriKey(): string
    {
        return 'detail';
    }

    protected function fields(): iterable
    {
        return [
            ID::make(),
            Text::make('Slug', 'slug'),
            Text::make('Название', 'name'),

            Text::make('Драйвер', 'driver')
                ->changePreview(fn (string $value): string => $this->providerDriver($value))
                ->badge(fn (string $value): Color => $this->providerDriverColor($value)),

            Text::make('Base URL', 'base_url'),
            Textarea::make('Модели', 'models_text')->readonly(),
            Text::make('Модель по умолчанию', 'default_model'),
            Number::make('Таймаут, с', 'timeout'),

            Text::make('Включён', 'is_enabled')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::SUCCESS : Color::GRAY),
            Text::make('Дефолтный', 'is_default')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::INFO : Color::GRAY),
            Text::make('Токен', 'has_api_key')
                ->changePreview(fn (bool $value): string => $value ? 'Задан (скрыт)' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::SUCCESS : Color::WARNING),

            Date::make('Создан', 'created_at')->format('d.m.Y H:i'),
            Date::make('Обновлён', 'updated_at')->format('d.m.Y H:i'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(
            ActionButton::make('Редактировать')
                ->setUrl(fn (LlmProviderRecord $item): string => route('admin.ai-providers.update', $item->getKey()))
                ->withConfirm(
                    'Редактировать провайдера',
                    'Пустой API-ключ — оставить текущий.',
                    'Сохранить',
                    fields: fn (LlmProviderRecord $item): array => [
                        Text::make('Название', 'name')->default($item->name)->required(),
                        Url::make('Base URL', 'base_url')->default($item->base_url)->nullable(),
                        Password::make('API-ключ', 'api_key')->nullable()->eye()->hint('Пусто — не менять'),
                        Text::make('Модели', 'models')
                            ->default(implode(', ', $item->models_list))
                            ->nullable()
                            ->hint('через запятую'),
                        Text::make('Модель по умолчанию', 'default_model')->default($item->default_model)->nullable(),
                        Number::make('Таймаут, с', 'timeout')->default($item->timeout),
                        Switcher::make('Включён', 'is_enabled')->default($item->is_enabled ? 1 : 0),
                        Switcher::make('Дефолтный', 'is_default')->default($item->is_default ? 1 : 0),
                    ],
                    method: HttpMethod::POST,
                )
                ->primary()
                ->icon('pencil-square'),

            ActionButton::make('Переключить доступность')
                ->setUrl(fn (LlmProviderRecord $item): string => route('admin.ai-providers.toggle', $item->getKey()))
                ->withConfirm('Изменить доступность?', 'Выключенный провайдер недоступен пользователям.', 'Переключить', method: HttpMethod::POST)
                ->secondary()
                ->icon('power'),

            ActionButton::make('Сделать дефолтным')
                ->setUrl(fn (LlmProviderRecord $item): string => route('admin.ai-providers.default', $item->getKey()))
                ->withConfirm('Назначить дефолтным?', 'Предыдущий дефолтный провайдер потеряет статус.', 'Назначить', method: HttpMethod::POST)
                ->primary()
                ->icon('star')
                ->canSee(fn (LlmProviderRecord $item): bool => $item->is_enabled && ! $item->is_default),

            ActionButton::make('Пинг')
                ->setUrl(fn (LlmProviderRecord $item): string => route('admin.ai-providers.ping', $item->getKey()))
                ->withConfirm('Проверить связь?', 'Будет отправлен минимальный запрос к провайдеру (до 10 секунд).', 'Пинговать', method: HttpMethod::POST)
                ->secondary()
                ->icon('signal'),

            ActionButton::make('Удалить')
                ->setUrl(fn (LlmProviderRecord $item): string => route('admin.ai-providers.destroy', $item->getKey()))
                ->withConfirm('Удалить провайдера?', 'Дефолтный провайдер удалить нельзя.', 'Удалить', method: HttpMethod::DELETE)
                ->error()
                ->icon('trash')
                ->canSee(fn (LlmProviderRecord $item): bool => ! $item->is_default),
        );
    }
}

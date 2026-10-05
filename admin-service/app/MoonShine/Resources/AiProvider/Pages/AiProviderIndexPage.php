<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\AiProvider\Pages;

use App\MoonShine\Resources\AiProvider\AiProviderResource;
use App\MoonShine\Resources\Concerns\TranslatesAdminValues;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Password;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Url;

/**
 * Список провайдеров: только данные и фильтры; создание и обслуживание — глобальные кнопки сверху.
 *
 * @extends IndexPage<AiProviderResource>
 */
final class AiProviderIndexPage extends IndexPage
{
    use TranslatesAdminValues;

    public function getUriKey(): string
    {
        return 'index';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Slug', 'slug'),
            Text::make('Название', 'name')->sortable(),

            Text::make('Драйвер', 'driver')
                ->changePreview(fn (string $value): string => $this->providerDriver($value))
                ->badge(fn (string $value): Color => $this->providerDriverColor($value)),

            Text::make('Base URL', 'base_url'),

            Text::make('Модели', 'models_list')
                ->changePreview(fn (array $value): string => count($value).' шт.'),

            Text::make('Включён', 'is_enabled')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::SUCCESS : Color::GRAY),

            Text::make('Дефолтный', 'is_default')
                ->changePreview(fn (bool $value): string => $value ? 'Да' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::INFO : Color::GRAY),

            Text::make('Токен', 'has_api_key')
                ->changePreview(fn (bool $value): string => $value ? 'Задан' : 'Нет')
                ->badge(fn (bool $value): Color => $value ? Color::SUCCESS : Color::WARNING),

            Date::make('Обновлён', 'updated_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make('Драйвер', 'driver')
                ->options([
                    'openai' => 'OpenAI',
                    'openai_compatible' => 'OpenAI-совместимый',
                    'ollama' => 'Ollama',
                    'fake' => 'Fake (dev)',
                ])
                ->nullable(),
            Select::make('Включён', 'is_enabled')->options([1 => 'Да', 0 => 'Нет'])->nullable(),
            Select::make('Дефолтный', 'is_default')->options([1 => 'Да', 0 => 'Нет'])->nullable(),
        ];
    }

    protected function topRightButtons(): ListOf
    {
        return parent::topRightButtons()->add(
            ActionButton::make('Добавить провайдера')
                ->setUrl(route('admin.ai-providers.store'))
                ->withConfirm(
                    'Новый AI-провайдер',
                    'Токен шифруется в ai-orchestrator и после сохранения не отображается.',
                    'Добавить',
                    fields: [
                        Text::make('Slug', 'slug')->required()->hint('латиница, цифры, дефис'),
                        Text::make('Название', 'name')->required(),
                        Select::make('Драйвер', 'driver')->options([
                            'openai' => 'OpenAI',
                            'openai_compatible' => 'OpenAI-совместимый (OpenRouter/OpenCode)',
                            'ollama' => 'Ollama',
                            'fake' => 'Fake (dev/test)',
                        ])->required(),
                        Url::make('Base URL', 'base_url')->nullable()->hint('Обязателен для OpenAI-совместимых'),
                        Password::make('API-ключ', 'api_key')->nullable()->eye()->hint('Пусто — провайдер без токена'),
                        Text::make('Модели', 'models')->nullable()->hint('через запятую, например: gpt-4o-mini, gpt-4o'),
                        Text::make('Модель по умолчанию', 'default_model')->nullable(),
                        Number::make('Таймаут, с', 'timeout')->default(60),
                        Switcher::make('Включён', 'is_enabled')->default(0),
                        Switcher::make('Дефолтный', 'is_default')->default(0),
                    ],
                    method: HttpMethod::POST,
                )
                ->primary()
                ->icon('plus'),

            ActionButton::make('Очистить кеш реестра')
                ->setUrl(route('admin.ai-providers.clear-cache'))
                ->withConfirm('Очистить кеш реестра?', 'Сервисы перечитают список провайдеров.', 'Очистить', method: HttpMethod::POST)
                ->secondary()
                ->icon('arrow-path'),
        );
    }
}

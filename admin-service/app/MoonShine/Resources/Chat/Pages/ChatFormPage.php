<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat\Pages;

use App\MoonShine\Resources\Chat\ChatResource;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * @extends FormPage<ChatResource>
 */
final class ChatFormPage extends FormPage
{
    public function getUriKey(): string
    {
        return 'form';
    }

    public function getTitle(): string
    {
        return 'Чат';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->readonly(),
            Text::make('Название', 'title')->required(),
            Switcher::make('Закреплён', 'is_pinned')->default(1),
            Switcher::make('В архиве', 'is_archived')->default(1),
            Textarea::make('Саммари', 'summary')
                ->nullable()
                ->hint('Краткая память диалога: используется AI при генерации ответов'),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(mixed $item): array
    {
        return [
            'title' => ['required', 'string', 'min:1', 'max:150'],
            'is_pinned' => ['boolean'],
            'is_archived' => ['boolean'],
            'summary' => ['nullable', 'string', 'max:4000'],
        ];
    }
}

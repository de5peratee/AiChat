<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\World\Pages;

use App\MoonShine\Resources\World\WorldResource;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * @extends FormPage<WorldResource>
 */
final class WorldFormPage extends FormPage
{
    public function getUriKey(): string
    {
        return 'form';
    }

    public function getTitle(): string
    {
        return 'Мир';
    }

    protected function fields(): iterable
    {
        return [
            ID::make()->readonly(),
            Text::make('Название', 'title')->required(),
            Text::make('Слоган', 'tagline')->nullable(),

            Select::make('Жанр', 'genre')->options([
                'fantasy' => 'Фэнтези', 'scifi' => 'Sci-Fi', 'cyberpunk' => 'Киберпанк',
                'horror' => 'Хоррор', 'romance' => 'Романтика', 'history' => 'История', 'custom' => 'Свой',
            ])->required(),

            Select::make('Доступ', 'visibility')->options([
                'private' => 'Приватный', 'public' => 'Публичный', 'unlisted' => 'По ссылке',
            ])->required(),

            Text::make('Тон', 'tone')->default('epic')->required(),
            Text::make('Обложка (ссылка)', 'cover_image_url')->nullable()->hint('Можно загрузить файл через сайт — вставьте полученный URL.'),
            Switcher::make('18+', 'nsfw')->default(1),
            Switcher::make('В избранном', 'is_featured')->default(1),
            Textarea::make('Описание', 'description')->required(),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(mixed $item): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'genre' => ['required', 'in:fantasy,scifi,cyberpunk,horror,romance,history,custom'],
            'visibility' => ['required', 'in:private,public,unlisted'],
            'tone' => ['required', 'string', 'max:30'],
            'cover_image_url' => ['nullable', 'url', 'max:2000'],
            'nsfw' => ['boolean'],
            'is_featured' => ['boolean'],
            'description' => ['required', 'string', 'min:10'],
        ];
    }
}

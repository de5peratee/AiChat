<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\WorldRecord;
use Illuminate\Http\RedirectResponse;

final class WorldAdminController extends Controller
{
    public function toggleVisibility(int $world): RedirectResponse
    {
        $record = WorldRecord::query()->findOrFail($world);
        $record->visibility = $record->visibility === 'public' ? 'private' : 'public';
        $record->save();

        return $this->toast($record->visibility === 'public'
            ? "Мир «{$record->title}» опубликован"
            : "Мир «{$record->title}» скрыт из каталога");
    }

    public function toggleNsfw(int $world): RedirectResponse
    {
        $record = WorldRecord::query()->findOrFail($world);
        $record->nsfw = ! $record->nsfw;
        $record->save();

        return $this->toast($record->nsfw
            ? "Мир «{$record->title}» помечен 18+"
            : "С мира «{$record->title}» снята метка 18+");
    }

    public function toggleFeatured(int $world): RedirectResponse
    {
        $record = WorldRecord::query()->findOrFail($world);
        $record->is_featured = ! $record->is_featured;
        $record->save();

        return $this->toast($record->is_featured
            ? "Мир «{$record->title}» добавлен в избранное"
            : "Мир «{$record->title}» убран из избранного");
    }

    private function toast(string $message): RedirectResponse
    {
        return back()->with('toast', ['type' => 'success', 'message' => $message]);
    }
}

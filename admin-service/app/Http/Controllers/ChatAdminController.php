<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChatRecord;
use Illuminate\Http\RedirectResponse;

final class ChatAdminController extends Controller
{
    public function togglePin(int $chat): RedirectResponse
    {
        $record = ChatRecord::query()->findOrFail($chat);
        $record->is_pinned = ! $record->is_pinned;
        $record->save();

        return $this->toast($record->is_pinned
            ? "Чат «{$record->title}» закреплён"
            : "Чат «{$record->title}» откреплён");
    }

    public function toggleArchive(int $chat): RedirectResponse
    {
        $record = ChatRecord::query()->findOrFail($chat);
        $record->is_archived = ! $record->is_archived;
        $record->save();

        return $this->toast($record->is_archived
            ? "Чат «{$record->title}» в архиве"
            : "Чат «{$record->title}» возвращён из архива");
    }

    public function destroy(int $chat): RedirectResponse
    {
        $record = ChatRecord::query()->findOrFail($chat);
        $title = $record->title;
        $record->delete();

        return $this->toast("Чат «{$title}» удалён (soft delete)");
    }

    private function toast(string $message): RedirectResponse
    {
        return back()->with('toast', ['type' => 'success', 'message' => $message]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Models\ChatRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ChatAdminController extends Controller
{
    use AuthorizesAdmin;

    public function togglePin(Request $request, int $chat): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = ChatRecord::query()->findOrFail($chat);
        $record->is_pinned = ! $record->is_pinned;
        $record->save();

        return $this->toast($record->is_pinned
            ? "Чат «{$record->title}» закреплён"
            : "Чат «{$record->title}» откреплён");
    }

    public function toggleArchive(Request $request, int $chat): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = ChatRecord::query()->findOrFail($chat);
        $record->is_archived = ! $record->is_archived;
        $record->save();

        return $this->toast($record->is_archived
            ? "Чат «{$record->title}» в архиве"
            : "Чат «{$record->title}» возвращён из архива");
    }

    public function destroy(Request $request, int $chat): RedirectResponse
    {
        $this->requireSuperAdmin($request);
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

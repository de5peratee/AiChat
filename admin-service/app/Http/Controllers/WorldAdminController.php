<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Models\WorldRecord;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

final class WorldAdminController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(private readonly AdminActivityLogger $logger) {}

    public function toggleVisibility(Request $request, int $world): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = WorldRecord::query()->findOrFail($world);
        $record->visibility = $record->visibility === 'public' ? 'private' : 'public';
        $record->save();

        return $this->toast($record->visibility === 'public'
            ? "Мир «{$record->title}» опубликован"
            : "Мир «{$record->title}» скрыт из каталога");
    }

    public function toggleNsfw(Request $request, int $world): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = WorldRecord::query()->findOrFail($world);
        $record->nsfw = ! $record->nsfw;
        $record->save();

        return $this->toast($record->nsfw
            ? "Мир «{$record->title}» помечен 18+"
            : "С мира «{$record->title}» снята метка 18+");
    }

    public function toggleFeatured(Request $request, int $world): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = WorldRecord::query()->findOrFail($world);
        $record->is_featured = ! $record->is_featured;
        $record->save();

        return $this->toast($record->is_featured
            ? "Мир «{$record->title}» добавлен в избранное"
            : "Мир «{$record->title}» убран из избранного");
    }

    /** Удаление мира (TICKET-034): force — вместе с чатами, через world-service. */
    public function destroy(Request $request, int $world): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = WorldRecord::query()->findOrFail($world);

        try {
            $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                ->timeout(10)
                ->acceptJson()
                ->delete(rtrim((string) config('services.world_url'), '/')."/api/v1/internal/worlds/{$world}");
        } catch (Throwable $e) {
            return $this->toast('Не удалось удалить мир: '.$e->getMessage(), 'error');
        }

        if ($response->failed()) {
            return $this->toast('Не удалось удалить мир: HTTP '.$response->status(), 'error');
        }

        $chatsDeleted = (int) $response->json('data.chats_deleted', 0);
        $this->logger->log('world_deleted', "Удалён мир «{$record->title}» (чатов: {$chatsDeleted})", meta: [
            'world_id' => $world,
            'chats_deleted' => $chatsDeleted,
        ]);

        return $this->toast($chatsDeleted > 0
            ? "Мир «{$record->title}» удалён вместе с чатами ({$chatsDeleted})"
            : "Мир «{$record->title}» удалён");
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        return back()->with('toast', ['type' => $type, 'message' => $message]);
    }
}

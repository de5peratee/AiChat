<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Models\PlatformUser;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class PlatformUserAdminController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(private readonly AdminActivityLogger $logger) {}

    public function togglePlan(Request $request, int $user): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = PlatformUser::query()->findOrFail($user);
        $record->plan = $record->plan === 'pro' ? 'free' : 'pro';
        $record->save();

        return $this->toast("Тариф пользователя #{$record->getKey()}: {$record->plan}");
    }

    public function toggleAge(Request $request, int $user): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = PlatformUser::query()->findOrFail($user);
        $record->age_confirmed = ! $record->age_confirmed;
        $record->save();

        return $this->toast($record->age_confirmed
            ? "Пользователь #{$record->getKey()}: 18+ подтверждён"
            : "Пользователь #{$record->getKey()}: 18+ снят");
    }

    public function toggleAdmin(Request $request, int $user): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = PlatformUser::query()->findOrFail($user);
        $record->is_admin = ! $record->is_admin;
        $record->save();

        return $this->toast($record->is_admin
            ? "Пользователь #{$record->getKey()} назначен админом"
            : "Пользователь #{$record->getKey()} лишён админ-прав");
    }

    /** Сброс пароля: временный пароль показывается один раз в тосте. */
    public function resetPassword(Request $request, int $user): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $record = PlatformUser::query()->findOrFail($user);

        $password = Str::password(12);
        $record->password = $password;
        $record->save();

        $this->logger->log('password_reset', "Сброшен пароль пользователя #{$record->getKey()}", $record);

        return back()->with('toast', [
            'type' => 'warning',
            'message' => "Новый пароль пользователя #{$record->getKey()}: {$password} — скопируйте сейчас, больше он не покажется.",
        ]);
    }

    private function toast(string $message): RedirectResponse
    {
        return back()->with('toast', ['type' => 'success', 'message' => $message]);
    }
}

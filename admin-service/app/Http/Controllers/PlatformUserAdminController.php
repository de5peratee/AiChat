<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PlatformUser;
use Illuminate\Http\RedirectResponse;

final class PlatformUserAdminController extends Controller
{
    public function togglePlan(int $user): RedirectResponse
    {
        $record = PlatformUser::query()->findOrFail($user);
        $record->plan = $record->plan === 'pro' ? 'free' : 'pro';
        $record->save();

        return $this->toast("Тариф пользователя #{$record->getKey()}: {$record->plan}");
    }

    public function toggleAge(int $user): RedirectResponse
    {
        $record = PlatformUser::query()->findOrFail($user);
        $record->age_confirmed = ! $record->age_confirmed;
        $record->save();

        return $this->toast($record->age_confirmed
            ? "Пользователь #{$record->getKey()}: 18+ подтверждён"
            : "Пользователь #{$record->getKey()}: 18+ снят");
    }

    public function toggleAdmin(int $user): RedirectResponse
    {
        $record = PlatformUser::query()->findOrFail($user);
        $record->is_admin = ! $record->is_admin;
        $record->save();

        return $this->toast($record->is_admin
            ? "Пользователь #{$record->getKey()} назначен админом"
            : "Пользователь #{$record->getKey()} лишён админ-прав");
    }

    private function toast(string $message): RedirectResponse
    {
        return back()->with('toast', ['type' => 'success', 'message' => $message]);
    }
}

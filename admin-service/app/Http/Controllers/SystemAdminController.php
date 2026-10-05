<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

final class SystemAdminController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(private readonly AdminActivityLogger $logger) {}

    /** Сброс кеша приложения админки (файловый стор). */
    public function clearCache(Request $request): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        Artisan::call('cache:clear');
        $this->logger->log('cache_cleared', 'Очищен кеш приложения админки');

        return back()->with('toast', ['type' => 'success', 'message' => 'Кеш очищен']);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ReportModerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class ReportAdminController extends Controller
{
    public function __construct(private readonly ReportModerator $moderator) {}

    public function moderate(Request $request, int $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,rejected'],
        ]);

        try {
            $this->moderator->moderate($report, $validated['status']);
            $message = $validated['status'] === 'approved'
                ? 'Жалоба принята: контент скрыт.'
                : 'Жалоба отклонена: скрытие пересчитано.';
        } catch (Throwable $e) {
            return back()->withErrors(['moderation' => 'Не удалось: '.$e->getMessage()]);
        }

        return back()->with('success', $message);
    }
}

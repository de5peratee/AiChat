<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ReportRecord;
use App\Services\ReportModerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class ReportAdminController extends Controller
{
    public function __construct(private readonly ReportModerator $moderator) {}

    /** Ручка для API/тестов: статус передаётся в теле. */
    public function moderate(Request $request, int $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,rejected'],
        ]);

        return $this->run($report, $validated['status']);
    }

    /** Действие «Принять» из ресурса жалоб (MoonShine). */
    public function approve(int $report): RedirectResponse
    {
        return $this->run($report, 'approved');
    }

    /** Действие «Отклонить» из ресурса жалоб (MoonShine). */
    public function reject(int $report): RedirectResponse
    {
        return $this->run($report, 'rejected');
    }

    /** Вернуть жалобу в работу (повторная модерация). */
    public function reopen(int $report): RedirectResponse
    {
        $record = ReportRecord::query()->findOrFail($report);
        $record->status = 'open';
        $record->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Жалоба #{$record->getKey()} возвращена в работу",
        ]);
    }

    private function run(int $report, string $status): RedirectResponse
    {
        try {
            $this->moderator->moderate($report, $status);
            $message = $status === 'approved'
                ? 'Жалоба принята: контент скрыт.'
                : 'Жалоба отклонена: скрытие пересчитано.';
        } catch (Throwable $e) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'Не удалось: '.$e->getMessage(),
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => $message,
        ]);
    }
}

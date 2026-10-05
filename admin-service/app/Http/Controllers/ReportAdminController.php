<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Models\ReportRecord;
use App\Services\AdminActivityLogger;
use App\Services\ReportModerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

final class ReportAdminController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        private readonly ReportModerator $moderator,
        private readonly AdminActivityLogger $logger,
    ) {}

    /** Ручка для API/тестов: статус передаётся в теле. */
    public function moderate(Request $request, int $report): RedirectResponse
    {
        $this->requireAdmin($request);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,rejected'],
        ]);

        return $this->run($report, $validated['status']);
    }

    /** Действие «Принять» из ресурса жалоб (MoonShine). */
    public function approve(Request $request, int $report): RedirectResponse
    {
        $this->requireAdmin($request);

        return $this->run($report, 'approved');
    }

    /** Действие «Отклонить» из ресурса жалоб (MoonShine). */
    public function reject(Request $request, int $report): RedirectResponse
    {
        $this->requireAdmin($request);

        return $this->run($report, 'rejected');
    }

    /** Вернуть жалобу в работу (повторная модерация). */
    public function reopen(Request $request, int $report): RedirectResponse
    {
        $this->requireAdmin($request);
        $record = ReportRecord::query()->findOrFail($report);
        $record->status = 'open';
        $record->save();

        $this->logger->log('report_reopened', "Жалоба #{$record->getKey()} возвращена в работу", $record);

        return $this->toast("Жалоба #{$record->getKey()} возвращена в работу", 'success');
    }

    private function run(int $report, string $status): RedirectResponse
    {
        try {
            $this->moderator->moderate($report, $status);
            $message = $status === 'approved'
                ? 'Жалоба принята: контент скрыт.'
                : 'Жалоба отклонена: скрытие пересчитано.';
        } catch (Throwable $e) {
            return $this->toast('Не удалось: '.$e->getMessage(), 'error');
        }

        $this->logger->log('report_'.$status, "Жалоба #{$report}: {$message}", meta: ['status' => $status]);

        return $this->toast($message, 'success');
    }

    private function toast(string $message, string $type): RedirectResponse
    {
        return back()->with('toast', ['type' => $type, 'message' => $message]);
    }
}

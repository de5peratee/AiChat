<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Report;
use Illuminate\Support\Facades\Log;

/**
 * Жалобы (TICKET-023): единая таблица в chat-service, скрытие world/persona —
 * через internal-вызов world-service (кэш не нужен: редко).
 */
final class ReportService
{
    public function __construct(private readonly WorldClient $worlds) {}

    /** @return array{report: Report, hidden: bool} */
    public function create(int $reporterId, string $subjectType, int $subjectId, string $reason, ?string $details): array
    {
        $report = Report::create([
            'reporter_id' => $reporterId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'reason' => $reason,
            'details' => $details,
            'status' => 'open',
        ]);

        return ['report' => $report, 'hidden' => $this->applyThreshold($subjectType, $subjectId)];
    }

    /** Approve: контент остаётся скрытым; Reject: пересчитываем и, если ниже порога, возвращаем. */
    public function moderate(Report $report, string $status): Report
    {
        $report->update(['status' => $status]);
        $this->applyThreshold($report->subject_type, (int) $report->subject_id);

        return $report;
    }

    private function applyThreshold(string $subjectType, int $subjectId): bool
    {
        if (! in_array($subjectType, ['world', 'persona'], true)) {
            return false;
        }

        $count = Report::where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->whereIn('status', ['open', 'approved'])
            ->count();
        $hidden = $count >= (int) config('moderation.reports_hide_threshold');

        $ok = $subjectType === 'world'
            ? $this->worlds->setWorldHidden($subjectId, $hidden)
            : $this->worlds->setPersonaHidden($subjectId, $hidden);

        if (! $ok) {
            Log::warning('chat.report_hide_failed', ['subject' => "{$subjectType}:{$subjectId}", 'hidden' => $hidden]);
        }

        return $hidden;
    }

    /** Демо-данные и аналитика: сколько открытых жалоб на контент. */
    public function openCount(string $subjectType, int $subjectId): int
    {
        return Report::where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->whereIn('status', ['open', 'approved'])
            ->count();
    }
}

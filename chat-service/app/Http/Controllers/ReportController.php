<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Жалобы на контент + админ-модерация. */
final class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function store(Request $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $validated = $request->validate([
            'subject_type' => ['required', 'string', Rule::in(Report::SUBJECTS)],
            'subject_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', Rule::in(Report::REASONS)],
            'details' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        // Чат/сообщение можно жаловать только участнику (чужой private не утекает)
        if (in_array($validated['subject_type'], ['chat', 'message'], true)) {
            $chatId = $validated['subject_type'] === 'chat'
                ? (int) $validated['subject_id']
                : (int) Message::whereKey($validated['subject_id'])->value('chat_id');
            $chat = Chat::find($chatId);
            if ($chat === null || Gate::forUser($identity)->denies('view', $chat)) {
                throw ValidationException::withMessages(['subject_id' => ['Чат недоступен.']]);
            }
        }

        $result = $this->reports->create(
            $identity->id,
            $validated['subject_type'],
            (int) $validated['subject_id'],
            $validated['reason'],
            $validated['details'] ?? null,
        );

        return response()->json(['data' => [
            'id' => $result['report']->id,
            'status' => $result['report']->status,
            'hidden' => $result['hidden'],
        ]], 201);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $validated = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(Report::STATUSES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $reports = Report::query()
            ->when(! empty($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $reports->getCollection()->map(fn (Report $report): array => [
                'id' => $report->id,
                'reporter_id' => $report->reporter_id,
                'subject_type' => $report->subject_type,
                'subject_id' => $report->subject_id,
                'reason' => $report->reason,
                'details' => $report->details,
                'status' => $report->status,
                'created_at' => $report->created_at?->toIso8601String(),
            ]),
            'meta' => ['total' => $reports->total(), 'current_page' => $reports->currentPage(), 'last_page' => $reports->lastPage()],
        ]);
    }

    public function moderate(Request $request, Report $report): JsonResponse
    {
        $this->requireAdmin($request);
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['approved', 'rejected'])],
        ]);
        $updated = $this->reports->moderate($report, $validated['status']);

        return response()->json(['data' => ['id' => $updated->id, 'status' => $updated->status]]);
    }

    /** Internal-ручка для админ-панели (MoonShine): модерация жалобы с порогом скрытия. */
    public function internalModerate(Request $request, Report $report): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['approved', 'rejected'])],
        ]);
        $updated = $this->reports->moderate($report, $validated['status']);

        return response()->json(['data' => ['id' => $updated->id, 'status' => $updated->status]]);
    }

    private function requireAdmin(Request $request): void
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $identity->isAdmin) {
            abort(403);
        }
    }
}

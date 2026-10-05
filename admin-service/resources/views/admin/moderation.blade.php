@php
    /** @var \Illuminate\Support\Collection $reports */
    $chip = static fn (string $status): string => match ($status) {
        'approved' => 'bg-emerald-500/15 text-emerald-600',
        'rejected' => 'bg-slate-500/15 text-slate-600',
        default => 'bg-amber-500/15 text-amber-600',
    };
@endphp

<x-moonshine::layout>
    <x-moonshine::layout.content>
        @if (session('success'))
            <x-moonshine::alert type="success" class="mb-4">{{ session('success') }}</x-moonshine::alert>
        @endif
        @if ($errors->any())
            <x-moonshine::alert type="error" class="mb-4">{{ $errors->first() }}</x-moonshine::alert>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <x-moonshine::layout.box>
                <div class="text-sm opacity-70">Открытых жалоб</div>
                <div class="text-2xl font-semibold">{{ $openReports }}</div>
            </x-moonshine::layout.box>
            <x-moonshine::layout.box>
                <div class="text-sm opacity-70">Заблокировано модерацией</div>
                <div class="text-2xl font-semibold">{{ $flaggedCount }}</div>
            </x-moonshine::layout.box>
            <x-moonshine::layout.box>
                <div class="text-sm opacity-70">Пользователей на странице</div>
                <div class="text-2xl font-semibold">{{ $users->count() }}</div>
            </x-moonshine::layout.box>
        </div>

        <x-moonshine::layout.box title="Жалобы">
            <div class="overflow-x-auto">
                <table class="table w-full text-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Контент</th>
                            <th>Причина</th>
                            <th>Детали</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reports as $report)
                            <tr>
                                <td>{{ $report->id }}</td>
                                <td class="whitespace-nowrap">{{ $report->subject_type }}#{{ $report->subject_id }}</td>
                                <td>{{ $report->reason }}</td>
                                <td class="max-w-xs truncate">{{ $report->details }}</td>
                                <td>
                                    <span class="rounded-full px-2 py-0.5 text-xs {{ $chip($report->status) }}">{{ $report->status }}</span>
                                </td>
                                <td>
                                    @if ($report->status === 'open')
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('admin.reports.moderate', $report->id) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="approved">
                                                <button class="btn btn-primary" type="submit">Принять</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.reports.moderate', $report->id) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="rejected">
                                                <button class="btn btn-secondary" type="submit">Отклонить</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="opacity-60">обработано</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center opacity-60 py-6">Жалоб пока нет — хороший знак.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-moonshine::layout.box>

        <x-moonshine::layout.box title="Последние flagged-сообщения" class="mt-6">
            <div class="overflow-x-auto">
                <table class="table w-full text-sm">
                    <thead><tr><th>#</th><th>Чат</th><th>Флаг</th><th>Score</th><th>Итог</th><th>Время</th></tr></thead>
                    <tbody>
                        @forelse ($moderations as $row)
                            <tr>
                                <td>{{ $row->id }}</td>
                                <td>{{ $row->chat_id ?? '—' }}</td>
                                <td>{{ $row->flag }}</td>
                                <td>{{ number_format((float) $row->score, 2) }}</td>
                                <td>{{ $row->action }}</td>
                                <td class="whitespace-nowrap">{{ $row->created_at?->format('d.m H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center opacity-60 py-6">Модерация не срабатывала.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-moonshine::layout.box>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-6">
            <x-moonshine::layout.box title="AI-запросы">
                <table class="table w-full text-xs">
                    <tbody>
                        @forelse ($aiRequests as $row)
                            <tr>
                                <td>{{ $row->purpose }}</td>
                                <td>{{ $row->model }}</td>
                                <td>{{ $row->status }}</td>
                                <td>{{ $row->latency_ms }}мс</td>
                            </tr>
                        @empty
                            <tr><td class="opacity-60">Нет данных</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-moonshine::layout.box>

            <x-moonshine::layout.box title="Движения кредитов">
                <table class="table w-full text-xs">
                    <tbody>
                        @forelse ($credits as $row)
                            <tr>
                                <td>#{{ $row->user_id }}</td>
                                <td>{{ $row->delta > 0 ? '+' : '' }}{{ $row->delta }}</td>
                                <td>{{ $row->reason }}</td>
                                <td>→ {{ $row->balance_after }}</td>
                            </tr>
                        @empty
                            <tr><td class="opacity-60">Нет данных</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-moonshine::layout.box>

            <x-moonshine::layout.box title="Пользователи">
                <table class="table w-full text-xs">
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>#{{ $user->id }}</td>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->plan }}</td>
                                <td>{{ $user->is_admin ? 'admin' : '' }}</td>
                            </tr>
                        @empty
                            <tr><td class="opacity-60">Нет данных</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-moonshine::layout.box>
        </div>
    </x-moonshine::layout.content>
</x-moonshine::layout>

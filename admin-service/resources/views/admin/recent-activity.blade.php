@php
  $actionColors = [
    'created' => 'var(--ms-cm-success)',
    'updated' => 'var(--ms-cm-primary)',
    'deleted' => 'var(--ms-cm-error)',
    'report_approved' => 'var(--ms-cm-warning)',
    'report_rejected' => 'var(--ms-cm-error)',
    'report_reopened' => 'var(--ms-cm-info)',
    'credits_topup' => 'var(--ms-cm-success)',
    'password_reset' => 'var(--ms-cm-warning)',
    'cache_cleared' => 'var(--ms-cm-secondary)',
  ];
@endphp

<p class="mb-2 text-xs opacity-60">Всего записей: {{ $total }}</p>
@if ($items->isEmpty())
  <p class="text-sm opacity-60">Действий пока нет — журнал заполнится при изменениях в админке.</p>
@else
  <div class="space-y-2">
    @foreach ($items as $item)
      <div class="flex items-start gap-3 text-sm">
        <span class="mt-1.5 inline-block h-2 w-2 shrink-0 rounded-full" style="background: {{ $actionColors[$item->action] ?? 'var(--ms-cm-secondary)' }}"></span>
        <div class="min-w-0 flex-1">
          <p>{{ $item->description }}</p>
          <p class="text-xs opacity-60">
            {{ $item->user_name }} · {{ $item->created_at?->format('d.m.Y H:i') }}
            @if ($item->ip) · {{ $item->ip }} @endif
          </p>
        </div>
      </div>
    @endforeach
  </div>
@endif

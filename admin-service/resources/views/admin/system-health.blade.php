@php
  $statusMeta = [
    'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
    'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
    'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
  ];
@endphp

<div class="space-elements">
  <div class="flex flex-wrap items-center gap-3">
    <span class="inline-flex items-center gap-2 rounded-lg px-2.5 py-1 text-sm font-semibold text-white" style="background: {{ $statusMeta[$overall]['color'] }}">
      {{ $statusMeta[$overall]['label'] }}
    </span>
    <span class="text-sm">
      Здоровы: <b>{{ $summary['healthy'] }}</b>
      · Предупреждения: <b>{{ $summary['warning'] }}</b>
      · Критично: <b>{{ $summary['critical'] }}</b>
    </span>
    <span class="text-xs opacity-60">проверено в {{ $checkedAt }}</span>
    <a href="?fresh=1" class="btn btn-primary ml-auto">Проверить снова</a>
  </div>

  @if ($summary['problems'] > 0)
    <div class="rounded-lg border p-3 text-sm font-medium" style="border-color: var(--ms-cm-error); color: var(--ms-cm-error)">
      Проблемных проверок: {{ $summary['problems'] }} — они подняты в начало списка.
    </div>
  @endif

  @foreach ($groups as $group => $items)
    <div class="space-y-2">
      <p class="font-semibold">{{ $group }}</p>

      @foreach ($items as $check)
        @php $meta = $statusMeta[$check['status']]; @endphp
        <div
          class="flex items-start gap-3 rounded-lg border p-3"
          style="border-color: {{ $check['status'] === 'healthy' ? 'rgb(148 163 184 / 0.35)' : $meta['color'] }}"
        >
          <span class="mt-0.5 shrink-0 rounded px-2 py-0.5 text-xs font-semibold text-white" style="background: {{ $meta['color'] }}">
            {{ $meta['label'] }}
          </span>
          <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
              <span class="font-medium">{{ $check['label'] }}</span>
              <span class="shrink-0 text-xs opacity-60">{{ $check['ms'] !== null ? $check['ms'].' ms' : '' }}</span>
            </div>
            <div class="text-sm">{{ $check['value'] }}</div>
            <div class="truncate text-xs opacity-60" title="{{ $check['detail'] }}">{{ $check['detail'] }}</div>
          </div>
        </div>
      @endforeach
    </div>
  @endforeach
</div>

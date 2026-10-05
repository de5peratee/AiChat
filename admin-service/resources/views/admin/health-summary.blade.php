@php
  $statusMeta = [
    'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
    'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
    'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
  ];
@endphp

<div class="flex flex-wrap items-center gap-2 text-sm">
  <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 font-semibold text-white" style="background: {{ $statusMeta[$overall]['color'] }}">
    {{ $statusMeta[$overall]['label'] }}
  </span>

  @if (empty($problems))
    <span class="opacity-70">Все проверки в норме ({{ $summary['total'] }})</span>
  @else
    <span class="opacity-70">Проблем: {{ $summary['problems'] }} из {{ $summary['total'] }}:</span>
    @foreach ($problems as $problem)
      <span class="rounded-lg px-2 py-0.5 text-xs font-medium text-white" style="background: {{ $statusMeta[$problem['status']]['color'] }}" title="{{ $problem['detail'] }}">
        {{ $problem['label'] }}: {{ $problem['value'] }}
      </span>
    @endforeach
  @endif

  <a href="{{ route('moonshine.page', ['pageUri' => 'health']) }}" class="ml-auto text-xs" style="color: var(--ms-cm-primary)">Подробнее →</a>
</div>

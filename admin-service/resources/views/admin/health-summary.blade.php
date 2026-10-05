@php
  $statusMeta = [
    'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
    'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
    'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
  ];
@endphp

<div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
  <span class="inline-flex items-center gap-2 font-semibold">
    <span class="inline-block h-2.5 w-2.5 rounded-full" style="background: {{ $statusMeta[$overall]['color'] }}"></span>
    {{ $statusMeta[$overall]['label'] }}
  </span>

  @if (empty($problems))
    <span class="opacity-70">все проверки в норме ({{ $summary['total'] }})</span>
  @else
    <span class="opacity-70">проблемы:</span>
    @foreach ($problems as $problem)
      <span class="inline-flex items-center gap-1.5" title="{{ $problem['detail'] }}">
        <span class="inline-block h-2 w-2 rounded-full" style="background: {{ $statusMeta[$problem['status']]['color'] }}"></span>
        {{ $problem['label'] }}: <b>{{ $problem['value'] }}</b>
      </span>
    @endforeach
  @endif

  <a href="{{ route('moonshine.page', ['pageUri' => 'health']) }}" class="ml-auto text-xs" style="color: var(--ms-cm-primary)">Подробнее →</a>
</div>

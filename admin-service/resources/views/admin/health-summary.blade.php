<div class="flex flex-wrap items-center gap-2">
  @php
    $statusMeta = [
      'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
      'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
      'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
    ];
  @endphp

  @foreach ($checks as $check)
    <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1 text-xs dark:border-gray-700" title="{{ $check['detail'] }}">
      <span class="inline-block h-2 w-2 rounded-full" style="background: {{ $statusMeta[$check['status']]['color'] }}"></span>
      {{ $check['label'] }}: {{ $check['value'] }}
    </span>
  @endforeach

  <a href="{{ route('moonshine.page', ['pageUri' => 'health']) }}" class="text-xs" style="color: var(--ms-cm-primary)">Подробнее →</a>
</div>

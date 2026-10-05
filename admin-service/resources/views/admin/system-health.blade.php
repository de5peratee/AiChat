<div class="space-elements">
  @php
    $statusMeta = [
      'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
      'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
      'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
    ];
  @endphp

  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2">
      <span class="inline-block h-3 w-3 rounded-full" style="background: {{ $statusMeta[$overall]['color'] }}"></span>
      <span class="font-semibold">Общий статус: {{ $statusMeta[$overall]['label'] }}</span>
      <span class="text-xs opacity-60">проверено в {{ $checkedAt }}</span>
    </div>
    <a href="?fresh=1" class="btn btn-primary">Проверить снова</a>
  </div>

  <div class="space-y-2">
    @foreach ($checks as $check)
      <div class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <span class="mt-1.5 inline-block h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $statusMeta[$check['status']]['color'] }}"></span>
        <div class="min-w-0 flex-1">
          <div class="flex items-center justify-between gap-2">
            <span class="font-medium">{{ $check['label'] }}</span>
            <span class="text-xs opacity-60">{{ $check['ms'] !== null ? $check['ms'].' ms' : '' }}</span>
          </div>
          <div class="text-sm">{{ $check['value'] }}</div>
          <div class="truncate text-xs opacity-60" title="{{ $check['detail'] }}">{{ $check['detail'] }}</div>
        </div>
      </div>
    @endforeach
  </div>
</div>

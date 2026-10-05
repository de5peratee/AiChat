@php
  $statusMeta = [
    'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
    'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
    'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
  ];
@endphp

<div class="space-elements">
  <div class="flex flex-wrap items-center gap-3">
    <span class="inline-flex items-center gap-2 text-sm font-semibold">
      <span class="inline-block h-2.5 w-2.5 rounded-full" style="background: {{ $statusMeta[$overall]['color'] }}"></span>
      {{ $statusMeta[$overall]['label'] }}
    </span>
    <span class="text-sm opacity-70">
      Здоровы: <b>{{ $summary['healthy'] }}</b>
      · Предупреждения: <b>{{ $summary['warning'] }}</b>
      · Ошибки: <b>{{ $summary['critical'] }}</b>
    </span>
    <span class="text-xs opacity-60">обновлено {{ $checkedAt }}</span>
    <a href="?fresh=1" class="btn btn-primary ml-auto">Проверить снова</a>
  </div>

  <div class="grid gap-x-8 gap-y-5 lg:grid-cols-2">
    @foreach ($groups as $group => $items)
      <div>
        <p class="mb-2 font-semibold">{{ $group }}</p>
        <div class="space-y-2">
          @foreach ($items as $check)
            @php
              $meta = $statusMeta[$check['status']];
              $isProblem = $check['status'] !== 'healthy';
            @endphp
            <div class="flex items-start gap-2.5 text-sm">
              <span class="mt-1.5 inline-block h-2 w-2 shrink-0 rounded-full" style="background: {{ $meta['color'] }}" title="{{ $meta['label'] }}"></span>
              <span class="min-w-0 flex-1">
                <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                  <span class="font-medium">{{ $check['label'] }}</span>
                  <span class="text-right" @if ($isProblem) style="color: {{ $meta['color'] }}" @endif>
                    {{ $check['value'] }}
                    @if ($check['ms'] !== null)
                      <span class="text-xs opacity-60">{{ $check['ms'] }} ms</span>
                    @endif
                  </span>
                </span>
                <span class="block truncate text-xs opacity-60" title="{{ $check['detail'] }}">{{ $check['detail'] }}</span>
              </span>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</div>

@php
  $statusMeta = [
    'healthy' => ['label' => 'Healthy', 'color' => 'var(--ms-cm-success)'],
    'warning' => ['label' => 'Warning', 'color' => 'var(--ms-cm-warning)'],
    'critical' => ['label' => 'Critical', 'color' => 'var(--ms-cm-error)'],
  ];
@endphp

<div class="space-elements">
  <div class="flex flex-wrap items-center gap-4 text-sm">
    <span class="flex items-center gap-4 font-semibold">
      <span style="display:inline-block;width:10px;height:10px;border-radius:9999px;background:{{ $statusMeta[$overall]['color'] }}"></span>
      {{ $statusMeta[$overall]['label'] }}
    </span>
    <span class="opacity-70">
      Здоровы: <b>{{ $summary['healthy'] }}</b>
      · Предупреждения: <b>{{ $summary['warning'] }}</b>
      · Ошибки: <b>{{ $summary['critical'] }}</b>
    </span>
    <span class="opacity-60" style="font-size:.75rem">обновлено {{ $checkedAt }}</span>
    <a href="?fresh=1" class="btn btn-primary" style="margin-left:auto">Проверить снова</a>
  </div>

  <x-moonshine::layout.grid :gap="4">
    @foreach ($groups as $group => $items)
      <x-moonshine::layout.column :colSpan="6" :adaptiveColSpan="12">
        <div class="box">
          <h2 class="box-title">{{ $group }}</h2>
          <div class="space-y-3">
            @foreach ($items as $check)
              @php
                $meta = $statusMeta[$check['status']];
                $isProblem = $check['status'] !== 'healthy';
              @endphp
              <div class="flex items-start gap-4">
                <span
                  style="display:inline-block;width:8px;height:8px;border-radius:9999px;margin-top:6px;background:{{ $meta['color'] }}"
                  title="{{ $meta['label'] }}"
                ></span>
                <span style="min-width:0;flex:1">
                  <span class="flex flex-wrap items-baseline gap-4" style="justify-content:space-between">
                    <span class="font-semibold">{{ $check['label'] }}</span>
                    <span style="text-align:right;{{ $isProblem ? 'color:'.$meta['color'].';font-weight:600' : 'opacity:.8' }}">
                      {{ $check['value'] }}
                      @if ($check['ms'] !== null)
                        <span class="opacity-60" style="font-size:.75rem">{{ $check['ms'] }} ms</span>
                      @endif
                    </span>
                  </span>
                  <span class="block truncate opacity-60" style="font-size:.75rem" title="{{ $check['detail'] }}">{{ $check['detail'] }}</span>
                </span>
              </div>
            @endforeach
          </div>
        </div>
      </x-moonshine::layout.column>
    @endforeach
  </x-moonshine::layout.grid>
</div>

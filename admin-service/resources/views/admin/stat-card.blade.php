<x-moonshine::layout.column :colSpan="$columnSpanValue" :adaptiveColSpan="$adaptiveColumnSpanValue" class="h-full">
  @if ($url)
    <a href="{{ $url }}" class="box flex h-full flex-col p-4 transition hover:opacity-90" style="min-height:7rem">
  @else
    <div class="box flex h-full flex-col p-4" style="min-height:7rem">
  @endif
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs uppercase tracking-wide opacity-60">{{ $label }}</span>
        <x-moonshine::icon :icon="$icon" />
      </div>
      <p class="mt-1 text-2xl font-semibold leading-tight">{{ $value }}</p>
      <div class="mt-auto text-xs">
        @if ($delta)
          <p style="color: {{ $positive ? 'var(--ms-cm-success)' : 'var(--ms-cm-error)' }}">
            {{ $positive ? '↑' : '↓' }} {{ $delta }}
          </p>
        @endif
        @if ($hint)
          <p class="opacity-60">{{ $hint }}</p>
        @endif
      </div>
  @if ($url)
    </a>
  @else
    </div>
  @endif
</x-moonshine::layout.column>

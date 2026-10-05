<div class="space-y-2">
  @foreach ($rows as $row)
    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-gray-100 pb-2 last:border-0 dark:border-gray-800">
      <span class="text-sm opacity-70">{{ $row['label'] }}</span>
      <span class="text-sm font-medium text-right">
        {{ $row['value'] }}
        @if (! empty($row['detail']))
          <span class="block text-xs font-normal opacity-60">{{ $row['detail'] }}</span>
        @endif
      </span>
    </div>
  @endforeach
</div>

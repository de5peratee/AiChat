@foreach ($groups as $group)
  <div class="mb-3">
    <p class="mb-1 px-1 text-xs uppercase tracking-wide opacity-60">{{ $group['label'] }}</p>
    @foreach ($group['items'] as $item)
      @if (! empty($item['action']))
        <form method="POST" action="{{ $item['action'] }}" onsubmit="return confirm('{{ $item['hint'] ?? $item['label'] }}?')">
          @csrf
          <button type="submit" class="menu-item" title="{{ $item['hint'] ?? '' }}">
            <x-moonshine::icon :icon="$item['icon']" />
            <span>{{ $item['label'] }}</span>
          </button>
        </form>
      @else
        <a href="{{ $item['url'] }}" class="menu-item" title="{{ $item['hint'] ?? '' }}">
          <x-moonshine::icon :icon="$item['icon']" />
          <span>{{ $item['label'] }}</span>
        </a>
      @endif
    @endforeach
  </div>
@endforeach

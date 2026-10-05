<ul class="menu-list">
  <li class="menu-item">
    <span class="menu-button" style="cursor: default">
      <div class="menu-icon"><x-moonshine::icon icon="bolt" /></div>
      <span class="menu-text">Быстрые действия</span>
    </span>
  </li>

  @foreach ($groups as $group)
    <li class="menu-item">
      <span class="menu-button" style="cursor: default; opacity: .65">
        <div class="menu-icon"><x-moonshine::icon :icon="$group['icon'] ?? 'folder'" /></div>
        <span class="menu-text">{{ $group['label'] }}</span>
      </span>
    </li>

    @foreach ($group['items'] as $item)
      <li class="menu-item">
        @if (! empty($item['action']))
          <form method="POST" action="{{ $item['action'] }}" style="display: contents" onsubmit="return confirm('{{ $item['hint'] ?? $item['label'] }}?')">
            @csrf
            <button type="submit" class="menu-link" title="{{ $item['hint'] ?? '' }}">
              <div class="menu-icon"><x-moonshine::icon :icon="$item['icon']" /></div>
              <span class="menu-text">{{ $item['label'] }}</span>
            </button>
          </form>
        @else
          <a href="{{ $item['url'] }}" class="menu-link" title="{{ $item['hint'] ?? '' }}">
            <div class="menu-icon"><x-moonshine::icon :icon="$item['icon']" /></div>
            <span class="menu-text">{{ $item['label'] }}</span>
          </a>
        @endif
      </li>
    @endforeach
  @endforeach
</ul>

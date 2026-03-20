<ul id="feed-navigation" class="nav nav-pills outline-active" hx-swap-oob="true">
  @foreach ($feedNavbarItems as $item)
    <li class="nav-item">
    @if ($item['is_active'])
    <span class="nav-link active"
        @if (!$item['is_active'])
          href="{{ $item['hx_push_url'] }}"
           hx-get="{{ $item['hx_get_url'] }}"
          hx-trigger="click"
          hx-target="#feed-post-preview"
          hx-push-url="{{ $item['hx_push_url'] }}"
        @endif
      >
        {{ $item['title'] }}
</span>
    @else
    <a class="nav-link"
        @if (!$item['is_active'])
          href="{{ $item['hx_push_url'] }}"
           hx-get="{{ $item['hx_get_url'] }}"
          hx-trigger="click"
          hx-target="#feed-post-preview"
          hx-push-url="{{ $item['hx_push_url'] }}"
        @endif
      >
        {{ $item['title'] }}
      </a>
    @endif
      
    </li>
  @endforeach
</ul>
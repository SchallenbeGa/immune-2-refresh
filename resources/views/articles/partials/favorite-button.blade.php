<form class="favorite"
hx-post="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}/favorite"
@if (isset($oob_swap))
hx-swap-oob="outerHTML:.favorite"
@endif
>
@csrf
<button class="btn btn-sm m2 {{ $is_favorited ? 'active' : '' }} favorite-button">
  <i class="ion-heart"></i>
  @if ($is_favorited)
  {{ text('article_unfavorite') }}
  @else
  {{ text('article_favorite') }}
  @endif
  ({{ $favorite_count }})
</button>
</form>
<div id="form-message"></div>

<form id="article-comment-form" class="card comment-form"
  hx-post="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}/comments" 
  hx-target="#article-comments-wrapper" hx-swap="afterbegin show:top"
  @if (isset($oob_swap))
    hx-swap-oob="true"
  @endif
>
@csrf
  <div class="card-block">
    <textarea class="form-control" placeholder="{{text('comment_placeholder')}}" rows="3" name="comment"></textarea>
  </div>
  <div class="card-footer">
    <button class="btn btn-sm btn-primary">
    {{text('comment_btn')}}
    </button>
  </div>
</form>
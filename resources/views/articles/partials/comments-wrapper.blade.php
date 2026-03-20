<div id="article-comments-wrapper">
  @foreach ($comments as $comment)
    @include('articles.partials.comment-card', ['comment' => $comment])
  @endforeach
</div>

@if (auth()->guest())
  <div>
    <a href="/htmx/sign-in" hx-indicator="#spinner" hx-get="/htmx/sign-in" hx-target="#app-body"
      hx-push-url="/sign-in"
    >
      {{text('signin_btn')}}
    </a>
    {{text('or_txt')}}
    <a href="/htmx/sign-up" hx-indicator="#spinner" hx-get="/htmx/sign-up" hx-target="#app-body"
      hx-push-url="/sign-up"
    >
    {{text('signup_btn')}}
    </a>
    {{text('to_post_comment_txt')}}
  </div>
@else
  @include('articles.partials.comment-form', ['article' => $article])
@endif
@if($article->user->isSelf)
  <div style="display: inline-flex; gap: 8px;">
    <!-- Old HTMX Editor -->
    <a hx-target="#app-body" hx-get="/htmx/editor/{{ $article->translation(app::getLocale())->slug }}"
      class="btn btn-sm btn-outline-secondary" style="border-radius: 4px;">
      <i class="ion-edit"></i> Classic Editor
    </a>
  </div>
@endif
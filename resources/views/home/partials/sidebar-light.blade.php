<div id="sidebar-container" class="p-3 bg-light border-end">
  <div class="sidebar-table">
    @foreach($notebooks as $notebook)
      <div class="sidebar-block" data-id="{{ $notebook->id }}" data-type="notebook" draggable="true">
        <div id="sections-{{ $notebook->id }}" class="sidebar-subtable ms-3 mt-1" data-notebook-id="{{ $notebook->id }}">
          @foreach($notebook->sections as $section)
            @if($section->articles->count() > 0)
              <div class="sidebar-block" data-id="{{ $section->id }}" data-type="section" data-parent="{{ $notebook->id }}"
                draggable="true">
                <div onclick="toggleArticles({{ $section->id }})" style="min-width:100%;"
                  class="sidebar-row d-flex justify-content-between align-items-center">
                  <div class="d-flex align-items-center justify-content-center flex-grow-1 ml-4">
                    <span tabindex="0">{{ $section->name }}</span>
                  </div>
                  <div class="actions">
                    <i id="toggle-section-{{ $section->id }}" class="bi bi-chevron-right"
                      onclick="toggleArticles({{ $section->id }})" style="cursor:pointer;"></i>
                  </div>
                </div>
                <div style="display:none;" id="articles-{{ $section->id }}" class="sidebar-subtable ms-4 mt-1">
                  @foreach($section->articles as $article)
                              <div class="section-preview sidebar-row article-row d-flex justify-content-center align-items-center"
                                data-id="{{ $article->id }}" data-type="article" data-parent="{{ $section->id }}" draggable="true">
                                <div class="d-flex align-items-center justify-content-center flex-grow-1">
                                  <p onclick="
                                      document.body.addEventListener('htmx:afterSwap', function scroll(event) {
                                          if (event.target.id === 'article-preview') {
                                              const offset = 100;
                                              const elementPosition = event.target.getBoundingClientRect().top + window.pageYOffset;
                                              window.scrollTo({ top: elementPosition - offset, behavior: 'smooth' });
                                              document.body.removeEventListener('htmx:afterSwap', scroll);
                                          }
                                      });" hx-push-url="/articles/{{ $article->translation(App::getLocale())->slug }}" hx-get="/htmx/home/recipe-article/{{$article->translation(App::getLocale())->slug}}"
                                    hx-target="#article-preview"> {{ $article->title }}</p>
                                </div>
                              </div>
                  @endforeach
                </div>

              </div>
            @endif
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</div>
<script>

  document.body.addEventListener('htmx:beforeSwap', function (evt) {
    if (evt.target.id === 'sidebar-container') {
      evt.target.dataset.scrollTop = evt.target.scrollTop;
    }
  });

  document.body.addEventListener('htmx:afterSwap', function (evt) {
    if (evt.target.id === 'sidebar-container') {
      const scrollTop = evt.target.dataset.scrollTop;
      if (scrollTop) evt.target.scrollTop = scrollTop;
    }
  });

  function toggleSections(id) {
    const el = document.getElementById(`sections-${id}`);
    const icon = document.getElementById(`toggle-notebook-${id}`);
    if (!el) return;
    if (el.style.display === 'none') { el.style.display = 'block'; icon.classList.replace('bi-chevron-right', 'bi-chevron-down'); }
    else { el.style.display = 'none'; icon.classList.replace('bi-chevron-down', 'bi-chevron-right'); }
  }

  function toggleArticles(id) {
    const el = document.getElementById(`articles-${id}`);
    const icon = document.getElementById(`toggle-section-${id}`);
    if (!el) return;
    if (el.style.display === 'none') { el.style.display = 'block'; icon.classList.replace('bi-chevron-right', 'bi-chevron-down'); }
    else { el.style.display = 'none'; icon.classList.replace('bi-chevron-down', 'bi-chevron-right'); }
  }
</script>
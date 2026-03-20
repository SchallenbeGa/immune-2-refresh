<div id="sidebar-container" class="p-3 bg-light border-end">
  <div class="sidebar-table">

    <button class="menu-btn mb-3" hx-post="{{ route('htmx.notebook.create') }}" hx-vals='{"name":"New Notebook"}'
      hx-target="#sidebar-container">Notebook +</button>

    @foreach($notebooks as $notebook)
      <div class="sidebar-block" data-id="{{ $notebook->id }}" data-type="notebook" draggable="true">
        <div class="sidebar-row d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center flex-grow-1">
            @include('editor.partials.notebook_span', ['notebook' => $notebook])
          </div>
          <div class="actions">
            <button class="btn-action" hx-post="{{ route('htmx.section.create') }}"
              hx-vals='{"name":"New Section","notebook_id":"{{ $notebook->id }}"}'
              hx-target="#sidebar-container">+</button>
            <button class="btn btn-sm btn-danger btn-action" hx-delete="{{ route('htmx.notebook.delete', $notebook) }}"
              hx-target="#sidebar-container">🗑️</button>
            <i id="toggle-notebook-{{ $notebook->id }}" class="bi bi-chevron-down toggle-note"
              onclick="toggleSections({{ $notebook->id }})"></i>
          </div>
        </div>

        <div id="sections-{{ $notebook->id }}" class="sidebar-subtable ms-3" data-notebook-id="{{ $notebook->id }}">
          @foreach($notebook->sections as $section)
            <div class="sidebar-block" data-id="{{ $section->id }}" data-type="section" data-parent="{{ $notebook->id }}"
              draggable="true">

              <div class="sidebar-row d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center flex-grow-1 ml-4">
                  @include('editor.partials.section_span', ['section' => $section])
                </div>
                <div class="actions">
                  <button class="btn-action" hx-post="{{ route('htmx.article.create') }}"
                    hx-vals='{"title":"New Article","description":"Description","content":"<h1>My New Article</h1>","section_id":"{{ $section->id }}"}'
                    hx-target="#sidebar-container">+</button>
                  <button class="btn btn-sm btn-danger btn-action" hx-delete="{{ route('htmx.section.delete', $section) }}"
                    hx-target="#sidebar-container">🗑️</button>
                  <i id="toggle-section-{{ $section->id }}" class="bi bi-chevron-down toggle-note"
                    onclick="toggleArticles({{ $section->id }})"></i>
                </div>
              </div>

              <div id="articles-{{ $section->id }}" class="sidebar-subtable ms-4">
                @foreach($section->articles as $article)
                  @php $trans = $article->translation(App::getLocale()); @endphp
                  @if($trans)
                    <div class="sidebar-row section-preview article-row d-flex justify-content-between align-items-center"
                      data-id="{{ $article->id }}" data-type="article" data-parent="{{ $section->id }}" draggable="true">
                      <div class="d-flex align-items-center flex-grow-1">
                        <a hx-get="/htmx/editor/easy/{{ $trans->slug }}" hx-target="#app-body"
                          hx-push-url="/editor/easy/{{ $trans->slug }}" class="flex-grow-1 truncate-text">
                          {{ $trans->title }}
                        </a>
                      </div>
                      <div class="actions">
                        <button class="btn btn-sm btn-danger btn-action" hx-delete="{{ route('htmx.article.delete', $trans) }}"
                          hx-target="#sidebar-container">🗑️</button>
                      </div>
                    </div>
                  @endif
                @endforeach
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach

    @if($orphanArticles->count())
      <div id="unassigned-group">
        <hr>
        <h6 class="mt-3">{{ text('unassigned_article_title') }}</h6>
        <div class="sidebar-subtable ms-2">
          @foreach($orphanArticles as $article)
            @php $trans = $article->translation(App::getLocale()); @endphp
            @if($trans)
              <div class="sidebar-row d-flex justify-content-between align-items-center" data-id="{{ $article->id }}"
                data-type="article" draggable="true">
                <a hx-get="/htmx/editor/easy/{{ $trans->slug }}" class="flex-grow-1 truncate-text" hx-target="#app-body"
                  hx-push-url="/editor/easy/{{ $trans->slug }}">
                  {{ $trans->title }}
                </a>
                <div class="actions">
                  <button class="btn btn-sm btn-danger btn-action" hx-delete="{{ route('htmx.article.delete', $trans) }}"
                    hx-target="#sidebar-container">🗑️</button>
                </div>
              </div>
            @endif
          @endforeach
        </div>
      </div>
    @endif

    @if($trashedArticles->count())
      <div id="trash-group">
        <hr>
        <h6 class="text-danger">Trash</h6>
        <div class="sidebar-subtable ms-2">
          @foreach($trashedArticles as $article)
            @php $trans = $article->translation(App::getLocale()); @endphp
            @if($trans)
              <div class="sidebar-row text-muted d-flex justify-content-between align-items-center">
                <span>🗑️ {{ $trans->title }}</span>
                <div class="actions">
                  <button class="btn btn-sm btn-success btn-action" hx-post="{{ route('article.restore', $article->id) }}"
                    hx-target="#sidebar-container">♻️</button>
                  <button class="btn btn-sm btn-danger btn-action"
                    hx-delete="{{ route('article.forceDelete', $article->id) }}" hx-target="#sidebar-container">❌</button>
                </div>
              </div>
            @else
              <div class="sidebar-row text-muted d-flex justify-content-between align-items-center">
                <span>🗑️ Article #{{ $article->id }} (no translation)</span>
                <div class="actions">
                  <button class="btn btn-sm btn-danger btn-action"
                    hx-delete="{{ route('article.forceDelete', $article->id) }}" hx-target="#sidebar-container">❌</button>
                </div>
              </div>
            @endif
          @endforeach
        </div>
      </div>
    @endif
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

  var dragged = null;

  document.addEventListener("dragstart", e => {
    const block = e.target.closest(".sidebar-block[draggable='true'], .sidebar-row[draggable='true']");
    if (!block) return;
    dragged = block;
    block.classList.add("dragging");
  });

  document.addEventListener("dragend", e => {
    if (dragged) dragged.classList.remove("dragging");
    dragged = null;
  });

  document.addEventListener("dragover", e => {
    e.preventDefault();
    const target = e.target.closest(".sidebar-block[draggable='true'], .sidebar-row[draggable='true']");
    if (!target || target === dragged) return;

    const parent = target.parentNode;

    if (dragged.dataset.type === "section" && parent.classList.contains("sidebar-subtable")) {
      const notebookParent = parent.closest(".sidebar-block[data-type='notebook']");
      if (notebookParent) dragged.dataset.parent = notebookParent.dataset.id;
    }

    // Articles can move between sections
    if (dragged.dataset.type === "article" && parent.classList.contains("sidebar-subtable")) {
      const sectionParent = parent.closest(".sidebar-block[data-type='section']");
      if (sectionParent) dragged.dataset.parent = sectionParent.dataset.id;
    }

    const rect = target.getBoundingClientRect();
    const midpoint = rect.top + rect.height / 2;

    if (e.clientY < midpoint) parent.insertBefore(dragged, target);
    else parent.insertBefore(dragged, target.nextSibling);
  });

  document.addEventListener("drop", e => {
    e.preventDefault();
    if (!dragged) return;

    const parentContainer = dragged.parentNode;
    const ids = Array.from(parentContainer.querySelectorAll("[data-id][draggable='true']")).map(el => el.dataset.id);
    const type = dragged.dataset.type;
    const movedId = dragged.dataset.id; // ✅ new
    const parentId = dragged.dataset.parent || null;
    console.log(parentContainer.dataset.notebookId
    );
    console.log({ ids, type, movedId, parentId });
    const values = {
      moved_id: movedId,
      order: ids,
      parent: parentId ?? '',
      _token: "{{ csrf_token() }}"
    };

    htmx.ajax("POST", `/htmx/${type}/reorder`, {
      values,
      target: "#sidebar-container"
    });
  });


  // Toggle functions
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

<!-- Styles -->
<style>

</style>
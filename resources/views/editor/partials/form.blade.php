@php
    $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();
    $currentLang = app()->getLocale();
@endphp
<div class="post-page">
    <form id="editor-form" method="post" @if(isset($article)) hx-post="/htmx/editor/edit/{{ $article->translation(App::getLocale())->slug }}" @else
    hx-post="/htmx/editor/create" hx-indicator="#spinner" @endif>
        @csrf

        <div class="banner">
            <div class="container">
                
                <div class="row easy_form">
                    <button id="sidebar-toggle-btn" type="button" role="button" class="btn btn-sm btn-outline-primary d-md-none sidebar-toggle">
                    ☰
                    </button>
                    <div class="col-md-3" id="sidebar">

                        <input type="hidden" name="conversation_id" value="{{ $conv_id ?? '' }}">


                        <div class="sidebar-h">
                        <div class="mb-3">
    <input type="text" id="sidebar-search" class="form-control" placeholder="{{ text('search_placeholder') }}">
  </div>
                            <div id="sidebar-wrapper">
                            @include('editor.sidebar', [
                                'notebooks' => $notebooks ?? collect(),
                                'orphanArticles' => $orphanArticles ?? collect()
                            ])
                            </div>
                        </div>
                    </div>

                    <div class="col-md-9" id="edit_div" style="overflow: scroll;height: 80vh;">
                        <div id="editor-form-message" @if (isset($oob_swap) && $oob_swap) hx-swap-oob="true" @endif>
                            @include('components.form-success-message')
                        </div>

                        @if(isset($article) && $article->translation(App::getLocale())?->audio_path)
                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="alert" style="border-left: 4px solid #ffc107;">
                            <i class="bi bi-exclamation-triangle-fill" style="font-size: 1.2rem;"></i>
                            <div>
                                <strong>Audio Warning:</strong> This article has generated audio. If you edit the content, the audio may no longer match the text.
                                <br><small class="text-muted">Consider regenerating the audio after saving your changes.</small>
                            </div>
                        </div>
                        @endif

                        <div class="tab p-4">
                            <button class="tab-btn tablinks active"
                                onclick="openTab(event, 'ckeditor_tab')">Editor</button>
                            @if(isset($article))
                            <div style="float:right">
                            <a class="scroll-top"  hx-push-url="/editor/easy/{{ $article->translation(App::getLocale())->slug }}"
                            href="/editor/easy/{{ $article->translation(App::getLocale())->slug }}" hx-target="#app-body">simple view</a>
                        <a class="scroll-top" hx-push-url="/articles/{{ $article->translation(App::getLocale())->slug }}"
                            hx-get="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}" hx-target="#app-body">public view</a>
                            </div>
                            @else
                            <div style="float:right">
                            <a class="scroll-top"  hx-push-url="/editor/easy/"
                            href="/editor/easy/" hx-target="#app-body">simple view</a>
                            </div>
                        @endif
                        </div>
                      

                        <div style="margin:0.4rem">

                            <div class="feed-toggle">
                                <ul id="feed-navigation" style="margin-bottom:0.3rem;"
                                    class="nav nav-pills outline-active">
                                </ul>
                            </div>
                        </div>

                        <div id="ckeditor_tab" class="tabcontent">
                            <div class="form-group">
                                <input type="text" name="title" id="title" class="form-control form-control-lg"
                                    placeholder="Post Title" value="{{isset($article) ?  $article->translation(App::getLocale())->title : '' }}">
                            </div>
                            <div class="mb-3">
                                <label for="language_select">{{ text('editor_lang_select') }}</label>
                                <select id="language_select" name="lang" class="form-control w-auto">
                                    @foreach($languages as $lang)
                                        <option value="{{ $lang->code }}" @if($lang->code === $currentLang) selected @endif>{{ $lang->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <details>
                                <summary>Article Details</summary>
                                <div class="form-group">
                                <input type="text" name="slug" id="slug" class="form-control form-control-lg"
                                    placeholder="Post Slug" value="{{ isset($article) ? $article->translation(App::getLocale())->slug : '' }}">
                            </div>
                                <div class="form-group">
                                    <input type="text" name="description" id="description" class="form-control form-control-md"
                                        placeholder="What's this article about?"
                                        value="{{ isset($article) ? $article->translation(App::getLocale())->description : '' }}">
                                </div>
                                <div class="form-group mt-3">
                                    <input type="text" name="tags" class="form-control tagify--outside"
                                        placeholder="Enter tags"
                                        value="{{ isset($article) ? $article->tags->pluck('name')->implode(',') : '' }}">
                                </div>
                                <div class="mb-4">
                                    <label for="is_public">Visibility</label>
                                    <select name="is_public" id="is_public" class="form-control">
                                        <option value="0" {{ (isset($article) && !$article->is_public) ? 'selected' : '' }}>
                                            Private</option>
                                        <option value="1" {{ (isset($article) && $article->is_public) ? 'selected' : '' }}>
                                            Public</option>
                                    </select>
                                </div>
                                <div class="form-group mt-3">
                                    <label for="section_id">Section</label>
                                    <select name="section_id" id="section_id" class="form-control" style="width: auto; margin-top: 0.7rem;">
                                        <option value=""
                                            {{ !isset($article) || is_null($article->section_id) ? 'selected' : '' }}>
                                            🗂️ Unassigned
                                        </option>

                                        @foreach(App\Domains\Publishing\Models\Section::with('notebook')->get() as $section)
                                            <option value="{{ $section->id }}"
                                                {{ isset($article) && $article->section_id === $section->id ? 'selected' : '' }}>
                                                {{ $section->notebook->name }} → {{ $section->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="post-meta" style="margin-top:0.5rem;">
                                    @if(isset($article))
                                        <div class="info">
                                            <span>Created: <time datetime="{{ $article->created_at->toIso8601String() }}">
                                                    {{ $article->created_at->format('F jS, Y') }}
                                                </time></span><br>
                                            <span>Updated: <time datetime="{{ $article->updated_at->toIso8601String() }}">
                                                    {{ $article->updated_at->format('F jS, Y') }}
                                                </time></span>
                                        </div>
                                    @endif
                                </div>
                            </details>
                            <hr>
                            <button class="btn" type="button" onclick="transmit(event)">ia heeelp</button>
                            <button type="button" class="btn btn-warning" onclick="resetDraft()">clean draft</button>
                            <button type="button" class="btn mb-2" onclick="formatCode()">format</button>
                            <button type="submit" hx-indicator="#spinner" hx-on="click: document.getElementById('contentField').value = monacoEditor.getValue()" class="btn save">save article</button>
                            <hr>    
                            @if(isset($article))
                                <button hx-delete="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}" hx-target="#app-body"
                                    hx-confirm="Are you sure you want to delete this article?"
                                    class="btn btn-outline-danger btn-sm">
                                    <i class="ion-trash-a"></i> {{text('delete_article_btn')}}
                                </button>
                            @endif

                            <div id="monaco-editor" style="margin-top:0.4rem;height: 60vh; border:1px solid #ddd;"></div>
                <input type="hidden" name="content" id="contentField">
              </div>
                        </div>

                        <div class="mb-3 d-flex align-items-center tabcontent" id="gallery" style="display:none !important">
                            <label>Export option:</label>
                            <select id="exportChoice" class="form-select w-auto">
                                <option value="article">Article Only (content)</option>
                                <option value="all">Export All (title, description, tags, content)</option>
                            </select>
                            <button type="button" class="btn btn-secondary ms-3"
                                onclick="exportContent()">Export</button>
                            <button type="button" class="btn btn-secondary ms-2"
                                onclick="document.getElementById('importFile').click()">Import</button>
                            <input type="file" id="importFile" accept=".html,.txt,.json" style="display:none"
                                onchange="importContent(event)">
                            <div style="overflow: auto;height: 56vh;">
                                <div id="feed-post-preview-light" hx-trigger="load" hx-indicator="#spinner"
                                    hx-get="/htmx/home/light-feed{{ isset(request()->page) ? '?page=' . request()->page : '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button onclick="togglePopup(event)" role="button" type="button" class="btn" id="close">the IA</button>
    </form>
   
    <div class="popup-container hidden" id="popupContainer">
        <div class="popup-message" id="popupMessage">
        </div>
        <div id="chat_control" class="hidden"><input type="text" class="form-control" /><button
                class="btn reverse" onclick="transmit(event,true)">></button></div>
    </div>
</div>
@php
if(isset($article)){ 
    $translations = [
    'title' => $article->translations->pluck('title', 'lang')->toArray(),
    'description' => $article->translations->pluck('description', 'lang')->toArray(),
    'body' => $article->translations->pluck('body', 'lang')->toArray(),
];
}else{
$translations=[];}

@endphp
<script>
var currentLang = "{{ $currentLang }}";
var translations = @json($translations);
var languageSelect = document.getElementById('language_select');

languageSelect.addEventListener('change', function(){
    // Save current content
    translations['title'][currentLang] = document.getElementById('title').value;
    translations['description'][currentLang] = document.getElementById('description').value;
    translations['body'][currentLang] = monacoEditor.getValue();

    // Switch language
    currentLang = this.value;
    console.log(currentLang);
    console.log(translations);
    document.getElementById('title').value = translations['title'][currentLang] ?? translations['title']['en'] ?? '';
    document.getElementById('description').value = translations['description'][currentLang] ?? translations['description']['en'] ?? '';
    monacoEditor.setValue(translations['body'][currentLang] ?? translations['body']['en'] ?? '');
});

</script>

<script>
// Monaco Editor Initialization with HTMX Compatibility
(function() {
  const REQUIREJS_URL = "https://cdnjs.cloudflare.com/ajax/libs/require.js/2.3.6/require.min.js";
  const MONACO_VS_PATH = "https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.38.0/min/vs";

  window.monacoEditor = null;

  function initMonaco() {
    const articleContent = {!! isset($article) ? json_encode($article->translation(App::getLocale())->body ) : '""' !!};
    const systemPrefersDark = window.matchMedia("(prefers-color-scheme: dark)");
    let currentTheme = localStorage.getItem("theme") || (systemPrefersDark.matches ? "dark" : "light");

    function applyTheme(theme) {
      document.querySelector("html").setAttribute("data-theme", theme);
      if (window.monacoEditor && typeof monaco !== 'undefined') {
        monaco.editor.setTheme(theme === "dark" ? "vs-dark" : "vs-light");
      }
    }

    systemPrefersDark.addEventListener("change", e => {
      if (!localStorage.getItem("theme")) {
        currentTheme = e.matches ? "dark" : "light";
        applyTheme(currentTheme);
      }
    });

    applyTheme(currentTheme);

    // Configure and load Monaco
    if (typeof require !== 'undefined' && typeof require.config === 'function') {
      require.config({ paths: { vs: MONACO_VS_PATH } });
      require(["vs/editor/editor.main"], function() {
        window.monacoEditor = monaco.editor.create(document.getElementById("monaco-editor"), {
          value: articleContent,
          language: "html",
          theme: currentTheme === "dark" ? "vs-dark" : "vs-light",
          automaticLayout: true,
          minimap: { enabled: true }
        });

        function updateContent() {
          const value = window.monacoEditor.getValue();
          document.getElementById("contentField").value = value;
        }

        window.monacoEditor.onDidChangeModelContent(updateContent);
        updateContent();
      });
    } else {
      console.warn("RequireJS not available or require.config is not a function. Monaco Editor cannot be initialized.");
    }
  }

  // Load RequireJS dynamically if not present
  if (typeof require === 'undefined' || typeof require.config !== 'function') {
    const script = document.createElement('script');
    script.src = REQUIREJS_URL;
    script.onload = function() {
      initMonaco();
    };
    script.onerror = function() {
      console.error("Failed to load RequireJS");
    };
    document.head.appendChild(script);
  } else {
    initMonaco();
  }

  // Cleanup Monaco on HTMX navigation to prevent conflicts
  document.body.addEventListener("htmx:beforeSwap", function() {
    if (window.monacoEditor) {
      window.monacoEditor.dispose();
      window.monacoEditor = null;
    }
  });
})();

// Global functions for the editor
window.formatCode = function() {
  if (window.monacoEditor) window.monacoEditor.getAction('editor.action.formatDocument').run();
};

window.exportContent = function() {
  if (!window.monacoEditor) {
    alert("⚠️ Editor not initialized yet.");
    return;
  }

  const choice = document.getElementById("exportChoice").value;

  if (choice === "article") {
    const content = window.monacoEditor.getValue();
    const blob = new Blob([content], { type: "text/html;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "article.html";
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  }
  else if (choice === "all") {
    const payload = {
      title: document.getElementById("title").value,
      description: document.querySelector('input[name=description]').value,
      tags: document.querySelector('input[name=tags]').value,
      content: window.monacoEditor.getValue()
    };
    const json = JSON.stringify(payload, null, 2);
    const blob = new Blob([json], { type: "application/json;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "article_full.json";
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  }
};

window.importContent = function(event) {
  const file = event.target.files[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = (e) => {
    const text = e.target.result;
    let parsed;
    try {
      parsed = JSON.parse(text);
    } catch (err) {
      parsed = null;
    }

    if (parsed && typeof parsed === "object" && parsed.content !== undefined) {
      if (parsed.title !== undefined) document.getElementById("title").value = parsed.title;
      if (parsed.description !== undefined) document.querySelector('input[name=description]').value = parsed.description;
      if (parsed.tags !== undefined) document.querySelector('input[name=tags]').value = parsed.tags;
      window.monacoEditor.setValue(parsed.content);
    } else {
      window.monacoEditor.setValue(text);
    }
    document.getElementById("contentField").value = window.monacoEditor.getValue();
  };

  reader.readAsText(file);
};

@if(isset($article))
  localStorage.removeItem("draftContent");
  localStorage.removeItem("draftTitle");
  localStorage.removeItem("draftDescription");
  localStorage.removeItem("draftTags");
@endif

window.addEventListener("load", () => {
  if (!window.monacoEditor) return;
  const draftContent = localStorage.getItem("draftContent");
  if (draftContent) window.monacoEditor.setValue(draftContent);
  const draftTitle = localStorage.getItem("draftTitle");
  if (draftTitle) document.getElementById("title").value = draftTitle;
  const draftDescription = localStorage.getItem("draftDescription");
  if (draftDescription) document.querySelector('input[name=description]').value = draftDescription;
  const draftTags = localStorage.getItem("draftTags");
  if (draftTags) document.querySelector('input[name=tags]').value = draftTags;
});

document.body.addEventListener("htmx:beforeRequest", () => {
  if (window.monacoEditor) {
    if (document.getElementById("contentField")) {
      document.getElementById("contentField").value = window.monacoEditor.getValue();
    }
  }
});

function openTab(evt, tabName) {
  var i, tabcontent, tablinks;
  evt.preventDefault();
  tabcontent = document.getElementsByClassName("tabcontent");
  for (i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablinks");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].className = tablinks[i].className.replace(" active", "");
  }
  document.getElementById(tabName).style.display = "block";
  evt.currentTarget.className += " active";
}

function resetDraft() {
  const defaultTitle = "My New Article";
  const defaultDescription = "A short description goes here.";
  const defaultTags = "example, draft";
  const defaultSlug = "my-new-article";
  const defaultContent = "<h1>My New Article</h1><p>Start writing your amazing content here...</p>";

  document.getElementById("contentField").value = defaultContent;
  document.getElementById("title").value = defaultTitle;
  document.querySelector("input[name=description]").value = defaultDescription;
  document.querySelector("input[name=slug]").value = defaultSlug;
  document.querySelector("input[name=tags]").value = defaultTags;

  localStorage.setItem("draftContent", defaultContent);
  localStorage.setItem("draftTitle", defaultTitle);
  localStorage.setItem("draftSlug", defaultSlug);
  localStorage.setItem("draftDescription", defaultDescription);
  localStorage.setItem("draftTags", defaultTags);
}

function togglePopup(event) {
  if(event){
    event.stopPropagation();
  }
  document.getElementById("chat_control").classList.toggle("hidden");
  document.getElementById("popupContainer").classList.toggle("hidden");
}
</script>
<script>
    function showPopup(message) {
        if (document.getElementById("popupMessage")) {
            document.getElementById("popupMessage").innerHTML += message;

            if (containsMarkdown(document.getElementById("popupMessage").innerHTML)) {
                console.log("markdown detected");
                const formatted = autoFormatMarkdown(document.getElementById("popupMessage").innerHTML);
                const rendered = renderMarkdown(formatted);
                document.getElementById("popupMessage").innerHTML = rendered;
            }
            // document.getElementById("popupMessage").innerHTML = renderMarkdown(document.getElementById("popupMessage").innerHTML);
            document.getElementById("popupMessage").scrollTop = document.getElementById("popupMessage").scrollHeight;
        } else {
            console.error("Popup message element not found.");
        }

    }
    skipThinkBlock = false;
    // const ws = new WebSocket('ws://localhost:8765');
    ws = new WebSocket('wss://wss.gabriel0.com/laravel');
    responseDiv = document.getElementById("contentField");
    final = document.createElement("div");
    ws.onopen = () => {
        console.log("✅ WebSocket connected.");
    };

    ws.onmessage = (event) => {
        const msg = JSON.parse(event.data);
        const { event: type, data } = msg;
        console.log(msg);
        document.getElementById("chat_control").querySelector("input").disabled = true;
        document.getElementById("chat_control").querySelector("button").disabled = true;
        if (type === "responseReady") {
            const text = data.response;

            if (text.startsWith("<think>")) {
                skipThinkBlock = true;
                document.getElementById("popupMessage").innerHTML = "";
                showPopup("Start of thinking : ");
                return;
            }

            if (text.endsWith("</think>")) {
                showPopup("End of thinking");
                skipThinkBlock = false;
                document.getElementById("popupMessage").innerHTML = "";
                return;
            }

            if (!skipThinkBlock) {
                showPopup(text);
            } else {
                showPopup(text);
            }

        } else if (type === "responseEnd") {
            final.innerHTML = `<hr><strong>✅ Final Answer:</strong> ${data.response}`;
            responseDiv.appendChild(final);
            // Create container for final answer + button
            const container = document.createElement("div");
            container.style.marginTop = "10px";

            // Final answer
            const answerDiv = document.createElement("div");
            answerDiv.innerHTML = `<hr><strong>✅ Final Answer:</strong> <span id="iaAnswer">${data.response}</span>`;
            container.appendChild(answerDiv);
            if (containsMarkdown(document.getElementById("popupMessage").innerHTML)) {
                console.log("markdown detected");
                const formatted = autoFormatMarkdown(document.getElementById("popupMessage").innerHTML);
                const rendered = renderMarkdown(formatted);
                document.getElementById("popupMessage").innerHTML = rendered;
            }
            if (!document.getElementById("copyBtn")) {
                const copyBtn = document.createElement("button");
                copyBtn.textContent = "Copy to Article";
                copyBtn.id = "copyBtn";
                copyBtn.className = "btn btn-sm reverse btn-primary";
                copyBtn.style.marginTop = "5px";
                copyBtn.onclick = () => {
                    let content = renderMarkdown(document.getElementById("popupMessage").innerHTML);
                    const maxIterations = 20;
                    for (let i = 0; i < maxIterations; i++) {
                        if (/^<p>(\s*<p>\s*<\/p>\s*)*<\/p>/.test(content)) {
                            content = content.replace(/^<p>(\s*<p>\s*<\/p>\s*)*<\/p>/, '');
                        } else {
                            break;
                        }
                    }
                    console.log("Copying content to article:", content);
                   
                };

                document.getElementById("popupContainer").appendChild(copyBtn);
            }

            if (!document.getElementById("closeBtn")) {
                const closeBtn = document.createElement("button");
                closeBtn.textContent = "Close";
                closeBtn.id = "closeBtn";
                closeBtn.className = "btn btn-sm ml-1 reverse btn-primary";
                closeBtn.style.marginTop = "5px";
                closeBtn.addEventListener("click", () => {
                    document.getElementById("popupContainer").classList.add("hidden");
                });

                document.getElementById("popupContainer").appendChild(closeBtn);
            }
            document.getElementById("chat_control").querySelector("input").disabled = false;
            document.getElementById("chat_control").querySelector("button").disabled = false;
            document.getElementById("popupMessage").scrollTop = document.getElementById("popupMessage").scrollHeight;

        } else if (type === "error") {
            const err = document.createElement("div");
            err.innerHTML = `<strong>❌ Error:</strong> ${data.error}`;
            responseDiv.appendChild(err);

        } else {
            const unknown = document.createElement("div");
            unknown.innerHTML = `<strong>⚠️ Unknown event:</strong> ${type}`;
            responseDiv.appendChild(unknown);
        }
    };


    ws.onerror = (e) => console.error("❌ WebSocket error:", e);
    ws.onclose = () => console.warn("❌ WebSocket closed.");
    document.getElementById("chat_control").querySelector("input").addEventListener("keydown", function (event) {
        if (event.key === "Enter") {
            transmit(event, true);
        }
    });
    function transmit(event, custom = false) {
        if (document.getElementById("popupContainer").classList.contains("hidden")) {
            document.getElementById("popupContainer").classList.remove("hidden");
            document.getElementById("chat_control").querySelector("input").disabled = true;
            document.getElementById("chat_control").querySelector("button").disabled = true;
        }
        let query = null;
        if (custom) {
            query = document.getElementById("popupContainer").querySelector("input").value;
            document.getElementById("popupContainer").querySelector("input").value = "";

        }
        document.getElementById("popupMessage").innerHTML = "⏳ Working on your task...";
        event.preventDefault();

        if (query === null) {
            query = "this the content of an article, you need the help the user make the article better, don't forget the title and some visual show : " + document.getElementById("contentField").value;
        }

        const responseText = document.getElementById("contentField");
        responseText.innerHTML = "";

        if (!query) {
            alert("article empty, please write something.");
            return;
        }

        responseText.innerHTML = "⏳ Working on your task...";

        console.log("Sending query:", query);
        ws.send(JSON.stringify({
            event: "user_message",
            data: {
                user_query: query,
                conversation_id: '100',
                req_id: 0,
                user_id: "{{ auth()->user()->id }}",
                duration_minutes: 5,
                iteration: 1
            }
        }));
    } function renderMarkdown(text) {
        console.log("Rendering markdown:", text);

        let html = text;
        console.log("Initial HTML:", html);

        html = html.replace(/^---$/gm, '<hr>');
        html = html.replace(/^### (.+)$/gm, '<h3>$1</h3>');
        html = html.replace(/^## (.+)$/gm, '<h2>$1</h2>');
        html = html.replace(/^# (.+)$/gm, '<h1>$1</h1>');
        html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/\*(.*?)\*/g, '<em>$1</em>');

        html = html.replace(/`([^`]+)`/g, '<code>$1</code>');

        html = html.replace(/\[([^\]]+)]\(([^)]+)\)/g, '<a href="$2" target="_blank">$1</a>');

        html = html.replace(/(?:^|\n)([-+*] .+(?:\n[-+*] .+)*)/g, (match) => {
            const items = match
                .trim()
                .split('\n')
                .map(line => `<li>${line.slice(2)}</li>`)
                .join('');
            return `<ul>${items}</ul>`;
        });

        html = html.split(/\n\s*\n/).map(block => {
            const trimmed = block.trim();
            if (!trimmed) return '';
            if (/^\s*<(h\d|ul|li|hr)/.test(trimmed)) return trimmed;
            return `<p>${trimmed.replace(/\n/g, ' ')}</p>`;
        }).filter(Boolean)
            .join('\n');

        console.log(html);
        return html;
    }
    function autoFormatMarkdown(text) {
        return text
            .replace(/(### .+)/g, '\n$1\n')           
            .replace(/(^|\n)([0-9]+\. .+)/g, '\n$2')
            .replace(/(^|\n)([-+*] .+)/g, '\n$2')   
            .replace(/([a-z])([A-Z])/g, '$1\n$2');  
    }
    function containsMarkdown(text) {
        return /(^|\n)\s*(#{1,3} |\*{1,2}.+\*{1,2}|\[.*\]\(.*\)|`[^`]+`|[-+*] |---)/.test(text);
    }

    var sidebar = document.getElementById('sidebar');
var toggleBtn = document.getElementById('sidebar-toggle-btn');

toggleBtn.addEventListener('click', () => {
   
  if(sidebar.style.transform === 'translateX(0px)'){
    sidebar.style.transform = 'translateX(-100%)';
  } else {
    sidebar.style.transform = 'translateX(0)';
  }
  event.preventDefault();
});

document.addEventListener('click', (e) => {
  if(window.innerWidth < 768){
    if(!sidebar.contains(e.target) && e.target !== toggleBtn){
      sidebar.style.transform = 'translateX(-100%)';
    }
  }
});
 
</script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const searchInput = document.getElementById('sidebar-search');
        if(!searchInput) return;

        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#sidebar-container .sidebar-row');

            rows.forEach(item => {
                // Determine if this item matches
                const text = item.textContent.toLowerCase();
                const match = text.includes(query);

                if (query === '') {
                    item.style.removeProperty('display');
                } else {
                    if (match) {
                        item.style.removeProperty('display');
                         // Reveal parents
                        let parent = item.parentElement;
                        while (parent && parent.id !== 'sidebar-container') {
                            if (parent.style.display === 'none') {
                                parent.style.removeProperty('display');
                            }
                            if (parent.classList.contains('sidebar-block')) {
                                parent.style.removeProperty('display');
                            }
                            // Expand sections
                            if (parent.id && parent.id.startsWith('articles-')) {
                                const icon = document.getElementById('toggle-section-' + parent.id.replace('articles-', ''));
                                if (icon) icon.classList.replace('bi-chevron-right', 'bi-chevron-down');
                            }
                            if (parent.id && parent.id.startsWith('sections-')) {
                                const icon = document.getElementById('toggle-notebook-' + parent.id.replace('sections-', ''));
                                if (icon) icon.classList.replace('bi-chevron-right', 'bi-chevron-down');
                            }
                            parent = parent.parentElement;
                        }
                    } else {
                        // FORCE HIDE
                        item.style.setProperty('display', 'none', 'important');
                    }
                }
            });

            // Cleanup Containers
             // 1. Notebooks and Sections
            document.querySelectorAll('#sidebar-container .sidebar-block').forEach(block => {
                const visibleChildren = Array.from(block.querySelectorAll('.sidebar-row')).filter(el => el.style.display !== 'none');
                if(visibleChildren.length > 0) {
                     block.style.removeProperty('display');
                } else {
                     if(query !== '') block.style.setProperty('display', 'none', 'important');
                     else block.style.removeProperty('display');
                }
            });

            // 2. Groups (Unassigned, Trash)
            ['unassigned-group', 'trash-group'].forEach(id => {
                const group = document.getElementById(id);
                if(group) {
                    const visibleChildren = Array.from(group.querySelectorAll('.sidebar-row')).filter(el => el.style.display !== 'none');
                    if(visibleChildren.length > 0) {
                        group.style.removeProperty('display');
                    } else {
                         if(query !== '') group.style.setProperty('display', 'none', 'important');
                         else group.style.removeProperty('display');
                    }
                }
            });
        });
    });
</script>

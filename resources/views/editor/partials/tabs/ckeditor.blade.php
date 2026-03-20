<div id="ckeditor_tab" class="tabcontent">
    <div class="form-group">
        <input type="text" name="title" id="title" class="form-control form-control-lg"
            placeholder="{{ text('editor_post_title_placeholder') }}"
            value="{{ isset($article) ? $article->translation($currentLang)->title : '' }}">
    </div>
    <div class="mb-3">
        <label for="language_select">{{ text('editor_lang_select') }}</label>
        <select id="language_select" name="lang" class="form-control w-auto">
            @foreach($languages as $lang)
                <option value="{{ $lang->code }}" @if($lang->code === $currentLang) selected @endif>{{ $lang->label }}
                </option>
            @endforeach
        </select>
    </div>
    <details>
        <summary>{{ text('editor_article_detail_title') }}</summary>
        <div class="form-group">
            <input type="text" name="slug" id="slug" class="form-control form-control-lg"
                placeholder="{{ text('editor_post_slug_placeholder') }}"
                value="{{isset($article) ? $article->translation($currentLang)->slug : '' }}">
        </div>
        <div class="form-group">
            <input type="text" name="description" id="description" class="form-control form-control-md"
                placeholder="{{ text('editor_post_desc_placeholder') }}"
                value="{{ isset($article) ? $article->translation($currentLang)->description : '' }}">
        </div>
        <div class="form-group mt-3">
            <input type="text" name="tags" class="form-control tagify--outside"
                placeholder="{{ text('editor_post_tag_placeholder') }}"
                value="{{ isset($article) ? $article->tags->pluck('name')->implode(',') : '' }}">
        </div>
        <div class="mb-4">
            <label for="is_public">{{ text('editor_visibility_title') }}</label>
            <select name="is_public" id="is_public" class="form-control">
                <option value="0" {{ (isset($article) && !$article->is_public) ? 'selected' : '' }}>
                    {{ text('editor_visibility_select_private') }}
                </option>
                <option value="1" {{ (isset($article) && $article->is_public) ? 'selected' : '' }}>
                    {{ text('editor_visibility_select_public') }}
                </option>
            </select>
        </div>
        <div class="form-group mt-3">
            <label for="section_id">{{ text('editor_section_title') }}</label>
            <select name="section_id" id="section_id" class="form-control" style="width: auto; margin-top: 0.7rem;">
                <option value="" {{ !isset($article) || is_null($article->section_id) ? 'selected' : '' }}>
                    🗂️ {{ text('editor_section_select_unassigned') }}
                </option>

                @foreach(App\Domains\Publishing\Models\Section::with('notebook')->get() as $section)
                    <option value="{{ $section->id }}" {{ isset($article) && $article->section_id === $section->id ? 'selected' : '' }}>
                        {{ $section->notebook->name }} → {{ $section->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="post-meta" style="margin-top:0.5rem;">
            @if(isset($article))
                <div class="info">
                    <span>{{ text('editor_post_created_title') }}: <time
                            datetime="{{ $article->created_at->toIso8601String() }}">
                            {{ $article->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}
                        </time></span><br>
                    <span>{{ text('editor_post_updated_title') }}: <time
                            datetime="{{ $article->updated_at->toIso8601String() }}">
                            {{ $article->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}
                        </time></span>
                </div>
            @endif
        </div>
    </details>
    <hr>
    <button class="btn" type="button" onclick="transmit(event)">🤖 {{ text('editor_ai_assist_btn') }}</button>
    <button type="button" class="btn btn-warning"
        onclick="resetDraft()">{{ text('editor_post_clean_draft_btn') }}</button>
    @if(isset($article))
        <button type="button" class="btn" onclick="copyArticle()">
            {{ text('editor_post_copy_article_btn') }}
        </button>
    @endif
    <button type="submit" hx-indicator="#spinner"
        hx-on="click: document.getElementById('contentField').value = ckeditorInstance.getData()"
        class="btn save">{{ text('article_save_btn') }}</button>
    <hr>
    @if(isset($article))
        <button hx-delete="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}" hx-target="#app-body"
            hx-confirm="Are you sure you want to delete this article?" class="btn btn-outline-danger btn-sm">
            <i class="ion-trash-a"></i> {{text('delete_article_btn')}}
        </button>
    @endif

    <textarea id="ckeditor-editor">{{ isset($article) ? $article->translation($currentLang)->body : ''  }}</textarea>
    <input type="hidden" name="content" id="contentField">
</div>
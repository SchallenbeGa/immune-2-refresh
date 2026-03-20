<div id="gallery" class="tabcontent" style="display:none">
    <div class="mb-3 d-flex align-items-center">
        <label>{{ text('editor_export_options_title') }}:</label>
        <select id="exportChoice" class="form-select w-auto">
            <option value="article">Article Only (content)</option>
            <option value="all">Export All (title, description, tags, content)</option>
        </select>
        <button type="button" class="btn btn-secondary ms-3"
            onclick="exportContent()">{{ text('editor_export_btn') }}</button>
        <button type="button" class="btn btn-secondary ms-2"
            onclick="document.getElementById('importFile').click()">{{ text('editor_import_btn') }}</button>
        <input type="file" id="importFile" accept=".html,.txt,.json" style="display:none"
            onchange="importContent(event)">
    </div>
    <div style="overflow: auto;height: 56vh;">
        <div id="feed-post-preview-light" hx-trigger="load" hx-indicator="#spinner"
            hx-get="/htmx/home/light-feed{{ isset(request()->page) ? '?page=' . request()->page : '' }}">
        </div>
    </div>
</div>
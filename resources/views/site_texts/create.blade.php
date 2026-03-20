<div class="container">
    <h1>Create Mechanic Item</h1>
    <form method="POST" hx-indicator="#spinner" hx-target="#admin-content" hx-post="{{ route('site-settings.store') }}">
        @csrf

        <div class="mb-3">
            <label>Key (alpha_dash)</label>
            <input name="key" class="form-control" value="{{ old('key') }}" required>
        </div>

        <div class="mb-3">
            <label>Type</label>
            <select name="type" class="form-control">
                <option value="text" {{ old('type') == 'text' ? 'selected' : '' }}>text</option>
                <option value="color" {{ old('type') == 'color' ? 'selected' : '' }}>color</option>
                <option value="html" {{ old('type') == 'html' ? 'selected' : '' }}>html</option>
                <option value="css" {{ old('type') == 'css' ? 'selected' : '' }}>css</option>
                <option value="js" {{ old('type') == 'js' ? 'selected' : '' }}>js</option>
                <option value="boolean" {{ old('type') == 'boolean' ? 'selected' : '' }}>boolean</option>
                <option value="json" {{ old('type') == 'json' ? 'selected' : '' }}>json</option>
            </select>
        </div>

        <h3>Translations</h3>
        @php
            $languages = ['en' => 'English', 'fr' => 'French', 'es' => 'Spanish', 'de' => 'German', 'it' => 'Italian']; // Add your supported languages
        @endphp

        @foreach ($languages as $langCode => $langName)
            <div class="mb-3">
                <label>{{ $langName }} ({{ $langCode }})</label>
                <textarea name="translations[{{ $langCode }}]" class="form-control"
                    rows="3">{{ old("translations.$langCode") }}</textarea>
            </div>
        @endforeach

        <button type="submit" class="btn btn-primary">{{ text('create_btn') }}</button>
    </form>

    <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('site-texts.index') }}"
        class="btn btn-link">{{ text('back_btn') }}</a>
</div>
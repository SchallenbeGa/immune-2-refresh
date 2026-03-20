<div class="container">
    <h1>{{ text('edit_title') }}: {{ $item->key }}</h1>
    <form hx-post="{{ route('site-settings.update.multi', $item->key) }}">
        @csrf
        @method('PUT')
        <div class="mb-4 border rounded p-3">
            <textarea name="key" class="form-control" rows="4">{{ $item->key }}</textarea>
        </div>
        @foreach (['en', 'fr', 'de', 'es', 'it'] as $lang)
            @php
                $value = $translations[$lang]->value ?? '';
                $id = $translations[$lang]->id ?? null;
            @endphp
            <div class="mb-4 border rounded p-3">
                <h5>{{ strtoupper($lang) }}</h5>
                <input type="hidden" name="translations[{{ $lang }}][id]" value="{{ $id }}">
                <textarea name="translations[{{ $lang }}][value]" class="form-control" rows="4"
                    placeholder="Enter translation for {{ strtoupper($lang) }}">{{ $value }}</textarea>
            </div>
        @endforeach

        <div class="mb-3">
            <label>{{ text('note_label') }}</label>
            <input name="note" class="form-control" placeholder="{{ text('note_placeholder') }}">
        </div>

        <button class="btn btn-primary">{{ text('save_btn') }}</button>
        <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('site-texts.index') }}"
            class="btn btn-link">{{ text('back_btn') }}</a>
    </form>
</div>
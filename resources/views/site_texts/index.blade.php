<div class="container">
    <h1>{{ text('translation_page_h1') }}</h1>
    <div class="mb-3 border rounded p-3 bg-light">
        <h5 class="mb-2">{{ text('import_translation_title') }}</h5>
        <div class="gap-2 align-items-center flex-wrap">
            <form action="{{ route('site-texts.export-translations') }}" method="GET" class="mb-1">
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="ion-upload"></i> {{ text('export_json_translation_btn') }}
                </button>
            </form>
            <form hx-post="{{ route('site-texts.import-translations') }}" hx-target="#admin-content" class="d-inline"
                enctype="multipart/form-data">
                @csrf
                <input type="file" name="file" accept=".json" required class="form-control form-control-sm mb-1"
                    style="max-width: fit-content;">
                <button type="submit" class="btn btn-outline-success btn-sm">
                    <i class="ion-archive"></i> {{ text('import_json_translation_btn') }}
                </button>
            </form>
        </div>
    </div>

    <a href="/administration" class="btn btn-link">{{ text('back_btn') }}</a>
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex gap-1">
        <div style="flex:1; max-width:700px;">
            <div class="mb-1">
                <a hx-target="#admin-content" hx-indicator="#spinner"
                    hx-get="{{ route('site-settings.create') }}">{{ text('create_new_btn') }}</a>
                <form hx-get="{{ route('site-texts.index') }}" hx-target="#admin-content"
                    hx-trigger="from:input[name='q'], submit">
                    <input type="text" name="q" value="{{ request('q') }}"
                        placeholder="{{ text('search_placeholder') }}" class="form-control" style="width:300px;">
                </form>
            </div>
            {{ $items->withQueryString()->links() }}
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>{{ text('table_key_title') }}</th>
                        <th>{{ text('table_lang_title') }}</th>
                        <th>{{ text('table_value_title') }}</th>
                        <th>{{ text('table_action_title') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td style="vertical-align:middle;"><strong>{{ $item->key }}</strong></td>
                            <td style="vertical-align:middle;">{{ $item->lang }}</td>
                            <td style="vertical-align:middle; max-width:360px;">
                                <span class="form-control site-setting-input">{{ $item->value }}</span>
                            </td>
                            <td style="vertical-align:middle;">
                                <a hx-target="#admin-content" hx-indicator="#spinner"
                                    hx-get="{{ route('site-settings.edit', $item->id) }}"
                                    class="btn btn-sm btn-outline-secondary">{{ text('edit_btn') }}</a>
                                <a hx-target="#admin-content" hx-indicator="#spinner"
                                    hx-get="{{ route('site-settings.versions', $item->id) }}"
                                    class="btn btn-sm btn-outline-info">{{ text('version_btn') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $items->withQueryString()->links() }}
        </div>
    </div>
</div>
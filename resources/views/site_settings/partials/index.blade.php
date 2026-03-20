<div class="container">
    <h1>Mechanic</h1>
    <a href="/administration" class="btn btn-link">{{ text('back_btn') }}</a>
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex gap-1">
        <div style="flex:1; max-width:700px;">
            <div class="mb-1">
                <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('site-settings.create') }}">Create New
                    Item</a>
                <form hx-get="{{ route('site-settings.index') }}" hx-target="#admin-content"
                    hx-trigger="from:input[name='q'], submit">
                    <input type="text" name="q" value="{{ request('q') }}"
                        placeholder="{{ text('search_placeholder') }}" class="form-control" style="width:300px;">
                </form>
            </div>
  {{ $items->withQueryString()->links() }}
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Key</th>
                        <th>Type</th>
                        <th>Value (preview)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td style="vertical-align:middle;"><strong>{{ $item->key }}</strong></td>
                            <td style="vertical-align:middle;">{{ $item->type }}</td>
                            <td style="vertical-align:middle; max-width:360px;">

                                @if($item->type === 'color')
                                    <input type="color" value="{{ $item->value }}" class="form-control site-setting-input"
                                        data-key="{{ $item->key }}" hx-post="{{ route('site-settings.ajax-update', $item->id) }}"
                                        hx-trigger="change, keyup delay:500ms" hx-target="this" hx-swap="none"
                                        hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                                        hx-vals='{"value": this.value, "type":"{{ $item->type }}"}' />
                                @elseif(in_array($item->type, ['html', 'css', 'js']))
                                    <textarea class="form-control site-setting-textarea" rows="2" data-key="{{ $item->key }}"
                                        hx-post="{{ route('site-settings.ajax-update', $item->id) }}"
                                        hx-trigger="change, keyup delay:500ms" hx-target="this" hx-swap="none"
                                        hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                                        hx-vals='{"value": this.value, "type":"{{ $item->type }}"}'>{{ $item->value }}</textarea>
                                @else
                                    <input type="text" class="form-control site-setting-input" value="{{ $item->value }}"
                                        data-key="{{ $item->key }}" hx-post="{{ route('site-settings.ajax-update', $item->id) }}"
                                        hx-trigger="change, keyup delay:500ms" hx-target="this" hx-swap="none"
                                        hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                                        hx-vals='{"value": this.value, "type":"{{ $item->type }}"}' />
                                @endif

                            </td>
                            <td style="vertical-align:middle;">
                                <a hx-target="#admin-content" hx-indicator="#spinner"
                                    hx-get="{{ route('site-settings.edit', $item->id) }}"
                                    class="btn btn-sm btn-outline-secondary">{{ text('edit_btn') }}</a>
                                <a hx-target="#admin-content" hx-indicator="#spinner"
                                    hx-get="{{ route('site-settings.versions', $item->id) }}"
                                    class="btn btn-sm btn-outline-info">Versions</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $items->withQueryString()->links() }}
        </div>
    </div>
</div>

@props(['model', 'columns', 'items'])

<div>
    <h1>{{ ucfirst($model) }}</h1>

    <div class="d-flex justify-content-between mb-3 align-items-center">
        <div>
            <a href="{{ route('admin.index') }}" class="btn btn-outline-primary item-list">
                <i class="bi bi-arrow-left"></i> {{ text('back_btn') }}
            </a>
            <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('admin.create', $model) }}"
                class="btn btn-primary item-list">{{ text('create_new_btn') }}</a>
        </div>

        <div class="d-flex gap-2" id="bulk-actions" style="display:none !important;">
            <div class="dropdown">
                <button class="btn btn-secondary dropdown-toggle" type="button" id="exportDropdown"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    Export
                </button>
                <ul class="dropdown-menu" aria-labelledby="exportDropdown">
                    <li><a class="dropdown-item" href="#" onclick="exportData(false)">Export All (Filtered)</a></li>
                    <li><a class="dropdown-item" href="#" onclick="exportData(true)">Export Page</a></li>
                </ul>
            </div>
            <form id="bulk-delete-form" method="POST" action="{{ route('admin.bulk-destroy', $model) }}"
                onsubmit="return confirm('Are you sure you want to delete selected items?');">
                @csrf
                <input type="hidden" name="ids" id="bulk-delete-ids">
                <button type="submit" class="btn btn-danger">Delete Selected</button>
            </form>
        </div>
    </div>

    <details>
        <summary class="text-center">{{ text('search_summary') }}</summary>

        <form method="GET" hx-get="{{ route('admin.list', $model) }}" hx-target="#admin-content" hx-indicator="#spinner"
            class="gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search {{ $model }}..."
                class="form-control">

            <select class="form-control" name="filter_col" class="form-select">
                <option value="">Filter by...</option>
                @foreach($columns as $col)
                    <option value="{{ $col }}" {{ request('filter_col') === $col ? 'selected' : '' }}>
                        {{ ucfirst($col) }}
                    </option>
                @endforeach
            </select>

            <input type="text" name="filter_val" value="{{ request('filter_val') }}" placeholder="Value"
                class="form-control">
            <button type="submit" class="btn btn-secondary">{{ text('filter_btn') }}</button>
        </form>
    </details>

    @if(session('success'))
        <div class="alert alert-success mt-3">{{ session('success') }}</div>
    @endif
</div>
<div class="scroll mt-3">

    <table class="table table-bordered">
        <thead>
            <tr>
                <th style="width: 40px;"><input type="checkbox" id="select-all"></th>
                @foreach($columns as $col)
                    <th>
                        <a hx-get="{{ route('admin.list', $model) }}?sort={{ $col }}&direction={{ request('sort') === $col && request('direction') === 'asc' ? 'desc' : 'asc' }}&search={{ request('search') }}&filter_col={{ request('filter_col') }}&filter_val={{ request('filter_val') }}"
                            hx-target="#admin-content" hx-indicator="#spinner">
                            {{ ucfirst($col) }}
                            @if(request('sort') === $col)
                                <i class="bi bi-arrow-{{ request('direction') === 'asc' ? 'up' : 'down' }}"></i>
                            @endif
                        </a>
                    </th>
                @endforeach
                <th>{{ text('table_action_title') }}</th>
            </tr>
        </thead>

        <tbody>
            @forelse($items as $item)
                <tr>
                    <td><input type="checkbox" class="row-checkbox" value="{{ $item->id }}"></td>
                    @foreach($columns as $col)
                        <td>{{ Str::limit(\App\Support\Helpers::displayValue($item->$col), 50) }}</td>
                    @endforeach
                    <td>
                        <a hx-target="#admin-content" hx-indicator="#spinner"
                            href="{{ route('admin.edit', [$model, $item->id]) }}"
                            hx-get="{{ route('admin.edit', [$model, $item->id]) }}" style="margin:0.2rem;"
                            class="btn btn-sm btn-warning">{{ text('edit_btn') }}</a>
                        <form hx-post="{{ route('admin.destroy', [$model, $item->id]) }}" class="inline"
                            hx-indicator="#spinner" hx-target="#admin-content">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">{{ text('delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) + 2 }}" class="text-center">{{ text('no_record')}}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    {{ $items->withQueryString()->links() }}
</div>

<script>
    (function () {
        const selectAll = document.getElementById('select-all');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const bulkActions = document.getElementById('bulk-actions');
        const bulkDeleteIds = document.getElementById('bulk-delete-ids');

        function updateBulkActions() {
            const checked = document.querySelectorAll('.row-checkbox:checked');
            if (checked.length > 0) {
                bulkActions.style.setProperty('display', 'flex', 'important');
            } else {
                bulkActions.style.setProperty('display', 'none', 'important');
            }

            const ids = Array.from(checked).map(cb => cb.value);
            bulkDeleteIds.value = ids.join(',');
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                rowCheckboxes.forEach(cb => cb.checked = this.checked);
                updateBulkActions();
            });
        }

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                if (!this.checked) {
                    if (selectAll) selectAll.checked = false;
                } else {
                    if (selectAll && document.querySelectorAll('.row-checkbox:checked').length === rowCheckboxes.length) {
                        selectAll.checked = true;
                    }
                }
                updateBulkActions();
            });
        });

        window.exportData = function (pageOnly) {
            const url = new URL("{{ route('admin.export', $model) }}");
            const params = new URLSearchParams(window.location.search);

            if (pageOnly) {
                params.append('page_only', 'true');
            }

            // Append current filters
            url.search = params.toString();
            window.location.href = url.toString();
        }
    })();
</script>
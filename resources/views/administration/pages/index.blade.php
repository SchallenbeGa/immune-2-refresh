@extends('layouts.app_admin')

@section('content')
    <div class="container">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0 font-bold">Pages</h2>
                    <div class="d-flex gap-2 align-items-center">
                        <form id="bulk-delete-pages-form" action="{{ route('admin.pages.bulk-destroy') }}" method="POST"
                            class="d-inline-flex align-items-center gap-2" style="display:none !important;"
                            onsubmit="return confirm('Are you sure you want to delete the selected pages?');">
                            @csrf
                            <input type="hidden" name="ids" id="bulk-delete-page-ids">
                            <button type="submit" class="btn btn-sm btn-danger">Delete Selected</button>
                        </form>
                        <a href="{{ route('admin.pages.create') }}" class="btn btn-primary"
                            style="background-color: var(--color-primary); border:none;">
                            + New Page
                        </a>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0 py-3 pl-4" style="width: 40px;"><input type="checkbox"
                                            id="select-all-pages"></th>
                                    <th class="border-0 py-3 pl-4">Title</th>
                                    <th class="border-0 py-3">Slug</th>
                                    <th class="border-0 py-3">Status</th>
                                    <th class="border-0 py-3 text-right pr-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $page)
                                    @php
                                        $trans = $page->translations->first();
                                        $title = $trans ? $trans->title : 'Untitled';
                                        $slug = $trans ? $trans->slug : '-';
                                    @endphp
                                    <tr>
                                        <td class="align-middle pl-4"><input type="checkbox" class="page-checkbox"
                                                value="{{ $page->id }}"></td>
                                        <td class="align-middle pl-4 font-weight-bold">
                                            {{ $title }}
                                        </td>
                                        <td class="align-middle text-muted">
                                            <a href="/{{ $slug }}" target="_blank" class="text-muted">/{{ $slug }}</a>
                                        </td>
                                        <td class="align-middle">
                                            @if($page->is_public)
                                                <span class="badge badge-success px-2 py-1">Published</span>
                                            @else
                                                <span class="badge badge-secondary px-2 py-1">Draft</span>
                                            @endif
                                        </td>
                                        <td class="align-middle text-right pr-4">
                                            <a href="{{ route('admin.article.edit', $page->id) }}"
                                                class="btn btn-sm btn-outline-primary mr-2">
                                                ⚙️ Settings
                                            </a>
                                            {{-- Visual Editor Trigger (Backend) --}}
                                            {{-- Actually, Visual Editor runs on frontend. So just link to page with some hint?
                                            --}}
                                            {{-- Or link to edit backend and from there open visual editor --}}
                                            <a href="/{{ $slug }}" target="_blank" class="btn btn-sm btn-primary">
                                                View Page ↗
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            No pages found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $items->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const selectAllPages = document.getElementById('select-all-pages');
            const pageCheckboxes = document.querySelectorAll('.page-checkbox');
            const bulkDeleteForm = document.getElementById('bulk-delete-pages-form');
            const bulkDeleteIds = document.getElementById('bulk-delete-page-ids');

            function updateBulkActions() {
                const checked = document.querySelectorAll('.page-checkbox:checked');
                if (checked.length > 0) {
                    bulkDeleteForm.style.setProperty('display', 'inline-flex', 'important');
                } else {
                    bulkDeleteForm.style.setProperty('display', 'none', 'important');
                }

                const ids = Array.from(checked).map(cb => cb.value);
                bulkDeleteIds.value = ids.join(',');
            }

            if (selectAllPages) {
                selectAllPages.addEventListener('change', function() {
                    pageCheckboxes.forEach(cb => cb.checked = this.checked);
                    updateBulkActions();
                });
            }

            pageCheckboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    if (!this.checked) {
                        if (selectAllPages) selectAllPages.checked = false;
                    } else {
                        if (selectAllPages && document.querySelectorAll('.page-checkbox:checked').length === pageCheckboxes.length) {
                            selectAllPages.checked = true;
                        }
                    }
                    updateBulkActions();
                });
            });
        })();
    </script>
@endsection
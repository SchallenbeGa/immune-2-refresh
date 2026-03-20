<div class="container-fluid">
    <h5 class="mb-4 px-3">SEO Manager</h5>
    <div class="list-group list-group-flush">
        <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('admin.seo-manager.index') }}"
            class="list-group-item list-group-item-action bg-light {{ $nav_active == 'seo-dashboard' ? 'active font-weight-bold' : '' }}">
            Dashboard
        </a>
        <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('admin.seo-manager.keywords') }}"
            class="list-group-item list-group-item-action bg-light {{ $nav_active == 'seo-keywords' ? 'active font-weight-bold' : '' }}">
            Keyword Stock
        </a>

    </div>


    <div class="row">
        <!-- Sidebar -->


        <!-- Main Content -->
        <div class="col-md-10 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">Keyword Stock</h1>
                <form action="" method="GET" class="form-inline">
                    <input type="text" name="search" class="form-control mr-2" placeholder="Search keywords..."
                        value="{{ request('search') }}">
                    <button type="submit" class="btn btn-outline-primary">Search</button>
                </form>
            </div>

            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Keyword</th>
                                <th>Intent</th>
                                <th>Volume</th>
                                <th>Difficulty</th>
                                <th>CPC</th>
                                <th>Assigned Article</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($keywords as $keyword)
                                <tr>
                                    <td class="font-weight-bold">{{ $keyword->term }}</td>
                                    <td>
                                        <span
                                            class="badge badge-{{ $keyword->intent == 'commercial' ? 'success' : ($keyword->intent == 'transactional' ? 'warning' : 'secondary') }}">
                                            {{ ucfirst($keyword->intent) }}
                                        </span>
                                    </td>
                                    <td>{{ number_format($keyword->volume) }}</td>
                                    <td>{{ $keyword->difficulty }}</td>
                                    <td>${{ $keyword->cpc }}</td>
                                    <td>
                                        @if($keyword->article && $keyword->article->translation('en'))
                                            <a href="{{ route('admin.article.edit', $keyword->article_id) }}">
                                                {{ Str::limit($keyword->article->translation('en')->title, 30) }}
                                            </a>
                                        @else
                                            <span class="text-muted">Unassigned</span>
                                            <form action="{{ route('admin.seo-manager.ideas') }}" method="POST"
                                                class="d-inline ml-2">
                                                @csrf
                                                <input type="hidden" name="topic" value="{{ $keyword->term }}">
                                                <button type="submit" class="btn btn-xs btn-link p-0">Create Article</button>
                                            </form>
                                        @endif
                                    </td>
                                    <td>
                                        @if($keyword->article)
                                            <span class="text-success">Covered</span>
                                        @else
                                            <span class="text-danger">Gap</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">No keywords found. Start tracking some!</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    {{ $keywords->links() }}
                </div>
            </div>

            <div class="mt-4">
                <h5>Add Tracked Keyword</h5>
                <form action="{{ route('admin.seo-manager.keywords.store') }}" method="POST" class="form-inline">
                    @csrf
                    <input type="text" name="term" class="form-control mr-2" placeholder="Enter keyword" required>
                    <select name="intent" class="form-control mr-2">
                        <option value="">Select Intent</option>
                        <option value="informational">Informational</option>
                        <option value="commercial">Commercial</option>
                        <option value="transactional">Transactional</option>
                        <option value="navigational">Navigational</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Track Keyword</button>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="row admin-content-row">
    @foreach($models as $model)
        <div class="post-preview admin-preview" hx-get="{{ route('admin.modelStats', $model) }}" hx-target="this"
            hx-trigger="load" hx-swap="outerHTML">
            <div class="card-admin">
                <div class="stat-card">
                    <p class="stat-title">Model</p>

                    <div class="stat-progress">
                        <div class="progress-row">
                            <span>{{ text('today_title') }}: 0%</span>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width:0%;"></div>
                            </div>
                        </div>
                        <div class="progress-row">
                            <span>{{ text('week_title') }}: 0%</span>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width:0%;"></div>
                            </div>
                        </div>
                        <div class="progress-row">
                            <span>{{ text('month_title') }}: 0%</span>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width:0%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="model-stat">
<a href="{{ route('admin.list', $model) }}" hx-get="{{ route('admin.list', $model) }}" hx-indicator="#spinner" hx-target="#admin-content" class="stat-card">
    <p class="stat-title">{{ ucfirst($model) }} : {{ $data['total'] }}</p>

    <div class="stat-progress">
        <div class="progress-row">
            <span>{{ text('today_stat_title', 'Today') }} : {{ $data['today'] }} ({{ $data['percent_today'] }}%)</span>
            <div class="progress-bar">
                <div class="progress-fill" style="width: {{ min($data['percent_today'], 100) }}%;"></div>
            </div>
        </div>
        <div class="progress-row">
            <span>{{ text('week_title') }}: {{ $data['week'] }}</span>
            <div class="progress-bar">
                <div class="progress-fill" style="width: {{ min(($data['week'] / max($data['total'],1)) * 100, 100) }}%;"></div>
            </div>
        </div>
        <div class="progress-row">
            <span>{{ text('month_title') }} : {{ $data['month'] }}</span>
            <div class="progress-bar">
                <div class="progress-fill" style="width: {{ min(($data['month'] / max($data['total'],1)) * 100, 100) }}%;"></div>
            </div>
        </div>
    </div>
</a>
</div>
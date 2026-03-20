

    <form hx-post="{{ isset($item) ? route('admin.update', [$model, $item->id]) : route('admin.store', $model) }}" method="POST">
    <h1>{{ isset($item) ? "Edit $model" : "Create $model" }}</h1>
    
    @csrf
        @if(isset($item)) @method('PUT') @endif

        @foreach($columns as $col)
            @if(in_array($col, ['id', 'created_at', 'updated_at'])) @continue @endif
            <div class="mb-3">
                <label class="form-label">{{ ucfirst($col) }}</label>
                <input type="text" name="{{ $col }}" class="form-control"
                       value="{{ old($col, $item->$col ?? '') }}">
            </div>
        @endforeach

        <button type="submit" class="btn btn-success">
        {{ isset($item)
        ? text('button_update', 'Update')
        : text('button_create', 'Create')
    }}
        </button>
    </form>

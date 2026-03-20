<h1>{{ isset($item) ? "Edit $model" : "Create $model" }}</h1>
<a href="{{ route('admin.index') }}" class="btn btn-outline-primary mb-3">
    <i class="bi bi-arrow-left"></i> Retour
</a>

<form hx-indicator="#spinner" hx-post="{{ isset($item) ? route('admin.update', [$model, $item->id]) : route('admin.store', $model) }}" hx-target="#admin-content">
    @csrf
    @if(isset($item)) @method('PUT') @endif

    @php
        $textareaColumns = ['css','description', 'content', 'notes']; 
    @endphp 

    @foreach($columns as $col)
        @if(in_array($col, ['id', 'created_at', 'updated_at'])) @continue @endif
        <div class="mb-3">
            <label class="form-label">{{ ucfirst($col) }}</label>

            @if(in_array($col, $textareaColumns))
                <textarea name="{{ $col }}" class="form-control auto-expand over-hidden"
                    oninput="autoExpand(this)">{{ old($col, \App\Support\Helpers::displayValue($item->$col ?? '')) }}</textarea>
            @else
                <input type="text" name="{{ $col }}" class="form-control" 
                       value="{{ old($col, \App\Support\Helpers::displayValue($item->$col ?? '')) }}">
            @endif
        </div>
    @endforeach

    <button type="submit" class="btn btn-success">
        {{ isset($item) ? 'Update' : 'Create' }}
    </button>
</form>

<script>
    function autoExpand(field) {
        field.style.height = 'auto';
        field.style.height = field.scrollHeight + 'px';
    }
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.auto-expand').forEach(el => autoExpand(el));
    });
</script>

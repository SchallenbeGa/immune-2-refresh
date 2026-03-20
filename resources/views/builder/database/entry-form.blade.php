@extends('layouts.app')

@section('content')
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-1">
                        <li class="breadcrumb-item"><a
                                href="{{ route('builder.database.index', $website->id) }}">Database</a></li>
                        <li class="breadcrumb-item"><a
                                href="{{ route('builder.database.entries', ['website' => $website->id, 'model' => $model->id]) }}">{{ $model->name }}</a>
                        </li>
                        <li class="breadcrumb-item active">{{ isset($entry) ? 'Edit Entry' : 'New Entry' }}</li>
                    </ol>
                </nav>
                <h1 class="h3">{{ isset($entry) ? 'Edit Entry' : 'Create New Entry' }}</h1>
            </div>
        </div>

        <div class="row">
            {{-- Left Column: Form --}}
            <div class="col-lg-7">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form
                            action="{{ route('builder.database.entries.store', ['website' => $website->id, 'model' => $model->id]) }}"
                            method="POST" id="entryForm">
                            @csrf
                            @if (isset($entry))
                                <input type="hidden" name="entry_id" value="{{ $entry->id }}">
                            @endif

                            @foreach ($model->fields ?? [] as $field)
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">{{ $field['label'] }}</label>
                                    @php
                                        $value = old('data.' . $field['name'], $entry->data[$field['name']] ?? '');
                                    @endphp

                                    @if ($field['type'] === 'textarea')
                                        <textarea name="data[{{ $field['name'] }}]" class="form-control live-update" rows="5"
                                            data-field="{{ $field['name'] }}">{{ $value }}</textarea>
                                    @elseif($field['type'] === 'image')
                                        <input type="text" name="data[{{ $field['name'] }}]"
                                            class="form-control live-update" placeholder="Display Image URL"
                                            value="{{ $value }}" data-field="{{ $field['name'] }}">
                                        {{-- Optional: Add media picker trigger here if we had one --}}
                                    @elseif($field['type'] === 'date')
                                        <input type="date" name="data[{{ $field['name'] }}]"
                                            class="form-control live-update" value="{{ $value }}"
                                            data-field="{{ $field['name'] }}">
                                    @elseif($field['type'] === 'select')
                                         @php
                                             $options = $field['options'] ?? [];
                                             if (is_string($options)) {
                                                 $options = explode(',', $options);
                                             }
                                         @endphp
                                         <select name="data[{{ $field['name'] }}]" class="form-control live-update" data-field="{{ $field['name'] }}">
                                             @foreach($options as $option)
                                                 <option value="{{ trim($option) }}" {{ $value == trim($option) ? 'selected' : '' }}>{{ trim($option) }}</option>
                                             @endforeach
                                         </select>
                                    @else
                                        <input type="{{ $field['type'] }}" name="data[{{ $field['name'] }}]"
                                            class="form-control live-update" value="{{ $value }}"
                                            data-field="{{ $field['name'] }}">
                                    @endif
                                </div>
                            @endforeach

                            <div class="mt-4 d-flex justify-content-between">
                                <a href="{{ route('builder.database.entries', ['website' => $website->id, 'model' => $model->id]) }}"
                                    class="btn btn-outline-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary px-4">Save Entry</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Right Column: Live Preview --}}
            <div class="col-lg-5">
                <div class="sticky-top" style="top: 2rem;">
                    <div class="card shadow-sm border-0 bg-light">
                        <div class="card-header bg-white font-weight-bold border-bottom-0">
                            Live Preview
                            <span class="badge badge-info ml-2">Experimental</span>
                        </div>
                        <div class="card-body d-flex align-items-center justify-content-center p-5"
                            style="min-height: 400px; background-color: #f8f9fa;">

                            {{-- Generic Card Components Preview --}}
                            <div class="card shadow border-0" style="width: 100%; max-width: 320px; overflow: hidden;" id="previewCard">
                                {{-- Image Placeholder/Real --}}
                                <div id="preview-image-container" class="bg-dark text-white d-flex align-items-center justify-content-center" style="height: 200px; display: none !important;">
                                    <img src="" id="preview-image" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                    <span id="preview-image-placeholder" class="small">No Image</span>
                                </div>

                                <div class="card-body">
                                    {{-- Title/Name --}}
                                    <h5 class="card-title font-weight-bold mb-2" id="preview-title">Title</h5>
                                    
                                    {{-- Meta/Price/Date --}}
                                    <div class="mb-2 text-muted small" id="preview-meta">
                                        <span id="preview-subtitle">Subtitle / Price</span>
                                    </div>

                                    {{-- Description --}}
                                    <p class="card-text small text-muted" id="preview-desc">
                                        Description text will appear here...
                                    </p>
                                    
                                    {{-- Generic Fields List --}}
                                    <div id="preview-extra-fields" class="mt-3 pt-3 border-top small">
                                        {{-- Other fields go here --}}
                                    </div>

                                    <div class="mt-3">
                                         <a href="#" class="btn btn-primary btn-sm btn-block disabled">Action Button</a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                    <div class="text-center mt-2 text-muted small">
                        This is a generic preview. Your actual site design may vary.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.live-update');
            const previewTitle = document.getElementById('preview-title');
            const previewSubtitle = document.getElementById('preview-subtitle');
            const previewDesc = document.getElementById('preview-desc');
            const previewImage = document.getElementById('preview-image');
            const previewImageContainer = document.getElementById('preview-image-container');
            const previewImagePlaceholder = document.getElementById('preview-image-placeholder');
            const previewExtras = document.getElementById('preview-extra-fields');

            function updatePreview() {
                let foundTitle = false;
                let foundImage = false;
                let foundDesc = false;

                previewExtras.innerHTML = '';

                inputs.forEach(input => {
                    const fieldName = input.getAttribute('data-field');
                    let value = input.value;

                    // Heuristics for mapping fields to preview layout
                    const lowerName = fieldName.toLowerCase();

                    // 1. Title / Name / Heading
                    if (!foundTitle && (lowerName.includes('name') || lowerName.includes('title') || lowerName.includes('header'))) {
                        previewTitle.textContent = value || 'Title';
                        foundTitle = true;
                        return;
                    }

                    // 2. Image / Photo
                    if (!foundImage && (lowerName.includes('image') || lowerName.includes('photo') || lowerName.includes('pic') || lowerName.includes('url'))) {
                        if (value && value.match(/^https?:\/\//)) {
                            previewImage.src = value;
                            previewImage.style.display = 'block';
                            previewImagePlaceholder.style.display = 'none';
                        } else {
                            previewImage.style.display = 'none';
                            previewImagePlaceholder.style.display = 'block';
                        }
                        previewImageContainer.style.display = 'flex'; // Ensure flex
                        foundImage = true;
                        return;
                    }

                    // 3. Description / Content / Bio
                    if (!foundDesc && (lowerName.includes('desc') || lowerName.includes('content') || lowerName.includes('bio'))) {
                        previewDesc.textContent = value || 'Description text...';
                        foundDesc = true;
                        return;
                    }

                    // 4. Subtitle / Price / Category (Meta)
                    if (lowerName.includes('price') || lowerName.includes('category') || lowerName.includes('date')) {
                         // We can append these to subtitle or extra fields
                         // For now, let's put price in subtitle if found
                         if (lowerName.includes('price')) {
                             previewSubtitle.textContent = value ? '$' + value : 'Price';
                             return;
                         }
                    }

                    // Everything else goes to Extra Fields
                    if (value) {
                         const row = document.createElement('div');
                         row.className = 'd-flex justify-content-between mb-1';
                         row.innerHTML = `<span class="text-muted">${fieldName}:</span> <span class="font-weight-bold text-dark">${value}</span>`;
                         previewExtras.appendChild(row);
                    }
                });
                
                // Show placeholder image container if active found
                if(foundImage) {
                     previewImageContainer.style.setProperty('display', 'flex', 'important');
                } else {
                     // Hide image section if no image field
                     previewImageContainer.style.setProperty('display', 'none', 'important');
                }
            }

            inputs.forEach(input => {
                input.addEventListener('input', updatePreview);
            });

            // Initial call
            updatePreview();
        });
    </script>
@endsection

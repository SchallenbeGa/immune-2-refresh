<div class="card shadow-sm border-0">
    <div class="card-header bg-white font-weight-bold">
        {{ text('block_settings_title') }} <span class="badge badge-light ml-2">{{ ucfirst($block['type']) }}</span>
    </div>
    <div class="card-body">
        <form hx-post="{{ route('builder.block.update', [$website->id, $block['id']]) }}" hx-target="#save-indicator"
            hx-swap="outerHTML">
            @csrf
            {{-- Pass Page ID to persist context --}}
            <input type="hidden" name="page_id" value="{{ request('page_id') }}">

            {{-- HTML CONTENT EDITOR --}}
            @if(isset($block['html']) || in_array($block['type'], ['features', 'hero', 'gallery', 'contact', 'footer', 'blog-list']))
                <div class="form-group">
                    <label class="text-uppercase text-muted font-weight-bold"
                        style="font-size: 0.65rem; letter-spacing: 1px;">{{ text('label_custom_code') }}</label>
                    <div class="position-relative rounded overflow-hidden">
                        <textarea name="html" class="form-control border-0 text-light font-monospace" rows="12"
                            style="background: transparent; font-family: 'Fira Code', 'Consolas', monospace; font-size: 13px; line-height: 1.5; resize: vertical;"
                            placeholder="<div class='...'>...</div>">{{ $block['html'] ?? '' }}</textarea>
                        <div class="position-absolute text-muted"
                            style="bottom: 5px; right: 10px; font-size: 10px; pointer-events: none;">HTML</div>
                    </div>
                </div>
            @endif

            {{-- COMMON SETTINGS --}}
            <div class="form-group">
                <label class="text-uppercase text-muted font-weight-bold"
                    style="font-size: 0.65rem; letter-spacing: 1px;">{{ text('label_data_binding') }}</label>
                <div class="bg-light rounded p-2 border">
                    <div class="form-group mb-2">
                        <label
                            class="small text-muted font-weight-bold mb-1">{{ text('label_connect_database') }}</label>
                        <select name="settings[data_source]" class="form-control form-control-sm"
                            onchange="handleDataSourceChange(this)">
                            <option value="">{{ text('option_none_static') }}</option>
                            @foreach($website->customModels as $model)
                                <option value="{{ $model->id }}" {{ ($block['settings']['data_source'] ?? $block['modelId'] ?? '') == $model->id ? 'selected' : '' }}>
                                    {{ $model->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="field-binding"
                        style="display: {{ !empty($block['settings']['data_source'] ?? $block['modelId'] ?? '') ? 'block' : 'none' }};">
                        <label class="small text-muted font-weight-bold mb-1">{{ text('label_bind_property') }}</label>
                        {{-- Determine which property to bind based on block type --}}
                        @php
                            $bindableProperty = 'text'; // default
                            if ($block['type'] === 'image')
                                $bindableProperty = 'url';
                            if ($block['type'] === 'button')
                                $bindableProperty = 'url';
                        @endphp

                        <select name="settings[data_field]" id="data-field-select" class="form-control form-control-sm">
                            <option value="">{{ text('option_select_field') }}</option>
                            <optgroup label="{{ text('optgroup_system_fields') }}">
                                <option value="id" {{ ($block['settings']['data_field'] ?? '') == 'id' ? 'selected' : '' }}>ID</option>
                                <option value="created_at" {{ ($block['settings']['data_field'] ?? '') == 'created_at' ? 'selected' : '' }}>{{ text('field_created_date') }}</option>
                            </optgroup>
                            {{-- Initial population is handled by server, but JS updates it --}}
                            @foreach($website->customModels as $model)
                                @if(($block['settings']['data_source'] ?? $block['modelId'] ?? '') == $model->id)
                                    @foreach($model->fields ?? [] as $field)
                                        <option value="{{ $field['name'] }}" {{ ($block['settings']['data_field'] ?? '') == $field['name'] ? 'selected' : '' }}>
                                            {{ $field['label'] }}
                                        </option>
                                    @endforeach
                                @endif
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">
                            {{ text('help_binds_property', 'Binds :property to the selected field.', ['property' => $bindableProperty]) }}
                        </small>
                    </div>
                </div>

                {{-- Embed Model Schemas for JS --}}
                <script>
                    var modelSchemas = @json($website->customModels->mapWithKeys(function ($m) {
                        return [$m->id => $m->fields];
                    }));

                    function handleDataSourceChange(select) {
                        var modelId = select.value;
                        var bindingDiv = document.getElementById('field-binding');
                        var fieldSelect = document.getElementById('data-field-select');

                        if (!modelId) {
                            bindingDiv.style.display = 'none';
                            return;
                        }

                        bindingDiv.style.display = 'block';

                        // Clear existing model fields (keep system fields)
                        // Note: System fields are in the first optgroup, index 0 and 1 options are usually hardcoded options 
                        // But easier to just rebuild content.

                        var html = '<option value="">{{ text('option_select_field') }}</option>';
                        html += '<optgroup label="{{ text('optgroup_system_fields') }}">';
                        html += '<option value="id">ID</option>';
                        html += '<option value="created_at">{{ text('field_created_date') }}</option>';
                        html += '</optgroup>';

                        if (modelSchemas[modelId]) {
                            html += '<optgroup label="{{ text('optgroup_model_fields') }}">';
                            modelSchemas[modelId].forEach(function (field) {
                                html += `<option value="${field.name}">${field.label}</option>`;
                            });
                            html += '</optgroup>';
                        }

                        fieldSelect.innerHTML = html;
                    }
                </script>
            </div>

            <div class="form-group">
                <label class="text-uppercase text-muted font-weight-bold"
                    style="font-size: 0.65rem; letter-spacing: 1px;">{{ text('label_layout_spacing') }}</label>
                <div class="bg-light rounded p-2 border">
                    <div class="d-flex align-items-center mb-2">
                        <label class="small text-muted font-weight-bold mb-0 mr-3"
                            style="min-width: 60px;">{{ text('label_padding') }}</label>
                        <input type="text" name="settings[padding]"
                            class="form-control form-control-sm border-0 bg-white"
                            value="{{ $block['settings']['padding'] ?? '0' }}" placeholder="e.g. 2rem">
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <label class="small text-muted font-weight-bold mb-0 mr-3"
                            style="min-width: 60px;">{{ text('label_max_width') }}</label>
                        <input type="text" name="settings[max_width]"
                            class="form-control form-control-sm border-0 bg-white"
                            value="{{ $block['settings']['max_width'] ?? '100%' }}" placeholder="e.g. 800px">
                    </div>

                    <hr class="my-2 border-white">

                    <div class="d-flex align-items-center mb-2">
                        <label class="small text-muted font-weight-bold mb-0 mr-3"
                            style="min-width: 60px;">{{ text('label_block_align') }}</label>
                        <div class="btn-group btn-group-toggle btn-group-sm w-100" data-toggle="buttons">
                            <label
                                class="btn btn-white border {{ ($block['settings']['block_align'] ?? 'center') == 'left' ? 'active' : '' }}">
                                <input type="radio" name="settings[block_align]" value="left" {{ ($block['settings']['block_align'] ?? 'center') == 'left' ? 'checked' : '' }}>
                                <i class="bi bi-align-start"></i>
                            </label>
                            <label
                                class="btn btn-white border {{ ($block['settings']['block_align'] ?? 'center') == 'center' ? 'active' : '' }}">
                                <input type="radio" name="settings[block_align]" value="center" {{ ($block['settings']['block_align'] ?? 'center') == 'center' ? 'checked' : '' }}>
                                <i class="bi bi-align-center"></i>
                            </label>
                            <label
                                class="btn btn-white border {{ ($block['settings']['block_align'] ?? 'center') == 'right' ? 'active' : '' }}">
                                <input type="radio" name="settings[block_align]" value="right" {{ ($block['settings']['block_align'] ?? 'center') == 'right' ? 'checked' : '' }}>
                                <i class="bi bi-align-end"></i>
                            </label>
                        </div>
                    </div>

                    <div class="d-flex align-items-center">
                        <label class="small text-muted font-weight-bold mb-0 mr-3"
                            style="min-width: 60px;">{{ text('label_text_align') }}</label>
                        <div class="btn-group btn-group-toggle btn-group-sm w-100" data-toggle="buttons">
                            <label
                                class="btn btn-white border {{ ($block['settings']['text_align'] ?? 'left') == 'left' ? 'active' : '' }}">
                                <input type="radio" name="settings[text_align]" value="left" {{ ($block['settings']['text_align'] ?? 'left') == 'left' ? 'checked' : '' }}>
                                <i class="bi bi-text-left"></i>
                            </label>
                            <label
                                class="btn btn-white border {{ ($block['settings']['text_align'] ?? '') == 'center' ? 'active' : '' }}">
                                <input type="radio" name="settings[text_align]" value="center" {{ ($block['settings']['text_align'] ?? '') == 'center' ? 'checked' : '' }}>
                                <i class="bi bi-text-center"></i>
                            </label>
                            <label
                                class="btn btn-white border {{ ($block['settings']['text_align'] ?? '') == 'right' ? 'active' : '' }}">
                                <input type="radio" name="settings[text_align]" value="right" {{ ($block['settings']['text_align'] ?? '') == 'right' ? 'checked' : '' }}>
                                <i class="bi bi-text-right"></i>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            @if(isset($block['settings']['background']))
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_bg_color') }}</label>
                    <div class="input-group input-group-sm">
                        <input type="color" class="form-control form-control-color" name="settings[background]"
                            value="{{ $block['settings']['background'] }}" title="Choose your color">
                        <input type="text" class="form-control" value="{{ $block['settings']['background'] }}"
                            onchange="this.previousElementSibling.value = this.value; this.previousElementSibling.dispatchEvent(new Event('input'));">
                    </div>
                </div>
            @endif

            @if(array_key_exists('text_color', $block['settings'] ?? []))
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_text_color') }}</label>
                    <div class="input-group input-group-sm">
                        <input type="color" class="form-control form-control-color" name="settings[text_color]"
                            value="{{ $block['settings']['text_color'] ?? '#000000' }}" title="Choose your color">
                        <input type="text" class="form-control" value="{{ $block['settings']['text_color'] ?? '#000000' }}"
                            onchange="this.previousElementSibling.value = this.value; this.previousElementSibling.dispatchEvent(new Event('input'));">
                    </div>
                </div>
            @endif

            {{-- TYPE SPECIFIC SETTINGS --}}

            {{-- HERO --}}
            @if($block['type'] === 'hero')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_title') }}</label>
                    <input type="text" name="settings[title]" class="form-control form-control-sm"
                        value="{{ $block['settings']['title'] ?? 'Welcome to Your Website' }}">
                </div>
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_subtitle') }}</label>
                    <textarea name="settings[subtitle]" class="form-control form-control-sm"
                        rows="2">{{ $block['settings']['subtitle'] ?? text('placeholder_subtitle') }}</textarea>
                </div>

                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_bg_type') }}</label>
                    <select name="settings[bg_type]" class="form-control form-control-sm" onchange="
                                                    document.getElementById('hero-bg-color-settings').style.display = (this.value === 'color' ? 'block' : 'none');
                                                    document.getElementById('hero-bg-image-settings').style.display = (this.value === 'image' ? 'block' : 'none');
                                                ">
                        <option value="image" {{ ($block['settings']['bg_type'] ?? 'image') == 'image' ? 'selected' : '' }}>
                            {{ text('option_image') }}
                        </option>
                        <option value="gradient" {{ ($block['settings']['bg_type'] ?? '') == 'gradient' ? 'selected' : '' }}>
                            {{ text('option_gradient') }}
                        </option>
                        <option value="color" {{ ($block['settings']['bg_type'] ?? '') == 'color' ? 'selected' : '' }}>
                            {{ text('option_solid_color') }}
                        </option>
                    </select>
                </div>

                <div id="hero-bg-color-settings"
                    style="display: {{ ($block['settings']['bg_type'] ?? '') == 'color' ? 'block' : 'none' }};">
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold">{{ text('label_bg_color') }}</label>
                        <div class="d-flex flex-wrap mb-2">
                            @php
                                $colors = ['#000000', '#ffffff', '#667eea', '#764ba2', '#ff5f6d', '#ffc371', '#28a745', '#dc3545'];
                            @endphp
                            @foreach($colors as $color)
                                <div class="mr-2 mb-2 rounded border"
                                    style="width: 24px; height: 24px; background-color: {{ $color }}; cursor: pointer;"
                                    onclick="document.getElementById('hero-bg-color').value='{{ $color }}'; document.getElementById('hero-bg-color-text').value='{{ $color }}';">
                                </div>
                            @endforeach
                        </div>
                        <div class="input-group input-group-sm">
                            <input type="color" id="hero-bg-color" class="form-control form-control-color"
                                name="settings[bg_color]" value="{{ $block['settings']['bg_color'] ?? '#000000' }}"
                                title="Choose your color">
                            <input type="text" id="hero-bg-color-text" class="form-control"
                                value="{{ $block['settings']['bg_color'] ?? '#000000' }}"
                                onchange="document.getElementById('hero-bg-color').value = this.value;">
                        </div>
                    </div>
                </div>

                <div id="hero-bg-image-settings"
                    style="display: {{ ($block['settings']['bg_type'] ?? 'image') == 'image' ? 'block' : 'none' }};">
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold">{{ text('label_bg_image_url') }}</label>
                        <input type="text" name="settings[background_image]" class="form-control form-control-sm"
                            value="{{ $block['settings']['background_image'] ?? '' }}" placeholder="https://...">
                    </div>
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold">{{ text('label_overlay_opacity') }}</label>
                        <input type="number" name="settings[overlay_opacity]" class="form-control form-control-sm"
                            step="0.1" min="0" max="1" value="{{ $block['settings']['overlay_opacity'] ?? '0.5' }}">
                    </div>
                </div>

                <hr class="my-2 opacity-50">

                @php
                    $buttons = $block['settings']['buttons'] ?? [];
                    // Backwards compatibility for legacy fields
                    if (empty($buttons)) {
                        if (!empty($block['settings']['button_text'])) {
                            $buttons[] = [
                                'text' => $block['settings']['button_text'],
                                'url' => $block['settings']['button_url'] ?? '#',
                                'style' => 'primary'
                            ];
                        }
                        if (!empty($block['settings']['button_2_text'])) {
                            $buttons[] = [
                                'text' => $block['settings']['button_2_text'],
                                'url' => $block['settings']['button_2_url'] ?? '#',
                                'style' => 'outline-light'
                            ];
                        }
                    }
                @endphp

                <label class="small text-muted font-weight-bold">{{ text('label_buttons') }}</label>
                <div id="buttons-container">
                    @foreach($buttons as $index => $btn)
                        <div class="input-group input-group-sm mb-2 button-row">
                            <input type="text" name="settings[buttons][{{ $index }}][text]" class="form-control"
                                placeholder="{{ text('placeholder_text') }}" value="{{ $btn['text'] }}">
                            <input type="text" name="settings[buttons][{{ $index }}][url]" class="form-control w-50"
                                placeholder="{{ text('placeholder_url') }}" value="{{ $btn['url'] }}">
                            <select name="settings[buttons][{{ $index }}][style]" class="custom-select"
                                style="max-width: 60px;">
                                <option value="primary" {{ ($btn['style'] ?? '') == 'primary' ? 'selected' : '' }}>Fill</option>
                                <option value="outline-light" {{ ($btn['style'] ?? '') == 'outline-light' ? 'selected' : '' }}>
                                    Outline</option>
                            </select>
                            <div class="input-group-append">
                                <button class="btn btn-outline-danger" type="button"
                                    onclick="this.closest('.button-row').remove()">x</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" class="btn btn-sm btn-light border btn-block" onclick="addButton()">+
                    {{ text('btn_add_button') }}</button>

                <script>
                    function addButton() {
                        const container = document.getElementById('buttons-container');
                        const index = container.children.length;
                        const template = `
                                                                        <div class="input-group input-group-sm mb-2 button-row">
                                                                            <input type="text" name="settings[buttons][${index}][text]" class="form-control" placeholder="{{ text('placeholder_text') }}" value="Button">
                                                                            <input type="text" name="settings[buttons][${index}][url]" class="form-control w-50" placeholder="{{ text('placeholder_url') }}" value="#">
                                                                            <select name="settings[buttons][${index}][style]" class="custom-select" style="max-width: 60px;">
                                                                                <option value="primary">Fill</option>
                                                                                <option value="outline-light">Outline</option>
                                                                            </select>
                                                                            <div class="input-group-append">
                                                                                <button class="btn btn-outline-danger" type="button" onclick="this.closest('.button-row').remove()">x</button>
                                                                            </div>
                                                                        </div>
                                                                    `;
                        container.insertAdjacentHTML('beforeend', template);
                    }
                </script>
            @endif

            {{-- TEXT / HEADING --}}
            @if(isset($block['settings']['text']))
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_text_content') }}</label>
                    <textarea name="settings[text]" class="form-control form-control-sm"
                        rows="3">{{ $block['settings']['text'] }}</textarea>
                </div>
            @endif

            @if($block['type'] === 'heading')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_tag') }}</label>
                    <select name="settings[tag]" class="form-control form-control-sm">
                        <option value="h1" {{ ($block['settings']['tag'] ?? '') == 'h1' ? 'selected' : '' }}>H1</option>
                        <option value="h2" {{ ($block['settings']['tag'] ?? '') == 'h2' ? 'selected' : '' }}>H2</option>
                        <option value="h3" {{ ($block['settings']['tag'] ?? '') == 'h3' ? 'selected' : '' }}>H3</option>
                        <option value="h4" {{ ($block['settings']['tag'] ?? '') == 'h4' ? 'selected' : '' }}>H4</option>
                        <option value="p" {{ ($block['settings']['tag'] ?? '') == 'p' ? 'selected' : '' }}>
                            {{ text('option_paragraph') }}</option>
                    </select>
                </div>
            @endif

            {{-- BUTTON --}}
            @if($block['type'] === 'button')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_link_url') }}</label>
                    <input type="text" name="settings[url]" class="form-control form-control-sm"
                        value="{{ $block['settings']['url'] ?? '#' }}">
                </div>
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_style') }}</label>
                    <select name="settings[style]" class="form-control form-control-sm">
                        <option value="primary" {{ ($block['settings']['style'] ?? '') == 'primary' ? 'selected' : '' }}>
                            {{ text('style_primary') }}
                        </option>
                        <option value="secondary" {{ ($block['settings']['style'] ?? '') == 'secondary' ? 'selected' : '' }}>
                            {{ text('style_secondary') }}
                        </option>
                        <option value="outline-primary" {{ ($block['settings']['style'] ?? '') == 'outline-primary' ? 'selected' : '' }}>{{ text('style_outline_primary') }}</option>
                        <option value="light" {{ ($block['settings']['style'] ?? '') == 'light' ? 'selected' : '' }}>
                            {{ text('style_light') }}
                        </option>
                        <option value="dark" {{ ($block['settings']['style'] ?? '') == 'dark' ? 'selected' : '' }}>
                            {{ text('style_dark') }}
                        </option>
                        <option value="link" {{ ($block['settings']['style'] ?? '') == 'link' ? 'selected' : '' }}>
                            {{ text('style_link') }}
                        </option>
                    </select>
                </div>
            @endif

            {{-- IMAGE --}}
            @if($block['type'] === 'image')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_image_url') }}</label>
                    <input type="text" name="settings[url]" class="form-control form-control-sm"
                        value="{{ $block['settings']['url'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_alt_text') }}</label>
                    <input type="text" name="settings[alt]" class="form-control form-control-sm"
                        value="{{ $block['settings']['alt'] ?? '' }}">
                </div>
            @endif

            {{-- CONTAINER --}}
            @if($block['type'] === 'container')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_width') }}</label>
                    <select name="settings[width]" class="form-control form-control-sm">
                        <option value="container" {{ ($block['settings']['width'] ?? '') == 'container' ? 'selected' : '' }}>
                            {{ text('width_fixed_container') }}
                        </option>
                        <option value="container-fluid" {{ ($block['settings']['width'] ?? '') == 'container-fluid' ? 'selected' : '' }}>{{ text('width_full_width') }}</option>
                    </select>
                </div>
            @endif

            {{-- CARD --}}
            @if($block['type'] === 'card')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_shadow') }}</label>
                    <select name="settings[shadow]" class="form-control form-control-sm">
                        <option value="shadow-none" {{ ($block['settings']['shadow'] ?? '') == 'shadow-none' ? 'selected' : '' }}>{{ text('shadow_none') }}</option>
                        <option value="shadow-sm" {{ ($block['settings']['shadow'] ?? '') == 'shadow-sm' ? 'selected' : '' }}>
                            {{ text('shadow_small') }}
                        </option>
                        <option value="shadow" {{ ($block['settings']['shadow'] ?? '') == 'shadow' ? 'selected' : '' }}>
                            {{ text('shadow_regular') }}
                        </option>
                        <option value="shadow-lg" {{ ($block['settings']['shadow'] ?? '') == 'shadow-lg' ? 'selected' : '' }}>
                            {{ text('shadow_large') }}
                        </option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_border_radius') }}</label>
                    <input type="text" name="settings[border_radius]" class="form-control form-control-sm"
                        value="{{ $block['settings']['border_radius'] ?? '0.5rem' }}">
                </div>
            @endif

            {{-- GRID --}}
            @if($block['type'] === 'grid-2')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_gap') }}</label>
                    <input type="text" name="settings[gap]" class="form-control form-control-sm"
                        value="{{ $block['settings']['gap'] ?? '1rem' }}">
                </div>
            @endif

            {{-- PRODUCT LIST --}}
            @if($block['type'] === 'product-list')
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_limit') }}</label>
                    <input type="number" name="settings[limit]" class="form-control form-control-sm"
                        value="{{ $block['settings']['limit'] ?? 4 }}">
                </div>
                <div class="form-group">
                    <label class="small text-muted font-weight-bold">{{ text('label_columns') }}</label>
                    <input type="number" name="settings[columns]" class="form-control form-control-sm"
                        value="{{ $block['settings']['columns'] ?? 4 }}">
                </div>
            @endif

            <button type="submit" class="btn btn-primary btn-block mt-3">{{ text('btn_update') }}
                {{ ucfirst($block['type']) }}</button>
        </form>
    </div>
</div>
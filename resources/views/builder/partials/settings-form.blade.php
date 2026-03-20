@props(['block'])

<div class="p-3">
    <h6 class="font-weight-bold border-bottom pb-2 mb-3">Settings: {{ ucfirst($block['type']) }}</h6>

    <form
        hx-post="{{ route('builder.block.update', ['website' => request()->route('website'), 'blockId' => $block['id']]) }}"
        hx-trigger="input changed delay:500ms" hx-swap="none">

        <ul class="nav nav-tabs nav-fill mb-3" role="tablist">
            <li class="nav-item">
                <a class="nav-link active small py-1" data-toggle="tab" href="#content-tab-{{$block['id']}}">Content</a>
            </li>
            <li class="nav-item">
                <a class="nav-link small py-1" data-toggle="tab" href="#style-tab-{{$block['id']}}">Styles</a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- CONTENT TAB -->
            <div class="tab-pane fade show active" id="content-tab-{{$block['id']}}">
                @if(in_array($block['type'], ['text', 'heading', 'button']))
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Text</label>
                        <input type="text" name="data[text]" class="form-control form-control-sm"
                            value="{{ $block['data']['text'] ?? '' }}">
                    </div>
                @endif

                @if($block['type'] === 'heading')
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Level</label>
                        <select name="data[level]" class="form-control form-control-sm">
                            @foreach(['1', '2', '3', '4', '5', '6'] as $h)
                                <option value="{{ $h }}" {{ ($block['data']['level'] ?? '') == $h ? 'selected' : '' }}>H{{ $h }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($block['type'] === 'button')
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">URL</label>
                        <input type="text" name="data[url]" class="form-control form-control-sm"
                            value="{{ $block['data']['url'] ?? '#' }}">
                    </div>
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Style</label>
                        <select name="data[style]" class="form-control form-control-sm">
                            <option value="primary" {{ ($block['data']['style'] ?? '') == 'primary' ? 'selected' : '' }}>
                                Primary</option>
                            <option value="secondary" {{ ($block['data']['style'] ?? '') == 'secondary' ? 'selected' : '' }}>
                                Secondary</option>
                            <option value="outline-primary" {{ ($block['data']['style'] ?? '') == 'outline-primary' ? 'selected' : '' }}>Outline</option>
                        </select>
                    </div>
                @endif

                @if($block['type'] === 'image')
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Image URL</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="data[src]" class="form-control"
                                value="{{ $block['data']['src'] ?? '' }}" placeholder="https://...">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button"
                                    onclick="alert('Media Manager coming soon!')">
                                    <i class="bi bi-image"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Alt Text</label>
                        <input type="text" name="data[alt]" class="form-control form-control-sm"
                            value="{{ $block['data']['alt'] ?? '' }}">
                    </div>
                @endif

                @if($block['type'] === 'product-list')
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Count</label>
                        <input type="number" name="data[count]" class="form-control form-control-sm"
                            value="{{ $block['data']['count'] ?? 3 }}">
                    </div>
                @endif
            </div>

            <!-- STYLES TAB -->
            <div class="tab-pane fade" id="style-tab-{{$block['id']}}">
                <!-- Layout -->
                <h6 class="text-xs text-uppercase text-muted font-weight-bold mt-2 mb-2">Spacing</h6>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="small text-muted mb-0">Padding Y</label>
                        <input type="text" name="styles[padding-top]" class="form-control form-control-sm"
                            placeholder="20px" value="{{ $block['styles']['padding-top'] ?? '' }}"
                            title="Top/Bottom Padding">
                        <input type="hidden" name="styles[padding-bottom]"
                            value="{{ $block['styles']['padding-top'] ?? '' }}">
                        {{-- Note: Simulating PY for now to keep it simple, or separate inputs --}}
                    </div>
                    <div class="col-6 mb-2">
                        <label class="small text-muted mb-0">Padding X</label>
                        <input type="text" name="styles[padding-left]" class="form-control form-control-sm"
                            placeholder="20px" value="{{ $block['styles']['padding-left'] ?? '' }}">
                        <input type="hidden" name="styles[padding-right]"
                            value="{{ $block['styles']['padding-left'] ?? '' }}">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="small text-muted mb-0">Margin Y</label>
                        <input type="text" name="styles[margin-top]" class="form-control form-control-sm"
                            placeholder="10px" value="{{ $block['styles']['margin-top'] ?? '' }}">
                        <input type="hidden" name="styles[margin-bottom]"
                            value="{{ $block['styles']['margin-bottom'] ?? '' }}">
                    </div>
                </div>

                <!-- Typography -->
                <h6 class="text-xs text-uppercase text-muted font-weight-bold mt-2 mb-2">Typography</h6>
                <div class="form-group mb-2">
                    <label class="small text-muted mb-0">Align</label>
                    <div class="btn-group btn-group-sm w-100" role="group">
                        @foreach(['left', 'center', 'right'] as $align)
                            <input type="radio" class="btn-check" name="styles[text-align]"
                                id="align-{{$align}}-{{$block['id']}}" value="{{ $align }}" {{ ($block['styles']['text-align'] ?? '') === $align ? 'checked' : '' }} autocomplete="off"
                                style="display:none;">
                            <label
                                class="btn btn-outline-secondary {{ ($block['styles']['text-align'] ?? '') === $align ? 'active' : '' }}"
                                for="align-{{$align}}-{{$block['id']}}"
                                onclick="this.parentNode.querySelectorAll('label').forEach(l=>l.classList.remove('active')); this.classList.add('active');">{{ ucfirst($align) }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label class="small text-muted mb-0">Font Size</label>
                    <input type="text" name="styles[font-size]" class="form-control form-control-sm"
                        placeholder="16px / 1.5rem" value="{{ $block['styles']['font-size'] ?? '' }}">
                </div>

                <!-- Appearance -->
                <h6 class="text-xs text-uppercase text-muted font-weight-bold mt-2 mb-2">Appearance</h6>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="small text-muted mb-0">Text Color</label>
                        <input type="color" name="styles[color]" class="form-control form-control-sm p-1"
                            value="{{ $block['styles']['color'] ?? '#000000' }}" style="height:30px;">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="small text-muted mb-0">Bg Color</label>
                        <input type="color" name="styles[background-color]" class="form-control form-control-sm p-1"
                            value="{{ $block['styles']['background-color'] ?? '#ffffff' }}" style="height:30px;">
                    </div>
                </div>
                <div class="form-group mb-2">
                    <label class="small text-muted mb-0">Border Radius</label>
                    <input type="text" name="styles[border-radius]" class="form-control form-control-sm"
                        placeholder="4px" value="{{ $block['styles']['border-radius'] ?? '' }}">
                </div>
            </div>
        </div>

        @csrf
    </form>
</div>
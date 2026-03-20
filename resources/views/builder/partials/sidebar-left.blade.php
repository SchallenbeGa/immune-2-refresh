@php
    $mode = $mode ?? 'editor'; // 'editor' or 'flow'
@endphp

<ul class="nav nav-tabs mb-3" id="sidebarTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" id="structure-tab" data-toggle="tab" href="#structure" role="tab">
            {{ $mode === 'flow' ? 'Templates' : 'Pages' }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="blocks-tab" data-toggle="tab" href="#blocks" role="tab">Blocks</a>
    </li>
</ul>

<div class="tab-content" id="sidebarContent">
    {{-- Tab 1: Structure (Pages or Templates) --}}
    <div class="tab-pane fade show active" id="structure" role="tabpanel">
        @if($mode === 'editor')
            <!-- Editor Mode: Page List -->
            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="text-uppercase text-muted small font-weight-bold mb-0">Pages</h6>
                    <button class="btn btn-xs btn-outline-primary"
                        onclick="document.getElementById('new-page-form').style.display = 'block'"><i
                            class="bi bi-plus"></i></button>
                </div>

                <div id="new-page-form" style="display: none;" class="mb-2">
                    <form hx-post="{{ route('builder.pages.store', $website->id) }}" hx-target="#page-list"
                        hx-swap="innerHTML"
                        hx-on:htmx:after-on-load="this.reset(); this.parentElement.style.display='none'">
                        @csrf
                        <div class="input-group input-group-sm">
                            <input type="text" name="name" class="form-control" placeholder="Page Name" required>
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">Add</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div id="page-list">
                    @include('builder.partials.page-list', ['website' => $website])
                    <input type="hidden" id="active-page-id" value="">
                </div>
            </div>
        @elseif($mode === 'flow')
            <!-- Flow Mode: Templates -->
            <p class="text-muted small mb-3">Drag to canvas to create</p>

            <div class="mb-3">
                <small class="text-uppercase text-muted font-weight-bold" style="font-size: 0.7rem;">Core Pages</small>
                <div class="template-item mt-2 mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab"
                    draggable="true" ondragstart="event.dataTransfer.setData('items/template', 'home')">
                    <i class="bi bi-house-door mr-2 text-primary"></i> <span class="font-weight-500">Home / Landing</span>
                </div>
                <div class="template-item mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab" draggable="true"
                    ondragstart="event.dataTransfer.setData('items/template', 'about')">
                    <i class="bi bi-people mr-2 text-primary"></i> <span class="font-weight-500">About Us</span>
                </div>
                <div class="template-item mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab" draggable="true"
                    ondragstart="event.dataTransfer.setData('items/template', 'contact')">
                    <i class="bi bi-envelope mr-2 text-primary"></i> <span class="font-weight-500">Contact Us</span>
                </div>
            </div>

            <div class="mb-3">
                <small class="text-uppercase text-muted font-weight-bold" style="font-size: 0.7rem;">Content &
                    Commerce</small>
                <div class="template-item mt-2 mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab"
                    draggable="true" ondragstart="event.dataTransfer.setData('items/template', 'services')">
                    <i class="bi bi-gear-wide-connected mr-2 text-primary"></i> <span
                        class="font-weight-500">Services</span>
                </div>
                <div class="template-item mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab" draggable="true"
                    ondragstart="event.dataTransfer.setData('items/template', 'product')">
                    <i class="bi bi-bag mr-2 text-primary"></i> <span class="font-weight-500">Product Detail</span>
                </div>
                <div class="template-item mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab" draggable="true"
                    ondragstart="event.dataTransfer.setData('items/template', 'blog')">
                    <i class="bi bi-layout-text-window-reverse mr-2 text-primary"></i> <span class="font-weight-500">Blog /
                        News</span>
                </div>
                <div class="template-item mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab" draggable="true"
                    ondragstart="event.dataTransfer.setData('items/template', 'portfolio')">
                    <i class="bi bi-grid-3x3-gap mr-2 text-primary"></i> <span class="font-weight-500">Portfolio</span>
                </div>
            </div>

            <div>
                <small class="text-uppercase text-muted font-weight-bold" style="font-size: 0.7rem;">Utility</small>
                <div class="template-item mt-2 mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-grab"
                    draggable="true" ondragstart="event.dataTransfer.setData('items/template', 'basic')">
                    <i class="bi bi-square mr-2 text-muted"></i> <span class="font-weight-500">Empty Page</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Tab 2: Blocks (Shared) --}}
    <div class="tab-pane fade" id="blocks" role="tabpanel">
        <div id="draggable-components" class="mb-4">
            <p class="text-muted small mb-3">Drag into canvas / page</p>

            <h6 class="text-uppercase text-muted small font-weight-bold mb-2">Core</h6>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="container">
                <i class="bi bi-square mr-3 text-primary"></i> <span class="font-weight-500">Container</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="grid-2">
                <i class="bi bi-layout-split mr-3 text-primary"></i> <span class="font-weight-500">2 Columns</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="text">
                <i class="bi bi-fonts mr-3 text-primary"></i> <span class="font-weight-500">Text</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="heading">
                <i class="bi bi-type-h1 mr-3 text-primary"></i> <span class="font-weight-500">Heading</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="button">
                <i class="bi bi-hand-index mr-3 text-primary"></i> <span class="font-weight-500">Button</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="image">
                <i class="bi bi-image mr-3 text-primary"></i> <span class="font-weight-500">Image</span>
            </div>

            <h6 class="text-uppercase text-muted small font-weight-bold mb-2 mt-3">Interactive</h6>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="card">
                <i class="bi bi-card-text mr-3 text-primary"></i> <span class="font-weight-500">Card</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="form">
                <i class="bi bi-input-cursor-text mr-3 text-primary"></i> <span class="font-weight-500">Form</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="product-list">
                <i class="bi bi-bag mr-3 text-primary"></i> <span class="font-weight-500">Products</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="slider">
                <i class="bi bi-images mr-3 text-primary"></i> <span class="font-weight-500">Slider</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="modal">
                <i class="bi bi-window mr-3 text-primary"></i> <span class="font-weight-500">Modal</span>
            </div>
            <div class="component-item d-flex align-items-center mb-2 px-3 py-2 bg-white rounded border shadow-sm cursor-pointer"
                data-type="custom-code">
                <i class="bi bi-code-slash mr-3 text-primary"></i> <span class="font-weight-500">Custom Code</span>
            </div>
        </div>
    </div>
</div>
@props(['height' => '500px', 'data' => null])

<div data-cms-component="design" contenteditable="false"
    data-cms-props="{{ json_encode(['height' => $height, 'data' => $data]) }}" {{ $attributes->merge(['class' => 'my-8']) }}>

    <div class="immune-design-placeholder" style="height: {{ $height }};">
        <span style="color:#94a3b8; font-weight:500;">
            <svg style="display:inline-block;vertical-align:middle;margin-right:8px;" width="20" height="20"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path
                    d="M12 2a10 10 0 1 0 10 10 10.011 10.011 0 0 0-10-10zm0 14a4 4 0 1 1 4-4 4.005 4.005 0 0 1-4 4zm0-6a2 2 0 1 0 2 2 2.002 2.002 0 0 0-2-2z" />
            </svg>
            Canvas
        </span>
    </div>
</div>
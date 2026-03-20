@props([
    'questions' => [],
    'title' => 'Frequently Asked Questions',
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="faq"
        data-cms-props="{{ json_encode(['questions' => $questions, 'title' => $title]) }}"
    @endif
    class="aw-faq-block" 
    style="margin: 24px 0;"
>
    @if($title)
        <h3 class="mb-4">{{ $title }}</h3>
    @endif
    <div class="accordion" id="faq-{{ $blockId ?? 'faq' }}">
        @foreach($questions as $index => $item)
            <div class="card mb-2">
                <div class="card-header" id="faq-heading-{{ $blockId ?? 'faq' }}-{{ $index }}">
                    <h5 class="mb-0">
                        <button class="btn btn-link {{ $index !== 0 ? 'collapsed' : '' }}" 
                                type="button" 
                                data-toggle="collapse" 
                                data-target="#faq-collapse-{{ $blockId ?? 'faq' }}-{{ $index }}">
                            {{ $item['question'] ?? '' }}
                        </button>
                    </h5>
                </div>
                <div id="faq-collapse-{{ $blockId ?? 'faq' }}-{{ $index }}" 
                     class="collapse {{ $index === 0 ? 'show' : '' }}" 
                     data-parent="#faq-{{ $blockId ?? 'faq' }}">
                    <div class="card-body">
                        {{ $item['answer'] ?? '' }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

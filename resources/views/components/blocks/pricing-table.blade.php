@props([
    'plans' => [],
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="pricing-table"
        data-cms-props="{{ json_encode(['plans' => $plans]) }}"
    @endif
    class="aw-pricing-table-block" 
    style="margin: 24px 0;"
>
    <div class="row">
        @foreach($plans as $plan)
            <div class="col-md-4 mb-4">
                <div class="card h-100 {{ ($plan['featured'] ?? false) ? 'border-primary shadow-lg' : 'border' }}">
                    @if($plan['featured'] ?? false)
                        <div class="card-header bg-primary text-white text-center">
                            <small>MOST POPULAR</small>
                        </div>
                    @endif
                    <div class="card-body text-center">
                        <h4 class="card-title">{{ $plan['name'] ?? 'Plan' }}</h4>
                        <h2 class="my-3">
                            {{ $plan['price'] ?? '$0' }}
                            <small class="text-muted">{{ $plan['period'] ?? '/month' }}</small>
                        </h2>
                        <ul class="list-unstyled my-4">
                            @foreach(($plan['features'] ?? []) as $feature)
                                <li class="mb-2">
                                    <i class="bi bi-check-circle text-success mr-2"></i> {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ $plan['button_url'] ?? '#' }}" 
                           class="btn btn-{{ ($plan['featured'] ?? false) ? 'primary' : 'outline-primary' }} btn-block">
                            {{ $plan['button_text'] ?? 'Get Started' }}
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

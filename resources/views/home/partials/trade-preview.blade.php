<div id="trade-post-preview" style="padding:0.5rem" hx-swap-oob="true">
  @if (isset($trades) && $trades->count() > 0)
  <h4 class="fst-italic">Recent trades</h4>
  <ul class="list-unstyled" style="padding-left: 0px;">
  @endif
  @forelse ($trades as $entry)
  <li style="
  list-style: none;

  background: rgba(var(--bs-tertiary-bg-rgb),var(--bs-bg-opacity))!important;
  box-shadow: 6px 0px 0px {{ $entry->side === 'BUY' ? '#77DD77' : '#FF6961' }};
  outline: transparent;
  position: relative;
  user-select: none;
  -webkit-user-select: none;
  touch-action: manipulation;">
   
      <div class="col-lg-8" style="margin-bottom:0.2rem;">
        <h5 class="mb-0">{{ $entry->name }} - {{ $entry->side}} at {{ $entry->price}}</h5>
        <small class="text-body-secondary">{{ $entry->updated_at }}</small>
      </div>
    
  </li>
  @empty
  <h2>No trades are here... yet.</h2>
  @endforelse
  @if (isset($trades) && $trades->count() > 0)
  </ul>
  @endif
</div>
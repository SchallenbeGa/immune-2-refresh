<div class="card">
  <div class="card-block">
    <p class="card-text">{{ $comment->body }}</p>
  </div>
  <div class="card-footer">
   
    &nbsp;
   
    <span>{{ $comment->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}
</span>
  </div>
</div>

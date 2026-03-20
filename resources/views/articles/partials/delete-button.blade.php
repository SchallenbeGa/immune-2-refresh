
<form hx-target="#app-body" class="inline" hx-delete="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}" method="POST">
      @csrf
      @method('DELETE')
      <i class="ion-trash-a"></i>
      <button type="submit" class="btn btn-outline-danger btn-sm delete-button">
  
      {{text('delete_article_btn')}}
  </button>
      </form>
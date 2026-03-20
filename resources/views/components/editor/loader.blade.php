@if(auth()->check() && auth()->user()->role >= 3)
    @vite(['resources/js/visual-editor/index.js', 'resources/css/visual-editor.css'])
@endif
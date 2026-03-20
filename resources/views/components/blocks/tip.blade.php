@props(['title', 'content' => ''])
<x-article.tip :title="$title" :content="$content">
    {!! $content !!}
</x-article.tip>
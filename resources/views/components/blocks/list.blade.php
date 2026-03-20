@props(['items', 'style' => 'ul'])
@if($style === 'ol')
    <ol data-cms-component="list" data-cms-props="{{ json_encode(['items' => $items, 'style' => $style]) }}">
        @foreach($items as $item)
            <li>{!! $item !!}</li>
        @endforeach
    </ol>
@else
    <ul data-cms-component="list" data-cms-props="{{ json_encode(['items' => $items, 'style' => $style]) }}">
        @foreach($items as $item)
            <li>{!! $item !!}</li>
        @endforeach
    </ul>
@endif
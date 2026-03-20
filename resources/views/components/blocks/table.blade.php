@props([
    'headers' => [],
    'rows' => [],
    'striped' => false,
    'bordered' => true,
    'hover' => true,
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="table"
        data-cms-props="{{ json_encode(compact('headers', 'rows', 'striped', 'bordered', 'hover')) }}"
    @endif
    class="aw-table-block" 
    style="margin: 24px 0; overflow-x: auto;"
>
    <table class="table {{ $striped ? 'table-striped' : '' }} {{ $bordered ? 'table-bordered' : '' }} {{ $hover ? 'table-hover' : '' }}">
        @if(count($headers) > 0)
            <thead>
                <tr>
                    @foreach($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{!! $cell !!}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
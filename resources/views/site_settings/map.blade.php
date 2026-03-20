@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Laravel Page Map</h1>
    <p>This visualization shows how your routes and views are connected.</p>
    <div id="network" style="height:80vh; border:1px solid #ccc;"></div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // ✅ Create unique node IDs and type distinction
    var nodes = new vis.DataSet([
        @foreach($routes as $route)
            {   id: 'route:{{ $route['name'] ?? $route['method'] . ':' . $route['uri'] }}', label: '{{ $route['uri'] }}', color: '#10b981', shape: 'ellipse' },
        @endforeach
        @foreach($graph as $view)
            { id: 'view:{{ $view['node'] }}', label: '{{ basename($view['node']) }}', color: '#3b82f6', shape: 'box' },
        @endforeach
    ]);

    // ✅ Edges connect views → routes
    var edges = [
        @foreach($graph as $view)
            @foreach($view['links'] as $link)
                { from: 'view:{{ $view['node'] }}', to: 'route:{{ $link }}', arrows: 'to' },
            @endforeach
        @endforeach
    ];

    var container = document.getElementById('network');
    var data = { nodes: nodes, edges: edges };

    var options = {
        nodes: { font: { color: '#fff', size: 16 } },
        edges: { color: '#888', arrows: { to: { enabled: true } }, smooth: true },
        physics: { stabilization: false, barnesHut: { springLength: 200 } }
    };

    new vis.Network(container, data, options);
});
</script>
@endsection
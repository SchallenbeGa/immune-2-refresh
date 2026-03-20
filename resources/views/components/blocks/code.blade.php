@props(['content'])
<pre data-cms-component="code" data-cms-props="{{ json_encode(['content' => $content]) }}"
    style="background:rgba(0,0,0,0.3);padding:12px;border-radius:6px;overflow-x:auto;font-size:13px;color:#cbd5e1"><code>{{ $content }}</code></pre>
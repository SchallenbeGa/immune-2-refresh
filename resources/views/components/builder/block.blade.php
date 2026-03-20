@props(['block', 'websiteId', 'editable' => true, 'dynamicData' => null])

@php
    $website = \App\Domains\Publishing\Models\Website::find($websiteId);
@endphp

@include('builder.partials.component-renderer', [
    'block' => $block,
    'website' => $website,
    'pageId' => request('page_id'), // Optional context
    'editable' => $editable,
    'dynamicData' => $dynamicData
])

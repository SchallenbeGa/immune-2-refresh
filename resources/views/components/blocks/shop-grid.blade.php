@props(['modelId' => null])

@php
    $customModel = \App\Domains\Platform\Models\CustomModel::find($modelId);
    $entries = $customModel ? $customModel->entries()->latest()->get() : collect();
@endphp

@include('websites.partials.shop-grid', compact('customModel', 'entries'))
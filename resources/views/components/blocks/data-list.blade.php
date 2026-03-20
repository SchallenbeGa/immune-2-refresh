@props(['modelId' => null])

@php
    $dataModel = \App\Domains\Platform\Models\DataModel::with('fields')->find($modelId);
    $records = $dataModel ? $dataModel->records()->latest()->limit(12)->get() : collect();
@endphp

@include('websites.partials.data-list', compact('dataModel', 'records'))
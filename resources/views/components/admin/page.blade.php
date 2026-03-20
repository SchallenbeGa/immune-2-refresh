@props(['active' => null, 'models' => []])

@extends('layouts.app_admin')

@section('content')
    <div class="container">
        <div class="row dashboard">
            <div id="form-message" @if (isset($oob_swap) && $oob_swap) hx-swap-oob="true" @endif>
                @include('components.form-success-message')
            </div>

            <x-admin.sidebar :active="$active" :models="$models" />

            <div id="admin-content" class="col-md-9">
                {{ $slot }}
            </div>
        </div>
    </div>
@endsection
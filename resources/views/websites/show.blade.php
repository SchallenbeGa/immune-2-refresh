@php
    $page_title = $page->name . ' - ' . $website->name;
@endphp
<x-public.layout :page_title="$page_title" :with_navbar="false">
    <div class="website-preview">
        {{-- Website Header/Nav --}}
        <nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm">
            <div class="container">
                <a class="navbar-brand font-weight-bold" href="{{ route('public.site.home', $website->id) }}">
                    {{ $website->name }}
                </a>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#siteNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="siteNav">
                    <ul class="navbar-nav ml-auto">
                        @foreach($navPages as $navPage)
                            <li
                                class="nav-item {{ request()->is('*/' . $navPage->slug) || ($navPage->is_homepage && request()->routeIs('public.site.home')) ? 'active' : '' }}">
                                <a class="nav-link"
                                    href="{{ $navPage->is_homepage ? route('public.site.home', $website->id) : route('public.site.page', [$website->id, $navPage->slug]) }}">
                                    {{ $navPage->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </nav>

        {{-- Page Content --}}
        <main class="website-content">
            @if(is_array($page->content) && count($page->content) > 0)
                @foreach($page->content as $block)
                    <div class="content-block">
                        <x-builder.block :block="$block" :editable="false" :websiteId="$website->id" :dynamicData="$dynamicData ?? null" />
                    </div>
                @endforeach
            @else
                <div class="container py-5 text-center">
                    <p class="text-muted">This page has no content yet.</p>
                </div>
            @endif
        </main>

        {{-- Generic Footer if not in content --}}
        @if(collect($page->content)->where('type', 'footer')->isEmpty())
            <footer class="bg-dark text-white py-4 mt-5">
                <div class="container text-center">
                    <p class="mb-0">&copy; {{ date('Y') }} {{ $website->name }}. All rights reserved.</p>
                </div>
            </footer>
        @endif
    </div>

    <style>
        /* Ensure content blocks look decent */
        .website-content img {
            max-width: 100%;
            height: auto;
        }
    </style>
</x-public.layout>
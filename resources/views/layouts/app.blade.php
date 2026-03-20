<x-public.layout :page_title="$page_title ?? null" :navbar_active="$navbar_active ?? null">
  {{ $slot ?? '' }}
  @yield('content')
</x-public.layout>
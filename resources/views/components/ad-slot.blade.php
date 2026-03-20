@if(!empty($site_settings['ads_enabled']) && $site_settings['ads_enabled'])
    @if(($site_settings['ads_provider'] ?? '') === 'google')
        <ins class="adsbygoogle"
            style="display:block"
            data-ad-client="{{ $site_settings['ads_client_id'] }}"
            data-ad-slot="{{ $slot }}"
            data-ad-format="auto"
            data-full-width-responsive="true"></ins>

        <script>
            (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    @endif
@endif

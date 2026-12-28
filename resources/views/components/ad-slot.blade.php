{{-- One Google ad (AdSense). It stays hidden until the visitor accepts cookies, and is never shown to the admin. --}}
@if (\App\Models\Setting::showsAds() && ! auth()->user()?->is_admin)
    <aside {{ $attributes->class('ad') }} data-ad aria-label="Advertisement" hidden>
        <span class="ad__label">Advertisement</span>
        <ins
            class="adsbygoogle"
            style="display: block"
            data-ad-client="{{ \App\Models\Setting::get('adsense_client') }}"
            data-ad-slot="{{ \App\Models\Setting::get('adsense_slot') }}"
            data-ad-format="auto"
            data-full-width-responsive="true"
        ></ins>
    </aside>
@endif

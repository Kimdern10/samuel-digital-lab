@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
    'current' => null,
])

@php
    $site = \App\Models\Setting::values();
    $seoPage = \App\Models\Setting::SEO_PAGES[(string) request()->route()?->getName()] ?? null;
    $title = $seoPage && filled($site["seo_{$seoPage}_title"]) ? $site["seo_{$seoPage}_title"] : $title;
    $description = $seoPage && filled($site["seo_{$seoPage}_description"]) ? $site["seo_{$seoPage}_description"] : $description;
    $needsConsent = \App\Models\Setting::needsConsent();
    $isAdmin = (bool) auth()->user()?->is_admin;
    $pageTitle = filled($title) ? $title.' · '.$site['business_name'] : $site['business_name'].' · '.$site['seo_title'];
    $metaDescription = $description ?: $site['seo_description'];
    $whatsApp = \App\Support\WhatsApp::link($site['whatsapp_primary'], 'Hello '.$site['business_name'].', I would like a website.');
    $socials = array_filter(['Facebook' => $site['facebook_url'], 'Instagram' => $site['instagram_url'], 'X' => $site['x_url'], 'LinkedIn' => $site['linkedin_url'], 'TikTok' => $site['tiktok_url']]);
    // Section links scroll on the home page, and open it without a full reload from anywhere else
    $onHome = request()->routeIs('home');
    $links = array_filter([
        'Services' => route('home').'#services',
        'Work' => route('work.index'),
        'About' => route('about'),
        'Blog' => \App\Models\Post::query()->published()->exists() ? route('blog.index') : null,
        'Process' => route('home').'#process',
        'Contact' => route('home').'#contact',
    ]);
@endphp

<!DOCTYPE html>
<html lang="en-NG">
    <head>
        <meta charset="utf-8">
        @if (filled($site['google_tag_manager_id']) && ! $isAdmin)
            {{-- Google's own tag code. Its cookies stay off until the visitor accepts them (site.js turns them on) --}}
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                (() => {
                    let choice = 'denied';
                    try { choice = localStorage.getItem('sdl-cookie-consent-ads') === 'accepted' ? 'granted' : 'denied'; } catch (error) {}
                    gtag('consent', 'default', { ad_storage: choice, ad_user_data: choice, ad_personalization: choice, analytics_storage: choice });
                    gtag('set', 'ads_data_redaction', choice === 'denied');
                })();
            </script>
            <script async src="https://www.googletagmanager.com/gtm.js?id={{ $site['google_tag_manager_id'] }}"></script>
            <script>
                gtag('js', new Date());
            </script>
        @endif
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <meta name="theme-color" content="#06110b">

        <meta property="og:type" content="{{ $type }}">
        <meta property="og:site_name" content="{{ $site['business_name'] }}">
        <meta property="og:title" content="{{ $title ?: $pageTitle }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:locale" content="en_NG">
        <meta property="og:image" content="{{ $image ?: asset('brand/share.png') }}">
        @unless ($image)
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="{{ $site['business_name'] }}: web design and development in Nigeria">
        @endunless
        <meta name="twitter:card" content="summary_large_image">

        @if ($logoUrl = \App\Models\Setting::logoUrl())
            <link rel="icon" href="{{ $logoUrl }}" type="image/webp">
            <link rel="apple-touch-icon" href="{{ $logoUrl }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
            <link rel="icon" href="/brand/logo-icon-512.png" type="image/png" sizes="512x512">
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif

        <script>document.documentElement.classList.add('js'); try { var t = localStorage.getItem('flux.appearance'), old = localStorage.getItem('sdl-theme'); if (! t && (old === 'light' || old === 'dark')) { t = old; localStorage.setItem('flux.appearance', t); } localStorage.removeItem('sdl-theme'); if (t === 'light' || t === 'dark') { document.documentElement.dataset.theme = t; } } catch (e) {}</script>

        @fonts('plus-jakarta-sans')
        @vite(['resources/css/site.css', 'resources/js/site.js'])

        @if (filled($site['google_site_verification']))
            <meta name="google-site-verification" content="{{ $site['google_site_verification'] }}">
        @endif
        @if (filled($site['bing_site_verification']))
            <meta name="msvalidate.01" content="{{ $site['bing_site_verification'] }}">
        @endif
        @if (filled($site['adsense_client']))
            <meta name="google-adsense-account" content="{{ $site['adsense_client'] }}">
        @endif

        @unless ($isAdmin)
            {{-- Google's scripts are only loaded by site.js after the visitor accepts cookies --}}
            @if (filled($site['google_analytics_id']))
                <meta name="analytics-id" content="{{ $site['google_analytics_id'] }}">
            @endif
            @if (filled($site['google_tag_manager_id']))
                <meta name="tag-manager-id" content="{{ $site['google_tag_manager_id'] }}">
            @endif
            @if (filled($site['google_ads_id']))
                <meta name="google-ads-id" content="{{ $site['google_ads_id'] }}" data-label="{{ $site['google_ads_label'] }}">
            @endif
            @if (\App\Models\Setting::showsAds())
                <meta name="adsense-client" content="{{ $site['adsense_client'] }}">
            @endif
        @endunless

        @livewireStyles

        {{ $head ?? '' }}
    </head>
    <body>
        <a class="skip" href="#main">Skip to content</a>
        <div class="progress" aria-hidden="true"></div>

        <header class="site-header">
            <div class="container">
                <a class="brand" href="{{ route('home') }}" wire:navigate.hover aria-label="{{ $site['business_name'] }} home"><x-site-logo /></a>
                <nav class="site-nav" aria-label="Main">
                    @foreach ($links as $label => $href)
                        <a href="{{ $href }}" @unless ($onHome && str_contains($href, '#')) wire:navigate.hover @endunless @if ($current === strtolower($label)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="header-tools">
                    @auth
                        @if (auth()->user()->is_admin)
                            <a class="btn btn--sm btn--header" href="{{ route('dashboard') }}" data-test="admin-dashboard-link">Dashboard</a>
                        @else
                            <a class="btn btn--sm btn--header" href="{{ route('portal') }}" data-test="portal-link">My account</a>
                        @endif
                    @endauth
                    <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Switch light or dark mode">
                        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    </button>
                    <a class="btn btn--primary btn--sm" href="{{ route('home') }}#contact" @unless ($onHome) wire:navigate.hover @endunless>Get a quote <x-site-icon name="arrow-right" /></a>
                    <button class="icon-btn menu-toggle" type="button" data-menu-toggle aria-label="Open menu" aria-expanded="false" aria-controls="mobile-menu"><span></span><span></span></button>
                </div>
            </div>
        </header>

        <nav class="mobile-menu" id="mobile-menu" aria-label="Main (mobile)">
            @foreach ($links as $label => $href)
                <a href="{{ $href }}" @unless ($onHome && str_contains($href, '#')) wire:navigate.hover @endunless>{{ $label }}</a>
            @endforeach
            <a class="btn btn--primary" href="{{ route('home') }}#contact" @unless ($onHome) wire:navigate.hover @endunless>Get a free quote <x-site-icon name="arrow-right" /></a>
            @auth
                <a class="btn btn--ghost-light" href="{{ auth()->user()->is_admin ? route('dashboard') : route('portal') }}">{{ auth()->user()->is_admin ? 'Go to your dashboard' : 'My account' }}</a>
            @endauth
        </nav>

        <main id="main">
            {{ $slot }}
        </main>

        <footer class="site-footer">
            <div class="container">
                <div class="footer__grid">
                    <div class="footer__brand">
                        <a class="brand" href="{{ route('home') }}" wire:navigate.hover aria-label="{{ $site['business_name'] }} home"><x-site-logo /></a>
                        <p>{{ $site['tagline'] }}</p>
                        <a class="btn btn--primary btn--sm" href="{{ $whatsApp }}" target="_blank" rel="noopener">Chat on WhatsApp <x-site-icon name="arrow-right" /></a>
                        <livewire:newsletter-form />
                    </div>
                    <div>
                        <h4>Explore</h4>
                        <ul>
                            @foreach ($links as $label => $href)
                                <li><a href="{{ $href }}" @unless ($onHome && str_contains($href, '#')) wire:navigate.hover @endunless>{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <h4>Contact</h4>
                        <ul>
                            @foreach (array_filter([$site['whatsapp_primary'], $site['whatsapp_secondary']]) as $number)
                                <li><a href="{{ \App\Support\WhatsApp::link($number) }}" target="_blank" rel="noopener">{{ $number }}</a></li>
                            @endforeach
                            @if (filled($site['email']))
                                <li><a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></li>
                            @endif
                            <li>{{ $site['city'] }}</li>
                            <li><a href="{{ route('awka') }}" wire:navigate.hover>Web designer in Awka</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4>Follow us</h4>
                        <ul>
                            @forelse ($socials as $label => $url)
                                <li><a href="{{ $url }}" rel="noopener me" target="_blank">{{ $label }}</a></li>
                            @empty
                                <li><a href="{{ $whatsApp }}" target="_blank" rel="noopener">WhatsApp</a></li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                @php($letters = mb_str_split($site['business_name']))
                <div class="footer__name" style="--letters: {{ count($letters) }}" data-letters aria-hidden="true">
                    <div>@foreach ($letters as $letter)<span style="--n: {{ $loop->index }}">{{ $letter === ' ' ? "\u{00A0}" : $letter }}</span>@endforeach</div>
                </div>
                <div class="footer__bottom">
                    <span>© {{ now()->year }} {{ $site['business_name'] }} · {{ $site['city'] }}</span>
                    <span>
                        <a href="{{ route('privacy') }}" wire:navigate.hover>Privacy policy</a>
                        @if ($needsConsent)
                            · <button type="button" class="link-button" data-cookie-settings>Cookie settings</button>
                        @endif
                        · Designed and built in Nigeria.
                    </span>
                </div>
            </div>
        </footer>

        @if ($needsConsent && ! $isAdmin)
            <div class="cookie" data-cookie-banner role="dialog" aria-live="polite" aria-label="Cookie notice" hidden>
                <p>We use cookies to count visits{{ \App\Models\Setting::usesGoogleAdvertising() ? ', for Google ads' : '' }} and improve this website. <a href="{{ route('privacy') }}" wire:navigate.hover>Learn more</a></p>
                <div class="cookie__actions">
                    <button type="button" class="btn btn--outline btn--sm" data-cookie-choice="declined">Decline</button>
                    <button type="button" class="btn btn--primary btn--sm" data-cookie-choice="accepted">Accept</button>
                </div>
            </div>
        @endif

        <a class="wa-float" href="{{ $whatsApp }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4C2.7 15.6 2.2 13.8 2.2 12 2.2 6.6 6.6 2.2 12 2.2c2.6 0 5.1 1 6.9 2.9 1.9 1.9 2.9 4.3 2.9 6.9 0 5.4-4.4 9.8-9.8 9.8zm8.4-18.2C18.2 1.3 15.2 0 12 0 5.4 0 0 5.4 0 12c0 2.1.6 4.2 1.6 6L0 24l6.2-1.6c1.8 1 3.8 1.5 5.8 1.5 6.6 0 12-5.4 12-12 0-3.2-1.3-6.2-3.6-8.4z"/></svg>
        </a>
        @unless (auth()->user()?->is_admin)
            {{-- Counts the visit for the Visitors page in the admin, once the page is really on screen --}}
            <script data-navigate-once>
                (() => {
                    let lastPath = null;
                    let from = document.referrer;

                    const count = () => {
                        if (location.pathname === lastPath) {
                            return;
                        }

                        lastPath = location.pathname;

                        fetch('{{ route('visit', absolute: false) }}', {
                            method: 'POST',
                            keepalive: true,
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: JSON.stringify({ path: lastPath, from }),
                        }).catch(() => {});

                        from = '';
                    };

                    document.addEventListener('livewire:navigated', count);
                    count();
                })();
            </script>
        @endunless
        @livewireScripts
    </body>
</html>

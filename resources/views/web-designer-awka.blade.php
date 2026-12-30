@use('App\Models\Setting')
@use('App\Support\CostEstimator')
@use('App\Support\WhatsApp')

@php
    $site = Setting::values();
    $works = \App\Models\Work::query()->published()->ordered()->take(3)->get();
    $types = CostEstimator::siteTypes();
    $questions = [
        'How much does a website cost in Awka?' => 'It depends on the kind of website and what it must do. The starting prices are on this page, and you get a fixed price in writing before any work begins.',
        'Do you only work with businesses in Awka?' => 'No. We are based in Awka and we build websites for businesses across Nigeria. Everything can be done on WhatsApp and by phone, and you follow the work on a private link.',
        'How long will my website take?' => 'A landing page takes about 3 days, a business website about 14 days, and a blog, news website or online shop about 21 days. We agree the date before we start.',
        'How do I pay?' => 'You pay half to start and the balance on launch day, when you are happy with the website.',
        'Will my website show on Google?' => 'We set up Google Search Console, a sitemap and clear page titles so Google can find your pages. Nobody can promise you first place, but a fast and clear website gives you a fair chance.',
    ];
@endphp

<x-layouts::site
    title="Web designer in Awka, Anambra State"
    description="Need a web designer in Awka? {{ $site['business_name'] }} builds fast business websites, online shops and blogs for businesses in Awka, Onitsha, Nnewi and across Nigeria."
>
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@type' => 'Service',
            'serviceType' => 'Web design',
            'name' => 'Web design in Awka',
            'url' => route('awka'),
            'provider' => ['@type' => 'ProfessionalService', 'name' => $site['business_name'], 'url' => route('home'), 'telephone' => '+'.WhatsApp::number($site['whatsapp_primary'])],
            'areaServed' => [['@type' => 'City', 'name' => 'Awka'], ['@type' => 'State', 'name' => 'Anambra State'], ['@type' => 'Country', 'name' => 'Nigeria']],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <section class="page-hero">
        <div class="hero__bg" aria-hidden="true">
            <div class="hero__grid"></div>
            <div class="signals"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
            <div class="blob blob--1"></div>
            <div class="blob blob--3"></div>
        </div>
        <div class="container">
            <h1 data-reveal>Web designer in <span class="gradient-text">Awka</span></h1>
            <p class="lede" data-reveal style="--delay: .08s">{{ $site['business_name'] }} is based in Awka, Anambra State. We build websites that open fast on mobile data, show up on Google and bring you calls and WhatsApp messages.</p>
            <div class="hero__ctas" data-reveal style="--delay: .16s">
                <a class="btn btn--primary" href="{{ route('home') }}#contact" wire:navigate.hover>Get a free quote <x-site-icon name="arrow-right" /></a>
                <a class="btn btn--ghost-light" href="{{ WhatsApp::link($site['whatsapp_primary'], 'Hello '.$site['business_name'].', I am looking for a web designer in Awka.') }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
            </div>
        </div>
    </section>

    @if (count($types) > 0)
        <section class="section">
            <div class="container">
                <div class="section-head" data-reveal>
                    <h2>What we build, and what it costs</h2>
                    <p>These are starting prices. Your final price is fixed after a short chat.</p>
                </div>
                <div class="services" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr))">
                    @foreach ($types as $type)
                        <article class="card service" data-reveal style="--delay: {{ ($loop->index % 3) * 0.08 }}s">
                            <h3>{{ $type['name'] }}</h3>
                            <div class="service__price"><div><b>₦{{ number_format((int) $type['price']) }}</b><small>starting price</small></div></div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section section--soft">
        <div class="container">
            <div class="section-head" data-reveal>
                <h2>Why work with a web designer near you</h2>
            </div>
            <div class="article article-wrap" data-reveal style="margin-left: 0">
                <p>Your customers in Awka, Onitsha, Nnewi and Ekwulobia mostly find you on a phone, using mobile data. So we build for that first: small pictures, clear words, and a WhatsApp button that is easy to reach.</p>
                <p>You deal directly with the person building your website, from the first message to launch day. You follow the work on a private link, and after launch you can change your own text, photos and prices.</p>
                <ul>
                    <li><strong>Shops and markets:</strong> show your products and take orders or payments online.</li>
                    <li><strong>Schools and churches:</strong> share news, dates and how to reach you.</li>
                    <li><strong>Hotels, clinics and services:</strong> let people see your prices and book or call.</li>
                    <li><strong>News and blogs:</strong> publish stories that load quickly for your readers.</li>
                </ul>
            </div>
        </div>
    </section>

    @if ($works->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head" data-reveal>
                    <h2>Websites we have built</h2>
                </div>
                <div class="work-grid">
                    @foreach ($works as $work)
                        <x-work-card :work="$work" data-reveal style="--delay: {{ $loop->index * 0.08 }}s" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section section--soft">
        <div class="container faq">
            <div class="section-head" data-reveal>
                <h2>Questions and answers</h2>
            </div>
            <div class="faq__list">
                @foreach ($questions as $question => $answer)
                    <details @if ($loop->first) open @endif>
                        <summary>{{ $question }}</summary>
                        <div class="faq__answer">{{ $answer }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <div style="padding-top: 80px">@include('partials.lead-band')</div>
</x-layouts::site>

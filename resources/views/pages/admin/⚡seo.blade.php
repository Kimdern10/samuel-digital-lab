<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\Work;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('SEO & ads')] class extends Component {
    /** @var array<string, string> */
    public array $pages = [];

    public string $googleCode = '';

    public string $bingCode = '';

    public string $analyticsId = '';

    public string $tagManagerId = '';

    public string $adsId = '';

    public string $adsLabel = '';

    public string $adsenseClient = '';

    public string $adsenseSlot = '';

    /**
     * Load the saved settings.
     */
    public function mount(): void
    {
        $settings = Setting::values();

        $this->pages = array_intersect_key($settings, array_flip($this->pageKeys()));
        $this->googleCode = $settings['google_site_verification'];
        $this->bingCode = $settings['bing_site_verification'];
        $this->analyticsId = $settings['google_analytics_id'];
        $this->tagManagerId = $settings['google_tag_manager_id'];
        $this->adsId = $settings['google_ads_id'];
        $this->adsLabel = $settings['google_ads_label'];
        $this->adsenseClient = $settings['adsense_client'];
        $this->adsenseSlot = $settings['adsense_slot'];
    }

    /**
     * The settings that hold page titles and descriptions.
     *
     * @return list<string>
     */
    private function pageKeys(): array
    {
        $keys = ['seo_title', 'seo_description'];

        foreach (Setting::SEO_PAGES as $page) {
            $keys[] = "seo_{$page}_title";
            $keys[] = "seo_{$page}_description";
        }

        return $keys;
    }

    /**
     * How many pages the sitemap lists.
     */
    #[Computed]
    public function sitemapCount(): int
    {
        $posts = Post::query()->published()->count();

        return 5 + Work::query()->published()->count() + ($posts > 0 ? $posts + 1 : 0);
    }

    /**
     * Save the titles and descriptions shown on Google.
     */
    public function savePages(): void
    {
        $this->validate([
            'pages.seo_title' => ['required', 'string', 'max:70'],
            'pages.seo_description' => ['required', 'string', 'max:300'],
            'pages.*' => ['nullable', 'string', 'max:300'],
        ], attributes: ['pages.seo_title' => 'home page title', 'pages.seo_description' => 'home page description']);

        Setting::put(array_map(
            fn (?string $value): string => trim((string) $value),
            array_intersect_key($this->pages, array_flip($this->pageKeys())),
        ));

        Flux::toast(variant: 'success', text: __('Saved. Google shows the change after its next visit, often within a few days.'));
    }

    /**
     * Save the codes that prove to Google and Bing that this website is yours.
     */
    public function saveVerification(): void
    {
        $this->googleCode = $this->codeFrom($this->googleCode);
        $this->bingCode = $this->codeFrom($this->bingCode);

        $this->validate([
            'googleCode' => ['nullable', 'regex:/^[A-Za-z0-9_\-]{20,100}$/'],
            'bingCode' => ['nullable', 'regex:/^[A-Za-z0-9]{16,64}$/'],
        ], [
            'googleCode.regex' => 'Paste the whole "HTML tag" from Search Console, or only the code inside content="...".',
            'bingCode.regex' => 'Paste the whole meta tag from Bing Webmaster Tools, or only the code inside content="...".',
        ]);

        Setting::put(['google_site_verification' => $this->googleCode, 'bing_site_verification' => $this->bingCode]);

        Flux::toast(variant: 'success', text: __('Saved. Now go back to Search Console and click Verify.'));
    }

    /**
     * Find the code inside a pasted meta tag.
     */
    private function codeFrom(string $pasted): string
    {
        return trim(preg_match('/content=["\']([^"\']+)["\']/', $pasted, $found) === 1 ? $found[1] : $pasted);
    }

    /**
     * Save the Google Analytics measurement ID (or turn statistics off when empty).
     */
    public function saveAnalytics(): void
    {
        $this->analyticsId = strtoupper(trim($this->analyticsId));

        $this->validate(['analyticsId' => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/']], [
            'analyticsId.regex' => 'This should look like G-ABC123XYZ. Find it in Google Analytics → Admin → Data streams.',
        ]);

        Setting::put(['google_analytics_id' => $this->analyticsId]);

        Flux::toast(variant: 'success', text: $this->analyticsId === '' ? __('Visitor statistics turned off.') : __('Visitor statistics turned on.'));
    }

    /**
     * Save the Google Tag Manager container. The whole code from Google can be pasted too.
     */
    public function saveTagManager(): void
    {
        $this->tagManagerId = strtoupper(trim($this->tagManagerId));

        if (preg_match('/GTM-[A-Z0-9]{4,12}/', $this->tagManagerId, $found) === 1) {
            $this->tagManagerId = $found[0];
        }

        $this->validate(['tagManagerId' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/']], [
            'tagManagerId.regex' => 'This should look like GTM-ABC1234. Find it at the top of tagmanager.google.com.',
        ]);

        Setting::put(['google_tag_manager_id' => $this->tagManagerId]);

        Flux::toast(variant: 'success', text: $this->tagManagerId === '' ? __('Google Tag Manager turned off.') : __('Google Tag Manager turned on.'));
    }

    /**
     * Save the Google Ads account, used to see which ads bring requests.
     */
    public function saveGoogleAds(): void
    {
        $this->adsId = trim($this->adsId);
        $this->adsLabel = trim($this->adsLabel);

        // Google shows both together as AW-123456789/AbCdEf.
        if (str_contains($this->adsId, '/')) {
            [$this->adsId, $this->adsLabel] = explode('/', $this->adsId, 2);
        }

        $this->adsId = strtoupper($this->adsId);

        $this->validate([
            'adsId' => ['nullable', 'required_with:adsLabel', 'regex:/^AW-[0-9]{6,15}$/'],
            'adsLabel' => ['nullable', 'regex:/^[A-Za-z0-9_\-]{5,60}$/'],
        ], [
            'adsId.required_with' => 'Add the conversion ID too. It looks like AW-123456789.',
            'adsId.regex' => 'This should look like AW-123456789.',
            'adsLabel.regex' => 'The label is the part after the slash, e.g. AbC-D_efG.',
        ]);

        Setting::put(['google_ads_id' => $this->adsId, 'google_ads_label' => $this->adsLabel]);

        Flux::toast(variant: 'success', text: $this->adsId === '' ? __('Google Ads tracking turned off.') : __('Google Ads tracking saved.'));
    }

    /**
     * Save the AdSense account and ad unit.
     */
    public function saveAdsense(): void
    {
        $this->adsenseClient = strtolower(trim($this->adsenseClient));
        $this->adsenseSlot = trim($this->adsenseSlot);

        if (str_starts_with($this->adsenseClient, 'pub-')) {
            $this->adsenseClient = 'ca-'.$this->adsenseClient;
        }

        $this->validate([
            'adsenseClient' => ['nullable', 'required_with:adsenseSlot', 'regex:/^ca-pub-[0-9]{10,20}$/'],
            'adsenseSlot' => ['nullable', 'regex:/^[0-9]{6,15}$/'],
        ], [
            'adsenseClient.required_with' => 'Add your publisher ID too. It looks like ca-pub-1234567890123456.',
            'adsenseClient.regex' => 'This should look like ca-pub-1234567890123456.',
            'adsenseSlot.regex' => 'The ad unit ID is only numbers, e.g. 1234567890.',
        ]);

        Setting::put(['adsense_client' => $this->adsenseClient, 'adsense_slot' => $this->adsenseSlot]);

        Flux::toast(variant: 'success', text: __('AdSense settings saved.'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('SEO & ads') }}</flux:heading>
        <flux:text class="mt-1">{{ __('How your website looks on Google, your sitemap, visitor statistics and adverts.') }}</flux:text>
    </div>

    <flux:card class="grid gap-4">
        <div>
            <flux:heading size="lg">{{ __('1. Titles on Google') }}</flux:heading>
            <flux:text class="mt-1">{{ __('What people read in search results before they click. Leave a page empty to keep its normal text. Each blog article and work has its own box when you edit it.') }}</flux:text>
        </div>

        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text class="text-sm">{{ parse_url(route('home'), PHP_URL_HOST) }}</flux:text>
            <div class="font-medium">{{ \App\Models\Setting::get('business_name') }} · {{ $pages['seo_title'] }}</div>
            <flux:text class="text-sm">{{ $pages['seo_description'] }}</flux:text>
        </div>

        <form wire:submit="savePages" class="grid gap-4">
            <flux:input wire:model.live.debounce.400ms="pages.seo_title" :label="__('Home page title')" :description="__('Say what you do and where, e.g. Web design & development in Nigeria.')" />
            <flux:textarea wire:model.live.debounce.400ms="pages.seo_description" :label="__('Home page description')" :description="__('About 150 characters.')" rows="2" />
            @foreach (['work' => __('Our work'), 'blog' => __('Blog'), 'about' => __('About'), 'call' => __('Book a call')] as $key => $label)
                <div class="grid gap-4" wire:key="seo-{{ $key }}">
                    <flux:input wire:model="pages.seo_{{ $key }}_title" :label="__(':page page title', ['page' => $label])" />
                    <flux:textarea wire:model="pages.seo_{{ $key }}_description" :label="__(':page page description', ['page' => $label])" rows="2" />
                </div>
            @endforeach
            <div><flux:button variant="primary" type="submit">{{ __('Save titles') }}</flux:button></div>
        </form>
    </flux:card>

    <flux:card class="grid gap-4">
        <div>
            <flux:heading size="lg">{{ __('2. Sitemap and Google Search Console') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Your sitemap updates itself when you publish. It lists :count pages now.', ['count' => $this->sitemapCount]) }}</flux:text>
        </div>
        <div class="font-mono text-sm">{{ route('sitemap') }}</div>
        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" icon="arrow-top-right-on-square" :href="route('sitemap')" target="_blank">{{ __('Open sitemap') }}</flux:button>
            <flux:button size="sm" icon="arrow-top-right-on-square" href="https://search.google.com/search-console" target="_blank">{{ __('Open Search Console') }}</flux:button>
        </div>
        <flux:text class="text-sm">{{ __('In Search Console choose "URL prefix", type your website address, then "HTML tag". Paste the tag below and save, click Verify there, then open Sitemaps and submit sitemap.xml.') }}</flux:text>
        <form wire:submit="saveVerification" class="grid gap-4">
            <flux:input wire:model="googleCode" :label="__('Google Search Console tag')" placeholder="google-site-verification" />
            <flux:input wire:model="bingCode" :label="__('Bing tag (optional)')" placeholder="msvalidate.01" />
            <div><flux:button type="submit">{{ __('Save') }}</flux:button></div>
        </form>
    </flux:card>

    <flux:card class="grid gap-4">
        <div>
            <flux:heading size="lg">{{ __('3. Google Analytics') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Free statistics from Google. Create a property at analytics.google.com, then paste its Measurement ID here. Visitors are asked first, and your own visits while logged in are not counted.') }}</flux:text>
        </div>
        <form wire:submit="saveAnalytics" class="flex flex-wrap items-end gap-3">
            <flux:input wire:model="analyticsId" :label="__('Measurement ID')" placeholder="G-ABC123XYZ" class="max-w-64" />
            <flux:button type="submit">{{ __('Save') }}</flux:button>
        </form>
        @if (\App\Models\Setting::get('google_analytics_id') !== '')
            <flux:text class="text-sm"><flux:badge size="sm" color="green">{{ __('On') }}</flux:badge> {{ __('Leave the box empty and save to turn it off.') }}</flux:text>
        @endif
    </flux:card>

    <flux:card class="grid gap-4">
        <div>
            <flux:heading size="lg">{{ __('4. Google Tag Manager') }}</flux:heading>
            <flux:text class="mt-1">{{ __('One place to manage Google tags without changing your website. If you add Analytics or Google Ads inside Tag Manager, leave their boxes on this page empty, or visits are counted twice.') }}</flux:text>
        </div>
        <form wire:submit="saveTagManager" class="flex flex-wrap items-end gap-3">
            <flux:input wire:model="tagManagerId" :label="__('Container ID')" placeholder="GTM-ABC1234" class="max-w-64" />
            <flux:button type="submit">{{ __('Save') }}</flux:button>
        </form>
        @if (\App\Models\Setting::get('google_tag_manager_id') !== '')
            <flux:text class="text-sm"><flux:badge size="sm" color="green">{{ __('On') }}</flux:badge> {{ __('Leave the box empty and save to turn it off.') }}</flux:text>
        @endif
    </flux:card>

    <flux:card class="grid gap-4">
        <div>
            <flux:heading size="lg">{{ __('5. Google Ads: pay to be found') }}</flux:heading>
            <flux:text class="mt-1">{{ __('For when you advertise your business on Google. This tells Google Ads when a visitor sends a quote request or books a call, so you know which ads work. Paste the conversion ID and label from ads.google.com → Goals → Conversions.') }}</flux:text>
        </div>
        <form wire:submit="saveGoogleAds" class="grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="adsId" :label="__('Conversion ID')" placeholder="AW-123456789" />
                <flux:input wire:model="adsLabel" :label="__('Conversion label')" placeholder="AbC-D_efG" />
            </div>
            <div><flux:button type="submit">{{ __('Save') }}</flux:button></div>
        </form>
        @if (\App\Models\Setting::get('google_ads_id') !== '')
            <flux:text class="text-sm"><flux:badge size="sm" color="green">{{ __('On') }}</flux:badge> {{ __('Leave both boxes empty and save to turn it off.') }}</flux:text>
        @endif
    </flux:card>

    <flux:card class="grid gap-4">
        <div>
            <flux:heading size="lg">{{ __('6. Google AdSense: earn from ads') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Shows one Google ad under each blog article, and nowhere else, so adverts do not pull clients away from your services. Google must approve your website first. Turn "Auto ads" off in AdSense.') }}</flux:text>
        </div>
        <form wire:submit="saveAdsense" class="grid gap-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="adsenseClient" :label="__('Publisher ID')" placeholder="ca-pub-1234567890123456" />
                <flux:input wire:model="adsenseSlot" :label="__('Ad unit ID')" placeholder="1234567890" />
            </div>
            <flux:text class="text-sm">{{ __('While you wait for approval, save only the publisher ID. Ads start when you add the ad unit ID.') }}</flux:text>
            <div><flux:button type="submit">{{ __('Save') }}</flux:button></div>
        </form>
        @if (\App\Models\Setting::showsAds())
            <flux:text class="text-sm"><flux:badge size="sm" color="green">{{ __('On') }}</flux:badge> {{ __('Leave both boxes empty and save to turn ads off.') }}</flux:text>
        @endif
    </flux:card>
</div>

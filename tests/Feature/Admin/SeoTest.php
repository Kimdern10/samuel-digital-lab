<?php

use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;

test('the admin can change how a page looks on Google', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::admin.seo')
        ->set('pages.seo_about_title', 'Web developer in Awka')
        ->set('pages.seo_about_description', 'Meet the developer behind Samuel Digital Lab.')
        ->call('savePages')
        ->assertHasNoErrors();

    $this->get(route('about'))
        ->assertSee('<title>Web developer in Awka', escape: false)
        ->assertSee('content="Meet the developer behind Samuel Digital Lab."', escape: false);
});

test('the Search Console code is found inside a pasted tag', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::admin.seo')
        ->set('googleCode', '<meta name="google-site-verification" content="abcDEF123456_-abcDEF123456" />')
        ->call('saveVerification')
        ->assertHasNoErrors();

    $this->get(route('home'))->assertSee('<meta name="google-site-verification" content="abcDEF123456_-abcDEF123456">', escape: false);
});

test('Google Ads needs a real ID and accepts the ID and label together', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::admin.seo')
        ->set('adsId', '12345')
        ->call('saveGoogleAds')
        ->assertHasErrors('adsId');

    Livewire::test('pages::admin.seo')
        ->set('adsId', 'AW-123456789/AbC-D_efG')
        ->call('saveGoogleAds')
        ->assertHasNoErrors();

    expect(Setting::get('google_ads_id'))->toBe('AW-123456789')
        ->and(Setting::get('google_ads_label'))->toBe('AbC-D_efG');
});

test('ads.txt appears once an AdSense account is saved', function () {
    $this->get(route('ads'))->assertNotFound();

    Setting::put(['adsense_client' => 'ca-pub-1234567890123456']);

    $this->get(route('ads'))->assertOk()->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
});

test('the Tag Manager ID is found inside the code Google gives, and its cookies wait for consent', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::admin.seo')
        ->set('tagManagerId', '<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-ABC1234"></script>')
        ->call('saveTagManager')
        ->assertHasNoErrors();

    auth()->logout();
    $this->get(route('home'))
        ->assertSee('<meta name="tag-manager-id" content="GTM-ABC1234">', escape: false)
        ->assertSee('data-cookie-banner', escape: false)
        ->assertSee('https://www.googletagmanager.com/gtm.js?id=GTM-ABC1234', escape: false)
        ->assertSee("let choice = 'denied'", escape: false);

    $this->get(route('privacy'))->assertSee('Until you accept cookies it does not store any');
});

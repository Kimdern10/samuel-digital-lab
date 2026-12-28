<?php

use App\Models\User;
use App\Models\Visit;

const VISITOR_PHONE_AGENT = 'Mozilla/5.0 (Linux; Android 14; SM-A155F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36';

test('opening a page is counted without saving the ip address', function () {
    $this->withHeader('User-Agent', VISITOR_PHONE_AGENT)
        ->postJson(route('visit'), ['path' => '/about', 'from' => 'https://www.google.com/'])
        ->assertNoContent();

    $visit = Visit::query()->sole();

    expect($visit->path)->toBe('/about')
        ->and($visit->source)->toBe('google.com')
        ->and($visit->device)->toBe('Phone')
        ->and($visit->browser)->toBe('Chrome')
        ->and(json_encode($visit->getAttributes()))->not->toContain('127.0.0.1');
});

test('bots, private pages and the admin are not counted', function () {
    $this->withHeader('User-Agent', 'Googlebot/2.1')->postJson(route('visit'), ['path' => '/']);
    $this->withHeader('User-Agent', VISITOR_PHONE_AGENT)->postJson(route('visit'), ['path' => '/admin']);
    $this->withHeader('User-Agent', VISITOR_PHONE_AGENT)->postJson(route('visit'), ['path' => '/not-a-page/at/all']);

    $this->actingAs(User::factory()->admin()->create())
        ->withHeader('User-Agent', VISITOR_PHONE_AGENT)->postJson(route('visit'), ['path' => '/']);

    expect(Visit::query()->count())->toBe(0);
});

test('the admin sees visitors and the pages they opened', function () {
    $this->withHeader('User-Agent', VISITOR_PHONE_AGENT)->postJson(route('visit'), ['path' => '/']);
    $this->withHeader('User-Agent', VISITOR_PHONE_AGENT)->postJson(route('visit'), ['path' => '/about']);

    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.visitors'))
        ->assertOk()
        ->assertSee('Phone')
        ->assertSee('Home page → About me')
        ->assertSee('Online now');
});

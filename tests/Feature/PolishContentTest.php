<?php

use App\Models\Faq;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;

test('the delivery times are made to match and the article is added as a draft', function () {
    $faq = Faq::factory()->create(['answer' => 'A business website takes about 7 days, a blog or news website about 14 days and an online shop about 21 days.']);
    $service = Service::factory()->create(['price' => null, 'price_note' => 'from · 14 days']);
    Setting::put(['speed_card_footer' => '218 tests passed', 'process_steps' => [['title' => 'Build', 'text' => 'We build.', 'note' => '7 to 14 days']]]);

    $this->artisan('app:polish-content')->assertSuccessful();
    $this->artisan('app:polish-content')->assertSuccessful();

    expect($faq->refresh()->answer)->toContain('about 14 days, and a blog, news website or online shop about 21 days')
        ->and($service->refresh()->price_note)->toBe('14 days')
        ->and(Setting::get('speed_card_footer'))->toBe('Tested before launch')
        ->and(Setting::list('process_steps')[0]['note'])->toBe('14 to 21 days')
        ->and(Post::query()->sole()->is_published)->toBeFalse();
});

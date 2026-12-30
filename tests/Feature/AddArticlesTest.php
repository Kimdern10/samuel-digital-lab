<?php

use App\Models\Post;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('the ready-made articles are added as drafts with pictures, once', function () {
    $this->artisan('app:add-articles')->assertSuccessful();
    $this->artisan('app:add-articles')->assertSuccessful();

    expect(Post::query()->count())->toBe(7)
        ->and(Post::query()->where('is_published', true)->exists())->toBeFalse()
        ->and(Post::query()->whereNull('cover_path')->exists())->toBeFalse();

    Post::query()->get()->each(function (Post $post): void {
        Storage::disk('public')->assertExists([$post->cover_path, str_replace('.webp', '-sm.webp', $post->cover_path)]);
    });
});

test('articles can be published straight away, and an existing article only gets its missing picture', function () {
    $prices = Post::factory()->create(['slug' => 'how-much-does-a-website-cost-in-nigeria', 'body' => 'My own words.', 'cover_path' => null]);

    $this->artisan('app:add-articles --publish')->assertSuccessful();

    expect($prices->refresh()->body)->toBe('My own words.')
        ->and($prices->cover_path)->toBe('posts/how-much-does-a-website-cost-in-nigeria.webp')
        ->and(Post::query()->published()->count())->toBeGreaterThanOrEqual(7);

    $this->get(route('blog.show', 'why-is-my-website-slow'))->assertOk()->assertSee('Why is my website slow');
});

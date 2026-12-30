<?php

use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('drawn pictures are swapped for photos, and pictures the owner chose are kept', function () {
    $photo = (string) file_get_contents(UploadedFile::fake()->image('photo.jpg', 1600, 900)->getRealPath());
    Http::fake(['images.unsplash.com/*' => Http::response($photo)]);
    Storage::disk('public')->put('posts/why-is-my-website-slow.webp', 'drawing');

    $drawn = Post::factory()->create(['slug' => 'why-is-my-website-slow', 'cover_path' => 'posts/why-is-my-website-slow.webp']);
    $chosen = Post::factory()->create(['slug' => 'put-your-business-on-google-maps', 'cover_path' => 'posts/my-shop.webp']);

    $this->artisan('app:use-photos')->assertSuccessful();

    expect($drawn->refresh()->cover_path)->not->toBe('posts/why-is-my-website-slow.webp')
        ->and($chosen->refresh()->cover_path)->toBe('posts/my-shop.webp');

    Storage::disk('public')->assertExists([$drawn->cover_path, str_replace('.webp', '-sm.webp', $drawn->cover_path)]);
    Storage::disk('public')->assertMissing('posts/why-is-my-website-slow.webp');
    Http::assertSentCount(1);
});

test('an article keeps its picture when the photo cannot be fetched', function () {
    Http::fake(['images.unsplash.com/*' => Http::response('', 404)]);
    $post = Post::factory()->create(['slug' => 'why-is-my-website-slow', 'cover_path' => 'posts/why-is-my-website-slow.webp']);

    $this->artisan('app:use-photos')->assertFailed();

    expect($post->refresh()->cover_path)->toBe('posts/why-is-my-website-slow.webp');
});

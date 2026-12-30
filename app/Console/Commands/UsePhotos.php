<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\Work;
use App\Support\ImageOptimizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('app:use-photos')]
#[Description('Swap the drawn blog pictures for real photos')]
class UsePhotos extends Command
{
    /**
     * Free photos from Unsplash (https://unsplash.com/license), by article.
     *
     * @var array<string, string>
     */
    private const array PHOTOS = [
        'how-much-does-a-website-cost-in-nigeria' => '1678693362793-e2fffac536d0',
        'put-your-business-on-google-maps' => '1748002369513-af0f999d9f1e',
        'website-or-instagram-for-your-business' => '1739271933163-8dcc7c8e8a3e',
        'what-to-prepare-before-you-get-a-website' => '1661860890799-ae6cac7c71b0',
        'how-to-accept-payments-on-your-website' => '1556740720-776b84291f8e',
        'why-is-my-website-slow' => '1698047681465-a75bcf38379e',
        'how-to-choose-a-web-designer-in-nigeria' => '1531482615713-2afd69097998',
        'com-or-com-ng-choosing-a-domain-name' => '1616499370260-485b3e5ed653',
    ];

    /**
     * Execute the console command. A picture the owner uploaded is never replaced.
     */
    public function handle(ImageOptimizer $images): int
    {
        $failed = 0;

        foreach (Post::query()->whereIn('slug', array_keys(self::PHOTOS))->get() as $post) {
            $drawing = "posts/{$post->slug}.webp";

            if ($post->cover_path !== null && $post->cover_path !== $drawing) {
                $this->line("Kept: {$post->title}");

                continue;
            }

            $path = $this->download(self::PHOTOS[$post->slug], $images);

            if ($path === null) {
                $failed++;
                $this->error("Could not get the photo: {$post->title}");

                continue;
            }

            $post->update(['cover_path' => $path]);
            Storage::disk('public')->delete([$drawing, Work::thumbPath($drawing)]);
            $this->info("Photo added: {$post->title}");
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Fetch one photo and store it, compressed, like any uploaded picture.
     */
    private function download(string $photo, ImageOptimizer $images): ?string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'photo');

        try {
            $response = Http::timeout(30)->retry(2, 1000)
                ->get("https://images.unsplash.com/photo-{$photo}?w=1600&h=900&fit=crop&fm=jpg&q=85");

            file_put_contents($file, $response->throw()->body());

            return $images->store(new UploadedFile($file, 'photo.jpg', test: true), 'posts');
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($file);
        }
    }
}

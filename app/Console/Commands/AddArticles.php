<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\Work;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

#[Signature('app:add-articles {--publish : Show the new articles on the website straight away}')]
#[Description('Add the ready-made blog articles and their pictures')]
class AddArticles extends Command
{
    /**
     * Execute the console command. Articles already in the blog are never changed, except to add a missing picture.
     */
    public function handle(): int
    {
        $added = 0;
        $published = 0;

        foreach (File::glob(resource_path('articles/*.md')) as $position => $file) {
            $slug = basename($file, '.md');
            [$details, $body] = $this->read($file);

            $post = Post::query()->firstOrCreate(['slug' => $slug], [
                'title' => $details['title'],
                'category' => $details['category'],
                'excerpt' => $details['excerpt'],
                'seo_description' => $details['seo'],
                'body' => $body,
                'is_published' => false,
            ]);

            $added += $post->wasRecentlyCreated ? 1 : 0;

            // A published date means the owner has already decided about this article
            if ($this->option('publish') && ! $post->is_published && $post->published_at === null) {
                $post->update(['is_published' => true, 'published_at' => now()->subMinutes($position)]);
                $published++;
            }
        }

        $pictures = $this->addMissingPictures();

        $this->info("Articles added: {$added}. Pictures added: {$pictures}. Published: {$published}.");

        if ($added > 0 && ! $this->option('publish')) {
            $this->info('The new articles are drafts. Read them in Admin > Blog.');
        }

        return self::SUCCESS;
    }

    /**
     * Give each article without a picture the one drawn for it.
     */
    private function addMissingPictures(): int
    {
        $disk = Storage::disk('public');
        $count = 0;

        foreach (Post::query()->whereNull('cover_path')->get() as $post) {
            $picture = resource_path("articles/covers/{$post->slug}.webp");

            if (! File::exists($picture)) {
                continue;
            }

            $path = "posts/{$post->slug}.webp";
            $disk->put($path, File::get($picture));
            $disk->put(Work::thumbPath($path), File::get(Work::thumbPath($picture)));
            $post->update(['cover_path' => $path]);
            $count++;
        }

        return $count;
    }

    /**
     * Read an article: "name: value" lines, then "---", then the text in Markdown.
     *
     * @return array{array{title: string, category: string, excerpt: string, seo: string}, string}
     */
    private function read(string $file): array
    {
        [$top, $body] = explode("\n---\n", str_replace("\r\n", "\n", File::get($file)), 2);
        $details = ['title' => '', 'category' => '', 'excerpt' => '', 'seo' => ''];

        foreach (explode("\n", $top) as $line) {
            [$name, $value] = explode(': ', $line, 2);

            if (array_key_exists($name, $details)) {
                $details[$name] = trim($value);
            }
        }

        return [$details, trim($body)];
    }
}

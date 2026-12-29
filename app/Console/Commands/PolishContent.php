<?php

namespace App\Console\Commands;

use App\Models\Faq;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Database\Seeders\PostSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:polish-content')]
#[Description('Make the delivery times match everywhere and add the website prices article as a draft, and show the business email')]
class PolishContent extends Command
{
    /**
     * The old wording and what replaces it. Text the owner has rewritten is left alone.
     *
     * @var array<string, string>
     */
    private const array WORDING = [
        'about 7 days, a blog or news website about 14 days and an online shop about 21 days' => 'about 14 days, and a blog, news website or online shop about 21 days',
        '7 to 14 days' => '14 to 21 days',
        '7 to 21 days for full' => '14 to 21 days for full',
        '218 tests passed' => 'Tested before launch',
        '| ₦150,000 | about 7 days |' => '| ₦150,000 | about 14 days |',
        '| ₦250,000 | about 14 days |' => '| ₦250,000 | about 21 days |',
    ];

    /**
     * Execute the console command. It is safe to run more than once.
     */
    public function handle(): int
    {
        foreach (Faq::query()->get() as $faq) {
            $faq->update(['answer' => $this->reword($faq->answer)]);
        }

        // "On quote from · 14 days" reads wrongly, so "from" only stays beside a price.
        foreach (Service::query()->whereNull('price')->where('price_note', 'like', 'from · %')->get() as $service) {
            $service->update(['price_note' => str_replace('from · ', '', (string) $service->price_note)]);
        }

        $saved = Setting::query()->whereIn('key', ['process_steps', 'why_points', 'speed_card_footer'])->pluck('value', 'key');
        Setting::put($saved->map(fn (?string $value): string => $this->reword((string) $value))->all());

        // The owner checked that the business mailbox works, so it replaces the personal one.
        if (Setting::get('email') === 'udochukwus060@gmail.com') {
            Setting::put(['email' => 'info@samueldigitallab.com']);
        }

        (new PostSeeder)->run();

        $post = Post::query()->where('slug', 'how-much-does-a-website-cost-in-nigeria')->sole();
        $post->update(['body' => $this->reword($post->body)]);

        $this->info('The delivery times now match.');
        $this->info($post->is_published ? 'The prices article is already published.' : 'The prices article is a draft: read it in Admin > Blog, then publish it.');

        return self::SUCCESS;
    }

    private function reword(string $text): string
    {
        return strtr($text, self::WORDING);
    }
}

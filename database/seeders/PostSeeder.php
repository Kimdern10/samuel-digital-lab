<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Seed a first article as a draft for the owner to check and publish.
     */
    public function run(): void
    {
        Post::query()->firstOrCreate(['slug' => 'how-much-does-a-website-cost-in-nigeria'], [
            'title' => 'How much does a website cost in Nigeria?',
            'excerpt' => 'Our starting prices for business, blog, e-commerce and landing page websites, what makes a website cost more, and the yearly fees to plan for.',
            'category' => 'Website prices',
            'seo_description' => 'What a website costs in Nigeria, with our starting prices: business websites from ₦150,000, blogs from ₦250,000, online shops from ₦350,000 and landing pages from ₦80,000.',
            'is_published' => false,
            'published_at' => null,
            'body' => <<<'MARKDOWN'
"How much is a website?" is the first question almost every business owner asks us. The honest answer is: it depends on what the website must do. This guide shows our own starting prices and what changes them, so you can plan before you talk to any developer.

## Our starting prices

| Type of website | Starting price | Ready in |
| --- | --- | --- |
| Landing page | ₦80,000 | about 3 days |
| Business or portfolio website | ₦150,000 | about 14 days |
| Blog or news website | ₦250,000 | about 21 days |
| E-commerce website | ₦350,000 | about 21 days |
| Custom web application | On quote | after a short chat |

These are starting prices. You get a fixed price in writing before any work begins, so there are no surprises.

## What makes a website cost more?

- **Number of pages.** A five-page business site costs less than a forty-page school website.
- **Features.** Online payments with Paystack or Flutterwave, bookings, member logins and admin panels all add work.
- **Content.** If we write the text or take photos for you, that is extra. If you already have them, it is quicker.
- **Speed and quality.** A slow website loses customers, because many people in Nigeria browse on mobile data. Testing and speeding up a site takes time, but it is worth it.

## Yearly costs to plan for

A website also needs a few things every year:

1. **Domain name** (for example yourbusiness.com.ng). The price depends on the ending you choose, such as .com or .com.ng.
2. **Hosting** (where the website lives). The price depends on the company and how busy your site is.
3. **Support and updates** (optional): our plan is ₦15,000 a month. It covers backups, security updates and small changes.

Ask for the yearly price before you pay for anything, because the renewal price can be higher than the first year.

## Is a cheap website worth it?

A website is there to bring you customers. A slow site, a site that looks wrong on phones, or one that Google cannot find costs you money every day. Before you choose a developer, ask these questions:

- Can I see websites you have built, and open them on my phone?
- Will the domain name be in my name?
- Can I change the text and pictures myself?
- What will I pay every year?
- Who helps me if something breaks?

## Get a fixed price for your website

Tell us what your business does and what the website should do. We will reply on WhatsApp within one working day with a fixed price and a timeline.
MARKDOWN,
        ]);
    }
}

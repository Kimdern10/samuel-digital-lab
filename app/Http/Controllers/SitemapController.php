<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use App\Models\Work;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * List the public pages for search engines.
     */
    public function __invoke(): Response
    {
        $works = Work::query()->published()->ordered()->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', [
                'works' => $works,
                'posts' => Post::query()->published()->get(['slug', 'updated_at']),
                'lastUpdated' => $works->max('updated_at'),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Tell search engines where the sitemap is and keep them out of the admin.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /settings',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * Tell Google AdSense which account may sell ads on this website.
     */
    public function ads(): Response
    {
        $client = Setting::get('adsense_client');

        abort_if($client === '', Response::HTTP_NOT_FOUND);

        return response('google.com, '.str_replace('ca-', '', $client).", DIRECT, f08c47fec0942fa0\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

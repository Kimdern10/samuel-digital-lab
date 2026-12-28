<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use App\Support\VisitorDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

class VisitController extends Controller
{
    /**
     * The public pages worth counting.
     */
    private const PAGES = ['home', 'work.index', 'work.show', 'blog.index', 'blog.show', 'about', 'consultation', 'privacy'];

    /**
     * Record that somebody opened a page. The page itself sends this once it is on screen,
     * so pages loaded early by hovering over a link are not counted.
     */
    public function __invoke(Request $request): Response
    {
        $agent = (string) $request->userAgent();
        $path = $this->publicPath((string) $request->input('path'));

        if ($path === null || $request->user()?->is_admin || VisitorDevice::isBot($agent)) {
            return response()->noContent();
        }

        $today = Visit::today();

        Visit::query()->create([
            'visited_on' => $today,
            'visitor' => hash_hmac('sha256', $today.'|'.$request->ip().'|'.$agent, (string) config('app.key')),
            'path' => $path,
            'source' => $this->source((string) $request->input('from'), $request->getHost()),
            'device' => VisitorDevice::device($agent),
            'browser' => VisitorDevice::browser($agent),
        ]);

        // Now and then, clear out records older than a year.
        if (random_int(1, 200) === 1) {
            Visit::query()->where('created_at', '<', now()->subYear())->delete();
        }

        return response()->noContent();
    }

    /**
     * The path, if it is one of the website's public pages.
     */
    private function publicPath(string $path): ?string
    {
        if (! str_starts_with($path, '/') || str_starts_with($path, '//') || strlen($path) > 255) {
            return null;
        }

        try {
            $name = Route::getRoutes()->match(Request::create($path))->getName();
        } catch (Throwable) {
            return null;
        }

        return in_array($name, self::PAGES, true) ? $path : null;
    }

    /**
     * The website the visitor came from, or null when they came directly.
     */
    private function source(string $from, string $ownHost): ?string
    {
        $host = parse_url($from, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = Str::of($host)->lower()->replaceStart('www.', '')->toString();
        $ownHost = Str::of($ownHost)->lower()->replaceStart('www.', '')->toString();

        return $host === $ownHost ? null : Str::limit($host, 100, '');
    }
}

<?php

namespace App\Support;

/**
 * Works out the kind of device and browser from the browser's own description of itself.
 */
class VisitorDevice
{
    /**
     * Search engines, link previews and other programs that are not people.
     */
    public static function isBot(string $agent): bool
    {
        return $agent === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|facebookexternalhit|curl|wget|python|java\/|go-http|monitor|uptime/i', $agent) === 1;
    }

    /**
     * Phone, Tablet or Computer.
     */
    public static function device(string $agent): string
    {
        return match (true) {
            preg_match('/ipad|tablet|kindle|silk/i', $agent) === 1,
            preg_match('/android/i', $agent) === 1 && preg_match('/mobile/i', $agent) !== 1 => 'Tablet',
            preg_match('/mobile|iphone|ipod|opera mini/i', $agent) === 1 => 'Phone',
            default => 'Computer',
        };
    }

    /**
     * The browser's everyday name. The order matters: most browsers also mention Chrome and Safari.
     */
    public static function browser(string $agent): string
    {
        $names = [
            'Facebook' => '/FBAN|FBAV/',
            'Instagram' => '/Instagram/',
            'TikTok' => '/musical_ly|BytedanceWebview|TikTok/i',
            'Opera' => '/OPR\/|Opera|OPiOS|OPT\//',
            'Edge' => '/Edg(e|A|iOS)?\//',
            'Samsung Internet' => '/SamsungBrowser/',
            'UC Browser' => '/UCBrowser/',
            'Phoenix' => '/Phoenix|TranssionBrowser/i',
            'Firefox' => '/Firefox|FxiOS/',
            'Chrome' => '/Chrome|CriOS/',
            'Safari' => '/Safari/',
        ];

        foreach ($names as $name => $pattern) {
            if (preg_match($pattern, $agent) === 1) {
                return $name;
            }
        }

        return 'Other';
    }
}

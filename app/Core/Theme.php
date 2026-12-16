<?php
declare(strict_types=1);

namespace App\Core;

/** Colour themes defined in public/assets/css/app.css (html[data-theme=...]). */
final class Theme
{
    public const DEFAULT = 'green';

    /** key => [name, [brand, accent, background] swatches for the picker] */
    public const THEMES = [
        'green' => ['SUST Green & Gold', ['#0d4a2f', '#d5af36', '#f6f3e8', '#157347']],
        'navy' => ['Navy & Gold', ['#0f2a4a', '#e0a526', '#f4f6fa', '#22508a']],
        'orange' => ['Navy & Logo Orange', ['#14213d', '#f7941d', '#f5f6f9', '#2b4f8f']],
        'graphite' => ['Graphite & Orange', ['#1d2025', '#f7941d', '#f5f5f6', '#a64d00']],
        'plum' => ['Plum & Rose', ['#3a1c3b', '#db5b9d', '#f8f3f7', '#8e2f68']],
        'ocean' => ['Ocean Teal & Green', ['#0b3a4f', '#2fae66', '#f2f7f8', '#0f6a8b']],
    ];

    public static function current(): string
    {
        $t = (string) Settings::get('theme', self::DEFAULT);
        return isset(self::THEMES[$t]) ? $t : self::DEFAULT;
    }

    /** [brand, accent] of the current theme, for emails (which can't use the site's CSS). */
    public static function emailColors(): array
    {
        return array_slice(self::THEMES[self::current()][1], 0, 2);
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

/** Photos for the homepage slideshow. */
final class HomeSlides
{
    public const MAX = 8;

    /** Banner layouts the admin can choose: key => label. */
    public const LAYOUTS = [
        'fade'  => 'Photo across the full width, text on a soft dark fade on the left',
        'split' => 'Text on a colour block on the left, photo beside it',
    ];

    public static function layout(): string
    {
        $l = (string) Settings::get('home_layout', 'fade');
        return isset(self::LAYOUTS[$l]) ? $l : 'fade';
    }

    /** Built-in photos, used while no photos have been saved in the database. */
    public const DEFAULTS = ['main-gate', 'campus-road', 'campus-building', 'forest-walkway', 'campus-gate'];

    /** @return list<array{src:string,small:string,caption:?string,focus_x:float,focus_y:float}> */
    public static function forHome(): array
    {
        $rows = DB::all('SELECT * FROM home_slides ORDER BY sort_order, id');
        if ($rows) {
            return array_map(fn ($r) => [
                'src' => url('uploads/' . $r['path']), 'small' => url('uploads/' . $r['path']),
                'caption' => $r['caption'], 'focus_x' => (float) $r['focus_x'], 'focus_y' => (float) $r['focus_y'],
            ], $rows);
        }
        return array_map(fn ($n) => [
            'src' => asset('img/home/' . $n . '.jpg'), 'small' => asset('img/home/' . $n . '-1000.jpg'),
            'caption' => null, 'focus_x' => 50.0, 'focus_y' => 50.0,
        ], self::DEFAULTS);
    }

    /** First visit to the admin page: copy the built-in photos into uploads so they can be edited like any other. */
    public static function importDefaultsIfEmpty(): void
    {
        if ((int) DB::value('SELECT COUNT(*) FROM home_slides') > 0 || Settings::get('home_slides_imported') === '1') {
            return;
        }
        $dir = BASE_PATH . '/public/uploads/home';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return;
        }
        foreach (self::DEFAULTS as $i => $name) {
            $src = BASE_PATH . '/public/assets/img/home/' . $name . '.jpg';
            $rel = 'home/' . $name . '-' . bin2hex(random_bytes(4)) . '.jpg';
            if (is_file($src) && @copy($src, BASE_PATH . '/public/uploads/' . $rel)) {
                DB::insert('home_slides', ['path' => $rel, 'sort_order' => $i, 'created_at' => now()]);
            }
        }
        Settings::set('home_slides_imported', '1');
    }

    /** Replace every saved photo with the built-in set (used after the built-in photos are updated). */
    public static function restoreDefaults(): void
    {
        foreach (DB::all('SELECT path FROM home_slides') as $r) {
            Upload::delete($r['path']);
        }
        DB::query('DELETE FROM home_slides');
        Settings::set('home_slides_imported', '0');
        self::importDefaultsIfEmpty();
    }
}

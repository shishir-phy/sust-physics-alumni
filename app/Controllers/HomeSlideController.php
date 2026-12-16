<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\HomeSlides;
use App\Core\Upload;

/** Admin: photos in the homepage slideshow. */
final class HomeSlideController
{
    public function index(): void
    {
        HomeSlides::importDefaultsIfEmpty();
        $slides = DB::all('SELECT * FROM home_slides ORDER BY sort_order, id');
        view('admin/home-slides', ['title' => 'Homepage photos', 'slides' => $slides], 'layouts/admin');
    }

    public function save(): void
    {
        $layout = (string) input('layout', '');
        if (isset(HomeSlides::LAYOUTS[$layout])) {
            \App\Core\Settings::set('home_layout', $layout);
        }
        $slides = DB::all('SELECT * FROM home_slides');
        $delete = array_map('intval', (array) input('delete', []));
        $kept = 0;
        foreach ($slides as $s) {
            $id = (int) $s['id'];
            if (in_array($id, $delete, true)) {
                DB::query('DELETE FROM home_slides WHERE id = ?', [$id]);
                Upload::delete($s['path']);
                continue;
            }
            $kept++;
            DB::update('home_slides', [
                'caption'    => mb_substr(trim((string) ($_POST['caption'][$id] ?? '')), 0, 200) ?: null,
                'focus_x'    => max(0, min(100, (float) ($_POST['image_x'][$id] ?? 50))),
                'focus_y'    => max(0, min(100, (float) ($_POST['image_y'][$id] ?? 50))),
                'sort_order' => (int) ($_POST['sort'][$id] ?? 0),
            ], 'id = :id', ['id' => $id]);
        }
        $errors = [];
        $order = (int) DB::value('SELECT COALESCE(MAX(sort_order), 0) FROM home_slides');
        foreach (Upload::files('photos') as $file) {
            if ($kept >= HomeSlides::MAX) {
                $errors[] = 'The slideshow can have up to ' . HomeSlides::MAX . ' photos.';
                break;
            }
            try {
                $path = Upload::image($file, 'home', 2400);
                DB::insert('home_slides', ['path' => $path, 'sort_order' => ++$order, 'created_at' => now()]);
                $kept++;
            } catch (\RuntimeException $ex) {
                $errors[] = $file['name'] . ': ' . $ex->getMessage();
            }
        }
        if ($kept === 0) {
            flash('warning', 'No photos left, so the homepage shows the built-in photos again.');
            \App\Core\Settings::set('home_slides_imported', '0');
        } elseif ($errors) {
            flash('error', implode(' ', $errors));
        } else {
            flash('success', 'Homepage photos saved.');
        }
        redirect('/admin/homepage');
    }

    public function restore(): void
    {
        HomeSlides::restoreDefaults();
        flash('success', 'The built-in photos are back. You can adjust or replace them below.');
        redirect('/admin/homepage');
    }
}

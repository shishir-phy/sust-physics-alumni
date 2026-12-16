<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\Settings;
use App\Core\Theme;
use App\Core\Validator;

final class SettingsController
{
    /** Editable settings: key => [label, validation rules, help] */
    public const FIELDS = [
        'annual_fee'          => ['General membership fee per year (BDT)', 'required|between:0,1000000', ''],
        'life_membership_fee' => ['Life membership fee (BDT)', 'required|between:0,10000000', ''],
        'grace_until'         => ['Grace period ends (MM-DD of the next year)', 'required|max:5', 'General members keep access until this day after their paid year. 01-31 = 31 January.'],
        'next_year_from'      => ['Payments count for next year from (MM-DD)', 'required|max:5', '11-01 = payments from 1 November cover the following year.'],
        'home_intro'          => ['Home page introduction', 'required|max:500', ''],
        'contact_email'       => ['Contact email', 'email|max:190', ''],
        'contact_phone'       => ['Contact phone', 'max:40', ''],
        'contact_address'     => ['Address', 'max:300', ''],
        'facebook_url'        => ['Facebook page link', 'url|max:255', ''],
    ];

    public function edit(): void
    {
        $values = [];
        foreach (array_keys(self::FIELDS) as $k) {
            $values[$k] = Settings::get($k);
        }
        view('admin/settings', ['title' => 'Settings', 'values' => $values, 'fields' => self::FIELDS], 'layouts/admin');
    }

    public function update(): void
    {
        $rules = array_map(fn ($f) => $f[1], self::FIELDS);
        $labels = array_map(fn ($f) => $f[0], self::FIELDS);
        $v = Validator::make($_POST, $rules, $labels);
        foreach (['grace_until', 'next_year_from'] as $k) {
            $val = (string) ($_POST[$k] ?? '');
            if (!preg_match('/^(\d{2})-(\d{2})$/', $val, $m) || !checkdate((int) $m[1], (int) $m[2], 2025)) {
                $v->addError($k, 'Use the format MM-DD, for example 01-31.');
            }
        }
        if ($v->fails()) {
            Session::withInput($_POST, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect('/admin/settings');
        }
        foreach (array_keys(self::FIELDS) as $k) {
            Settings::set($k, trim((string) ($_POST[$k] ?? '')));
        }
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }

    public function updateTheme(): void
    {
        $theme = (string) input('theme');
        if (!isset(Theme::THEMES[$theme])) {
            flash('error', 'Please choose one of the themes.');
            redirect('/admin/settings');
        }
        Settings::set('theme', $theme);
        flash('success', 'Theme changed to ' . Theme::THEMES[$theme][0] . '.');
        redirect('/admin/settings');
    }
}

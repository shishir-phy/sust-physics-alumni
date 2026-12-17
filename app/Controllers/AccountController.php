<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Remember;
use App\Core\DB;
use App\Core\Session;
use App\Core\Upload;
use App\Core\Validator;

final class AccountController
{
    public function dashboard(): void
    {
        view('account/dashboard', ['title' => 'My account', 'user' => Auth::user()]);
    }

    public function editProfile(): void
    {
        view('account/profile', ['title' => 'Edit profile', 'user' => Auth::user()]);
    }

    public function updateProfile(): void
    {
        $u = Auth::user();
        $data = $_POST;
        $thisYear = (int) date('Y');

        $v = Validator::make($data, [
            'full_name'       => 'required|max:150',
            'phone'           => 'max:30',
            'session'         => 'required|max:20',
            'student_id'      => 'max:30',
            'degree'          => 'required|in:' . implode(',', AuthController::DEGREES),
            'graduation_year' => 'between:1995,' . $thisYear,
            'country'         => 'required|max:80',
            'city'            => 'max:80',
            'organization'    => 'max:150',
            'designation'     => 'max:150',
            'profession'      => 'in:' . implode(',', AuthController::PROFESSIONS),
            'linkedin_url'    => 'url|max:255',
            'bio'             => 'max:2000',
        ], ['full_name' => 'Full name', 'student_id' => 'Registration number', 'linkedin_url' => 'LinkedIn link']);
        if (!empty($data['session']) && !preg_match('/^(19|20)\d{2}-\d{2}$/', (string) $data['session'])) {
            $v->addError('session', 'Session should look like 2010-11.');
        }

        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            try {
                $photo = Upload::image($_FILES['photo'], 'photos', 600);
            } catch (\RuntimeException $ex) {
                $v->addError('photo', $ex->getMessage());
            }
        }

        if ($v->fails()) {
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect('/account/profile');
        }

        $nullable = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        $update = [
            'full_name'         => trim((string) $data['full_name']),
            'phone'             => $nullable('phone'),
            'session'           => trim((string) $data['session']),
            'student_id'        => $nullable('student_id'),
            'degree'            => $data['degree'],
            'graduation_year'   => $nullable('graduation_year'),
            'country'           => $nullable('country'),
            'city'              => $nullable('city'),
            'organization'      => $nullable('organization'),
            'designation'       => $nullable('designation'),
            'profession'        => $nullable('profession'),
            'linkedin_url'      => $nullable('linkedin_url'),
            'bio'               => $nullable('bio'),
            'show_in_directory' => empty($data['show_in_directory']) ? 0 : 1,
            'show_email'        => empty($data['show_email']) ? 0 : 1,
            'show_phone'        => empty($data['show_phone']) ? 0 : 1,
            'show_on_map'       => empty($data['show_on_map']) ? 0 : 1,
            'updated_at'        => now(),
        ];
        if ($photo !== null) {
            Upload::delete($u['photo']);
            $update['photo'] = $photo;
        }
        DB::update('users', $update, 'id = :id', ['id' => $u['id']]);
        flash('success', 'Your profile has been saved.');
        redirect('/account');
    }

    public function showPassword(): void
    {
        view('account/password', ['title' => 'Change password']);
    }

    public function updatePassword(): void
    {
        $u = Auth::user();
        $v = Validator::make($_POST, [
            'current_password' => 'required',
            'password'         => 'required|min:8|max:200|confirmed',
        ], ['current_password' => 'Current password', 'password' => 'New password']);
        if (!$v->fails() && !password_verify((string) $_POST['current_password'], $u['password_hash'])) {
            $v->addError('current_password', 'Current password is incorrect.');
        }
        if ($v->fails()) {
            Session::withInput([], $v->errors());
            redirect('/account/password');
        }
        $hash = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        DB::update('users', ['password_hash' => $hash, 'updated_at' => now()], 'id = :id', ['id' => $u['id']]);
        Auth::refreshFingerprint($hash);
        Remember::forgetAll((int) $u['id'], true); // keep this browser, end the others
        flash('success', 'Your password has been changed. Any other devices were logged out.');
        redirect('/account');
    }
}

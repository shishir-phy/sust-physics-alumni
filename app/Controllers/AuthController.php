<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Remember;
use App\Core\Session;
use App\Core\Token;
use App\Core\Validator;

final class AuthController
{
    public const DEGREES = ['BSc', 'MSc', 'MS', 'PhD'];
    public const PROFESSIONS = ['Academia / Research', 'Industry / Corporate', 'Government', 'NGO / Development', 'Entrepreneur', 'Higher Studies', 'Other'];

    // ------------------------------------------------------------------ register

    public function showRegister(): void
    {
        view('auth/register', ['title' => 'Join the alumni network']);
    }

    public const REGISTRATIONS_PER_IP_PER_HOUR = 5;

    public function register(): void
    {
        // Honeypot: a hidden field only bots fill in.
        if (!empty($_POST['website'])) {
            redirect('/register');
        }
        if ((int) DB::value('SELECT COUNT(*) FROM users WHERE registered_ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [client_ip()]) >= self::REGISTRATIONS_PER_IP_PER_HOUR) {
            flash('error', 'Too many new accounts from your network in the last hour. Please try again later.');
            redirect('/register');
        }
        $data = $_POST;
        $data['email'] = strtolower(trim((string) ($data['email'] ?? '')));
        $thisYear = (int) date('Y');

        $v = Validator::make($data, [
            'full_name'       => 'required|max:150',
            'email'           => 'required|email|max:190|unique:users,email',
            'phone'           => 'max:30',
            'password'        => 'required|min:8|max:200|confirmed',
            'session'         => 'required|max:20',
            'student_id'      => 'max:30',
            'degree'          => 'required|in:' . implode(',', self::DEGREES),
            'graduation_year' => 'between:1995,' . $thisYear,
            'country'         => 'required|max:80',
            'city'            => 'max:80',
            'organization'    => 'max:150',
            'designation'     => 'max:150',
            'profession'      => 'in:' . implode(',', self::PROFESSIONS),
        ], [
            'full_name' => 'Full name', 'session' => 'Session', 'student_id' => 'Registration number',
            'graduation_year' => 'Graduation year',
        ]);
        if (!empty($data['session']) && !preg_match('/^(19|20)\d{2}-\d{2}$/', (string) $data['session'])) {
            $v->addError('session', 'Session should look like 2010-11.');
        }
        if (empty($data['agree'])) {
            $v->addError('agree', 'Please confirm that you are a graduate of the SUST Physics department.');
        }

        if ($v->fails()) {
            Session::withInput($data, $v->errors());
            flash('error', 'Please fix the highlighted fields.');
            redirect('/register');
        }

        $nullable = fn (string $k) => ($x = trim((string) ($data[$k] ?? ''))) === '' ? null : $x;
        $userId = DB::insert('users', [
            'email'           => $data['email'],
            'password_hash'   => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'full_name'       => trim((string) $data['full_name']),
            'phone'           => $nullable('phone'),
            'session'         => trim((string) $data['session']),
            'student_id'      => $nullable('student_id'),
            'degree'          => $data['degree'],
            'graduation_year' => $nullable('graduation_year'),
            'country'         => $nullable('country'),
            'city'            => $nullable('city'),
            'organization'    => $nullable('organization'),
            'designation'     => $nullable('designation'),
            'profession'      => $nullable('profession'),
            'registered_ip'   => client_ip(),
            'created_at'      => now(),
        ]);

        $this->sendVerification($userId, $data['email'], trim((string) $data['full_name']));
        Auth::login(['id' => $userId]);
        flash('success', 'Welcome! We sent a verification link to ' . $data['email'] . '. Please confirm your email to continue.');
        redirect('/account');
    }

    // ------------------------------------------------------------------ email verification

    public function verify(string $token): void
    {
        $userId = Token::consume($token, 'verify');
        if ($userId === null) {
            flash('error', 'That verification link is invalid or has expired. Log in to request a new one.');
            redirect(Auth::check() ? '/account' : '/login');
        }
        DB::update('users', ['email_verified_at' => now()], 'id = :id AND email_verified_at IS NULL', ['id' => $userId]);
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$userId]);

        if ($user && $user['status'] === 'pending') {
            Mailer::toAdmins('New member waiting for approval: ' . $user['full_name'], 'admin_new_member', ['user' => $user]);
        }
        flash('success', 'Thank you, your email is confirmed. An admin will review your membership shortly.');
        redirect(Auth::check() ? '/account' : '/login');
    }

    public function resendVerification(): void
    {
        $u = Auth::user();
        if ($u['email_verified_at'] !== null) {
            redirect('/account');
        }
        $recent = DB::value(
            'SELECT COUNT(*) FROM user_tokens WHERE user_id = ? AND type = ? AND created_at > (NOW() - INTERVAL 2 MINUTE)',
            [$u['id'], 'verify']
        );
        if ($recent > 0) {
            flash('warning', 'We just sent a link. Please wait a couple of minutes before asking again.');
        } else {
            $this->sendVerification((int) $u['id'], $u['email'], $u['full_name']);
            flash('success', 'A new verification link is on its way to ' . $u['email'] . '.');
        }
        redirect('/account');
    }

    private function sendVerification(int $userId, string $email, string $name): void
    {
        $token = Token::create($userId, 'verify', 60 * 48);
        Mailer::send($email, 'Confirm your email: SUST Physics Alumni', 'verify', [
            'name' => $name,
            'link' => url('/verify/' . $token),
        ]);
    }

    // ------------------------------------------------------------------ login / logout

    public function showLogin(): void
    {
        view('auth/login', ['title' => 'Member login']);
    }

    public function login(): void
    {
        $email = strtolower(trim((string) input('email', '')));
        $password = (string) ($_POST['password'] ?? '');

        if (Auth::isThrottled($email)) {
            Session::withInput(['email' => $email]);
            flash('error', 'Too many failed attempts. Please wait 15 minutes, or reset your password.');
            redirect('/login');
        }

        $user = $email !== '' ? DB::one('SELECT * FROM users WHERE email = ?', [$email]) : null;
        // Check a dummy hash for unknown emails so response time doesn't reveal who is registered.
        $valid = password_verify($password, $user['password_hash'] ?? '$2y$10$3RFR2YimONLv9368Mad2DuIwHZyXsGBXlVhWuBIHke9WLZw340iHy');
        if (!$user || !$valid) {
            Auth::recordFailure($email);
            Session::withInput(['email' => $email]);
            flash('error', 'Incorrect email or password.');
            redirect('/login');
        }
        if ($user['status'] === 'suspended') {
            flash('error', 'This account has been suspended. Please contact the association.');
            redirect('/login');
        }
        if ($user['status'] === 'rejected') {
            flash('error', 'This membership application was not approved. Please contact the association if you think this is a mistake.');
            redirect('/login');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            DB::update('users', ['password_hash' => $user['password_hash']], 'id = :id', ['id' => $user['id']]);
        }
        Auth::clearFailures($email);
        Auth::login($user, !empty($_POST['remember']));

        $intended = Session::get('_intended');
        Session::forget('_intended');
        redirect(is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//') ? $intended : '/account');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been logged out.');
        redirect('/');
    }

    // ------------------------------------------------------------------ password reset

    public function showForgot(): void
    {
        view('auth/forgot', ['title' => 'Reset your password']);
    }

    public function forgot(): void
    {
        $email = strtolower(trim((string) input('email', '')));
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? DB::one('SELECT * FROM users WHERE email = ?', [$email]) : null;

        if ($user && !Auth::isThrottled($email)) {
            Auth::recordFailure($email); // counts toward the throttle so this can't be used to spam inboxes
            $token = Token::create((int) $user['id'], 'reset', 60);
            Mailer::send($email, 'Reset your password: SUST Physics Alumni', 'reset', [
                'name' => $user['full_name'],
                'link' => url('/reset-password/' . $token),
            ]);
        }
        // Same answer whether or not the email exists, so the form can't be used to discover members.
        flash('success', 'If that email belongs to a member, a reset link is on its way. It works for 1 hour.');
        redirect('/login');
    }

    public function showReset(string $token): void
    {
        if (Token::find($token, 'reset') === null) {
            flash('error', 'That reset link is invalid or has expired. Please request a new one.');
            redirect('/forgot-password');
        }
        view('auth/reset', ['title' => 'Choose a new password', 'token' => $token]);
    }

    public function reset(string $token): void
    {
        $v = Validator::make($_POST, ['password' => 'required|min:8|max:200|confirmed']);
        if ($v->fails()) {
            Session::withInput([], $v->errors());
            redirect('/reset-password/' . $token);
        }
        $userId = Token::consume($token, 'reset');
        if ($userId === null) {
            flash('error', 'That reset link is invalid or has expired. Please request a new one.');
            redirect('/forgot-password');
        }
        $user = DB::one('SELECT email FROM users WHERE id = ?', [$userId]);
        // The link arrived by email, so it also proves the address.
        DB::query(
            'UPDATE users SET password_hash = ?, email_verified_at = COALESCE(email_verified_at, NOW()), updated_at = NOW() WHERE id = ?',
            [password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $userId]
        );
        Auth::clearFailures((string) $user['email']);
        Remember::forgetAll($userId); // a reset ends every "Keep me logged in" device
        flash('success', 'Your password has been changed. You can log in now.');
        redirect('/login');
    }
}

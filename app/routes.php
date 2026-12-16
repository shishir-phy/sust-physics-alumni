<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CommitteeController;
use App\Controllers\DirectoryController;
use App\Controllers\EventController;
use App\Controllers\JobController;
use App\Controllers\NewsController;
use App\Controllers\PageController;
use App\Controllers\SettingsController;

/** @var App\Core\Router $router */
// Guards: guest | auth | approved | member (subscribed) | ec (EC or admin) | admin. See Core/Middleware.php.
// Routes are matched in order, so fixed paths (/jobs/new) come before patterns (/jobs/{id}).

// ---------------------------------------------------------------- public
$router->get('/', [PageController::class, 'home']);
$router->get('/about', [PageController::class, 'about']);
$router->get('/contact', [PageController::class, 'contact']);
$router->get('/membership', [PageController::class, 'membership']);
$router->get('/committee', [CommitteeController::class, 'index']);
$router->get('/news', [NewsController::class, 'index']);
$router->get('/news/{slug}', [NewsController::class, 'show']);
$router->get('/events', [EventController::class, 'index']);
$router->get('/events/{slug}', [EventController::class, 'show']);

// Built in step 3 (payments)
$router->get('/donate', [PageController::class, 'comingSoon']);

// ---------------------------------------------------------------- authentication
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/verify/{token}', [AuthController::class, 'verify']);
$router->post('/verify/resend', [AuthController::class, 'resendVerification'], ['auth']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgot'], ['guest']);
$router->get('/reset-password/{token}', [AuthController::class, 'showReset'], ['guest']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset'], ['guest']);

// ---------------------------------------------------------------- own account
$router->get('/account', [AccountController::class, 'dashboard'], ['auth']);
$router->get('/account/profile', [AccountController::class, 'editProfile'], ['auth']);
$router->post('/account/profile', [AccountController::class, 'updateProfile'], ['auth']);
$router->get('/account/password', [AccountController::class, 'showPassword'], ['auth']);
$router->post('/account/password', [AccountController::class, 'updatePassword'], ['auth']);

// ---------------------------------------------------------------- subscribed members
$router->get('/directory', [DirectoryController::class, 'index'], ['member']);
$router->get('/directory/{id}', [DirectoryController::class, 'show'], ['member']);
$router->post('/events/{slug}/rsvp', [EventController::class, 'rsvp'], ['approved']); // members, or non-members when the event allows
$router->post('/events/{slug}/cancel', [EventController::class, 'cancelRsvp'], ['approved']);
$router->get('/jobs', [JobController::class, 'index'], ['member']);
$router->get('/jobs/mine', [JobController::class, 'mine'], ['member']);
$router->get('/jobs/new', [JobController::class, 'create'], ['member']);
$router->post('/jobs', [JobController::class, 'store'], ['member']);
$router->get('/jobs/{id}', [JobController::class, 'show'], ['member']);
$router->get('/jobs/{id}/edit', [JobController::class, 'edit'], ['member']);
$router->post('/jobs/{id}', [JobController::class, 'update'], ['member']);
$router->post('/jobs/{id}/close', [JobController::class, 'close'], ['member']);

// ---------------------------------------------------------------- EC + admin
$router->get('/admin', [AdminController::class, 'dashboard'], ['ec']);
$router->post('/admin/markdown-preview', [PageController::class, 'markdownPreview'], ['ec']);
$router->get('/admin/news', [NewsController::class, 'adminIndex'], ['ec']);
$router->get('/admin/news/new', [NewsController::class, 'create'], ['ec']);
$router->post('/admin/news', [NewsController::class, 'store'], ['ec']);
$router->get('/admin/news/{id}/edit', [NewsController::class, 'edit'], ['ec']);
$router->post('/admin/news/{id}', [NewsController::class, 'update'], ['ec']);
$router->post('/admin/news/{id}/delete', [NewsController::class, 'delete'], ['ec']);

$router->get('/admin/events', [EventController::class, 'adminIndex'], ['ec']);
$router->get('/admin/events/new', [EventController::class, 'create'], ['ec']);
$router->post('/admin/events', [EventController::class, 'store'], ['ec']);
$router->get('/admin/events/{id}/edit', [EventController::class, 'edit'], ['ec']);
$router->post('/admin/events/{id}', [EventController::class, 'update'], ['ec']);
$router->post('/admin/events/{id}/delete', [EventController::class, 'delete'], ['ec']);
$router->get('/admin/events/{id}/attendees', [EventController::class, 'attendees'], ['ec']);
$router->post('/admin/events/{id}/registrations/{reg}', [EventController::class, 'setRegistrationStatus'], ['ec']);

$router->get('/admin/jobs', [JobController::class, 'adminIndex'], ['ec']);
$router->post('/admin/jobs/{id}/review', [JobController::class, 'review'], ['ec']);

// ---------------------------------------------------------------- admin only
$router->get('/admin/members', [AdminController::class, 'members'], ['admin']);
$router->get('/admin/members/{id}', [AdminController::class, 'showMember'], ['admin']);
$router->post('/admin/members/{id}/action', [AdminController::class, 'memberAction'], ['admin']);
$router->post('/admin/members/{id}/role', [AdminController::class, 'memberRole'], ['admin']);
$router->post('/admin/members/{id}/subscription', [AdminController::class, 'memberSubscription'], ['admin']);

$router->get('/admin/committee', [CommitteeController::class, 'adminIndex'], ['admin']);
$router->get('/admin/committee/new', [CommitteeController::class, 'create'], ['admin']);
$router->post('/admin/committee', [CommitteeController::class, 'store'], ['admin']);
$router->post('/admin/committee/current', [CommitteeController::class, 'setCurrentTerm'], ['admin']);
$router->get('/admin/committee/{id}/edit', [CommitteeController::class, 'edit'], ['admin']);
$router->post('/admin/committee/{id}', [CommitteeController::class, 'update'], ['admin']);
$router->post('/admin/committee/{id}/delete', [CommitteeController::class, 'delete'], ['admin']);

$router->get('/admin/settings', [SettingsController::class, 'edit'], ['admin']);
$router->post('/admin/settings', [SettingsController::class, 'update'], ['admin']);

// Built in step 3 (payments)
$router->get('/admin/payments', [AdminController::class, 'comingSoon'], ['admin']);

<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\PageController;

/** @var App\Core\Router $router */

// Public pages
$router->get('/', [PageController::class, 'home']);
$router->get('/about', [PageController::class, 'about']);
$router->get('/contact', [PageController::class, 'contact']);

// Sections built in the next steps (placeholders until then)
foreach (['/committee', '/events', '/news', '/jobs', '/directory', '/donate'] as $soon) {
    $router->get($soon, [PageController::class, 'comingSoon']);
}

// Authentication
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

// Member account
$router->get('/account', [AccountController::class, 'dashboard'], ['auth']);
$router->get('/account/profile', [AccountController::class, 'editProfile'], ['auth']);
$router->post('/account/profile', [AccountController::class, 'updateProfile'], ['auth']);
$router->get('/account/password', [AccountController::class, 'showPassword'], ['auth']);
$router->post('/account/password', [AccountController::class, 'updatePassword'], ['auth']);

// Admin
$router->get('/admin', [AdminController::class, 'dashboard'], ['admin']);
$router->get('/admin/members', [AdminController::class, 'members'], ['admin']);
$router->get('/admin/members/{id}', [AdminController::class, 'showMember'], ['admin']);
$router->post('/admin/members/{id}/action', [AdminController::class, 'memberAction'], ['admin']);
$router->post('/admin/members/{id}/role', [AdminController::class, 'memberRole'], ['admin']);

// Admin sections built in the next steps (placeholders until then)
foreach (['payments', 'events', 'news', 'jobs', 'committee', 'settings'] as $soon) {
    $router->get('/admin/' . $soon, [AdminController::class, 'comingSoon'], ['admin']);
}

<?php
// Session and authentication helper functions

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/flash_messages.php';
require_once __DIR__ . '/functions.php';

// Start session if not started yet
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

// Check if user is logged in
function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id']);
}

// Get logged-in user role
function userRole(): ?string
{
    return $_SESSION['role'] ?? null;
}

// Get logged-in user id
function userId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

// Get logged-in user name
function userName(): string
{
    return $_SESSION['full_name'] ?? 'User';
}

// Get logged-in user email
function userEmail(): string
{
    return $_SESSION['email'] ?? '';
}

// Protect pages that require any logged-in user
function requireLogin(): void
{
    startSession();
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to access this page.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

// Protect admin pages
function requireAdmin(): void
{
    requireLogin();
    if (userRole() !== 'admin') {
        http_response_code(403);
        setFlash('error', 'Access denied. Administrator privileges required.');
        redirect(BASE_URL . '/student/dashboard.php');
    }
}

// Protect student pages
function requireStudent(): void
{
    requireLogin();
    if (userRole() !== 'student') {
        redirect(BASE_URL . '/admin/dashboard.php');
    }
}

// Redirect already logged-in users away from login/register
function redirectIfLoggedIn(): void
{
    startSession();
    if (isLoggedIn()) {
        if (userRole() === 'admin') {
            redirect(BASE_URL . '/admin/dashboard.php');
        } else {
            redirect(BASE_URL . '/student/dashboard.php');
        }
    }
}

// Save user info in session upon successful login
function loginUser(array $user): void
{
    startSession();
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];
}

// Clear session data and cookies on logout
function logoutUser(): void
{
    startSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

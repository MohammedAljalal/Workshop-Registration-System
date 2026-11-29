<?php
// CSRF protection helpers

require_once __DIR__ . '/auth.php';

// Generate or get existing CSRF token
function csrfToken(): string
{
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Generate hidden input for forms
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Validate submitted token against session
function verifyCsrf(): void
{
    startSession();
    $submitted = $_POST['csrf_token'] ?? '';
    $stored    = $_SESSION['csrf_token'] ?? '';

    if (!$submitted || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        die('Invalid or missing CSRF token. Please go back and try again.');
    }

    // Refresh token after use
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

<?php
// index.php – Entry point
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

startSession();

if (isLoggedIn()) {
    if (userRole() === 'admin') {
        redirect(BASE_URL . '/admin/dashboard.php');
    } else {
        redirect(BASE_URL . '/student/dashboard.php');
    }
}

redirect(BASE_URL . '/auth/login.php');

<?php
// auth/logout.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash_messages.php';

startSession();
logoutUser();
startSession(); // restart session for flash
setFlash('success', 'You have been successfully logged out.');
redirect(BASE_URL . '/auth/login.php');

<?php
// Workshop registration handler
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireStudent();

$db  = getDB();
$uid = userId();

// Handle POST registration submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $workshopId = (int)($_POST['workshop_id'] ?? 0);

    if ($workshopId < 1) {
        setFlash('error', 'Invalid workshop selection.');
        redirect(BASE_URL . '/student/workshops.php');
    }

    // Fetch workshop details
    $stmt = $db->prepare('SELECT id, title, capacity, workshop_date, start_time FROM workshops WHERE id = ? LIMIT 1');
    $stmt->execute([$workshopId]);
    $workshop = $stmt->fetch();

    if (!$workshop) {
        setFlash('error', 'The requested workshop was not found.');
        redirect(BASE_URL . '/student/workshops.php');
    }

    // Business Rule: Cannot register for workshops that have already started
    if (workshopHasStarted($workshop['workshop_date'], $workshop['start_time'])) {
        setFlash('error', 'Registration closed: This workshop has already started or concluded.');
        redirect(BASE_URL . '/student/workshop_details.php?id=' . $workshopId);
    }

    // Check existing registration status
    $regCheck = $db->prepare(
        'SELECT id, status FROM registrations WHERE user_id = ? AND workshop_id = ? ORDER BY id DESC LIMIT 1'
    );
    $regCheck->execute([$uid, $workshopId]);
    $existing = $regCheck->fetch();

    if ($existing && $existing['status'] === 'registered') {
        setFlash('warning', 'You are already registered for "' . $workshop['title'] . '".');
        redirect(BASE_URL . '/student/workshop_details.php?id=' . $workshopId);
    }

    // Concurrency-safe registration via database transaction
    $db->beginTransaction();
    try {
        // Lock and count current active registrations
        $countStmt = $db->prepare(
            "SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'registered' FOR UPDATE"
        );
        $countStmt->execute([$workshopId]);
        $currentCount = (int)$countStmt->fetchColumn();

        if ($currentCount >= (int)$workshop['capacity']) {
            $db->rollBack();
            setFlash('error', 'Registration failed: This workshop has reached its maximum capacity.');
            redirect(BASE_URL . '/student/workshop_details.php?id=' . $workshopId);
        }

        if ($existing && $existing['status'] === 'cancelled') {
            // Reactivate previous registration record
            $updateStmt = $db->prepare(
                "UPDATE registrations SET status = 'registered', updated_at = NOW() WHERE id = ?"
            );
            $updateStmt->execute([$existing['id']]);
        } else {
            // Insert new registration
            $insertStmt = $db->prepare(
                "INSERT INTO registrations (user_id, workshop_id, status, registered_at) VALUES (?, ?, 'registered', NOW())"
            );
            $insertStmt->execute([$uid, $workshopId]);
        }

        $db->commit();
        require_once __DIR__ . '/../includes/mailer.php';
        logActivity('REGISTER_WORKSHOP', "Student #$uid registered for workshop #$workshopId ({$workshop['title']})");
        notifyRegistrationConfirmed($uid, userEmail(), userName(), $workshop);
        setFlash('success', 'Congratulations! You have successfully registered for "' . $workshop['title'] . '".');
        redirect(BASE_URL . '/student/workshop_details.php?id=' . $workshopId);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Registration transaction error: ' . $e->getMessage());
        setFlash('error', 'An error occurred during registration. Please try again.');
        redirect(BASE_URL . '/student/workshop_details.php?id=' . $workshopId);
    }
}

// If accessed via GET, redirect to workshop details or browser
$workshopId = (int)($_GET['workshop_id'] ?? $_GET['id'] ?? 0);
if ($workshopId > 0) {
    redirect(BASE_URL . '/student/workshop_details.php?id=' . $workshopId);
}

redirect(BASE_URL . '/student/workshops.php');

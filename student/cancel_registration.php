<?php
// Cancel workshop registration
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireStudent();

$db  = getDB();
$uid = userId();

// Handle cancellation request via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $regId = (int)($_POST['reg_id'] ?? 0);

    if ($regId < 1) {
        setFlash('error', 'Invalid registration identifier.');
        redirect(BASE_URL . '/student/my_registrations.php');
    }

    // Verify ownership and check that workshop has not started
    $stmt = $db->prepare(
        "SELECT r.id, r.status, w.id AS workshop_id, w.title, w.workshop_date, w.start_time
         FROM registrations r
         JOIN workshops w ON w.id = r.workshop_id
         WHERE r.id = ? AND r.user_id = ?
         LIMIT 1"
    );
    $stmt->execute([$regId, $uid]);
    $reg = $stmt->fetch();

    if (!$reg) {
        // Security check: prevents cancelling another student's registration
        setFlash('error', 'Unauthorized: Registration record not found in your account.');
        redirect(BASE_URL . '/student/my_registrations.php');
    }

    if (!in_array($reg['status'], ['registered', 'waitlist'])) {
        setFlash('warning', 'This registration is already cancelled.');
        redirect(BASE_URL . '/student/my_registrations.php');
    }

    // Business rule: Cannot cancel after workshop has started
    if (workshopHasStarted($reg['workshop_date'], $reg['start_time'])) {
        setFlash('error', 'Cannot cancel registration: "' . $reg['title'] . '" has already started or ended.');
        redirect(BASE_URL . '/student/my_registrations.php');
    }

    $wasRegistered = ($reg['status'] === 'registered');

    // Process cancellation and release the seat
    $cancelStmt = $db->prepare(
        "UPDATE registrations SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND user_id = ?"
    );
    $cancelStmt->execute([$regId, $uid]);

    require_once __DIR__ . '/../includes/mailer.php';
    logActivity('CANCEL_REGISTRATION', "Student #$uid cancelled " . ($wasRegistered ? 'registration' : 'waitlist') . " for workshop #{$reg['workshop_id']}");
    notifyRegistrationCancelled($uid, userEmail(), userName(), $reg);

    if ($wasRegistered) {
        // Check and auto-promote earliest waitlisted student
        $promotedStudent = promoteWaitlistStudent((int)$reg['workshop_id']);
        $successMsg = 'Your registration for "' . $reg['title'] . '" has been cancelled. Your seat is now released.';
        if ($promotedStudent) {
            $successMsg .= ' Seat was automatically assigned to waitlisted student (' . $promotedStudent . ').';
        }
    } else {
        $successMsg = 'You have been removed from the waiting list for "' . $reg['title'] . '".';
    }

    setFlash('success', $successMsg);
    redirect(BASE_URL . '/student/my_registrations.php');
}

// If accessed via GET with an ID, render a clean confirmation screen
$regId = (int)($_GET['id'] ?? 0);
if ($regId > 0) {
    $stmt = $db->prepare(
        "SELECT r.id, r.status, w.id AS workshop_id, w.title, w.workshop_date, w.start_time, w.location
         FROM registrations r
         JOIN workshops w ON w.id = r.workshop_id
         WHERE r.id = ? AND r.user_id = ? AND r.status = 'registered'
         LIMIT 1"
    );
    $stmt->execute([$regId, $uid]);
    $reg = $stmt->fetch();

    if ($reg && !workshopHasStarted($reg['workshop_date'], $reg['start_time'])) {
        $pageTitle = 'Confirm Cancellation';
        include __DIR__ . '/../includes/header.php';
        ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">
        <div class="app-wrapper">
          <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
          <div class="sidebar-overlay"></div>
          <div class="app-content">
            <div class="topbar">
              <button class="topbar-toggle"><i class="bi bi-list"></i></button>
              <div class="topbar-title">Cancel Registration</div>
            </div>
            <div class="page-body">
              <div style="max-width:540px; margin: 2rem auto;">
                <div class="card">
                  <div class="card-header" style="border-left: 4px solid var(--color-danger);">
                    <h5 class="card-header-title text-danger">
                      <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Registration Cancellation
                    </h5>
                  </div>
                  <div class="card-body">
                    <p>Are you sure you want to cancel your registration for:</p>
                    <div class="p-3 bg-light rounded mb-3">
                      <div class="fw-bold fs-6"><?= e($reg['title']) ?></div>
                      <div class="text-muted-sm mt-1">
                        <i class="bi bi-calendar3 me-1"></i><?= formatDate($reg['workshop_date']) ?> ·
                        <i class="bi bi-clock me-1"></i><?= formatTime($reg['start_time']) ?>
                      </div>
                      <div class="text-muted-sm">
                        <i class="bi bi-geo-alt me-1"></i><?= e($reg['location']) ?>
                      </div>
                    </div>
                    <div class="alert alert-warning py-2 mb-3">
                      <i class="bi bi-info-circle me-1"></i>Your seat will be released and made available to other students.
                    </div>
                    <form method="POST" action="">
                      <?= csrfField() ?>
                      <input type="hidden" name="reg_id" value="<?= $reg['id'] ?>">
                      <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger">
                          <i class="bi bi-x-circle me-1"></i>Confirm Cancellation
                        </button>
                        <a href="<?= BASE_URL ?>/student/my_registrations.php" class="btn btn-outline-secondary">
                          Keep My Registration
                        </a>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php
        include __DIR__ . '/../includes/footer.php';
        exit;
    }
}

redirect(BASE_URL . '/student/my_registrations.php');

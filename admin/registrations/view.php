<?php
// admin/registrations/view.php – View individual registration details
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id < 1) {
    setFlash('error', 'Invalid registration ID.');
    redirect(BASE_URL . '/admin/registrations/index.php');
}

// Handle administrative cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verifyCsrf();
    $stmt = $db->prepare(
        "UPDATE registrations SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND status = 'registered'"
    );
    $stmt->execute([$id]);
    if ($stmt->rowCount() > 0) {
        setFlash('success', 'Registration has been cancelled and the seat has been released.');
    } else {
        setFlash('warning', 'Registration was not cancelled (it may already be cancelled).');
    }
    redirect(BASE_URL . '/admin/registrations/view.php?id=' . $id);
}

// Fetch registration details with student and workshop info
$stmt = $db->prepare(
    "SELECT r.id AS reg_id, r.status AS reg_status, r.registered_at, r.updated_at AS reg_updated_at,
            u.id AS student_id, u.full_name, u.email, u.created_at AS student_joined_at,
            w.id AS workshop_id, w.title AS workshop_title, w.description AS workshop_description,
            w.workshop_date, w.start_time, w.end_time, w.location, w.capacity,
            a.id AS attendance_id, a.attendance_status, a.attendance_date, a.updated_at AS att_updated_at,
            (SELECT COUNT(*) FROM registrations WHERE workshop_id = w.id AND status = 'registered') AS current_registered_count
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN workshops w ON w.id = r.workshop_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE r.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$reg = $stmt->fetch();

if (!$reg) {
    setFlash('error', 'Registration record not found.');
    redirect(BASE_URL . '/admin/registrations/index.php');
}

$pageTitle = 'Registration #' . $reg['reg_id'];
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Registration Details #<?= (int)$reg['reg_id'] ?></div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <a href="<?= BASE_URL ?>/admin/registrations/index.php">Registrations</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Registration #<?= (int)$reg['reg_id'] ?></span>
          </div>
          <h1>Registration Record #<?= (int)$reg['reg_id'] ?></h1>
          <p class="lead">Detailed view of participant registration and attendance status.</p>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= BASE_URL ?>/admin/registrations/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to List
          </a>
        </div>
      </div>

      <div class="row g-3">
        <!-- Main details -->
        <div class="col-lg-8">
          <!-- Workshop Details Card -->
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title">
                <i class="bi bi-calendar-event me-2"></i>Workshop Information
              </h5>
              <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $reg['workshop_id'] ?>" class="btn btn-sm btn-outline-primary">
                View Workshop
              </a>
            </div>
            <div class="card-body">
              <h5 class="fw-bold mb-2"><?= e($reg['workshop_title']) ?></h5>
              <p class="text-muted-sm mb-3"><?= nl2br(e($reg['workshop_description'])) ?></p>

              <div class="row g-3 pt-2 border-top">
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-calendar3 me-1"></i>Date</div>
                  <div class="fw-semibold"><?= formatDate($reg['workshop_date']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-clock me-1"></i>Time</div>
                  <div class="fw-semibold"><?= formatTime($reg['start_time']) ?> – <?= formatTime($reg['end_time']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-geo-alt me-1"></i>Location</div>
                  <div class="fw-semibold"><?= e($reg['location']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-people me-1"></i>Capacity / Enrollment</div>
                  <div class="fw-semibold"><?= $reg['current_registered_count'] ?> / <?= $reg['capacity'] ?> registered</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Attendance Status Card -->
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title">
                <i class="bi bi-clipboard-check me-2"></i>Attendance Status
              </h5>
              <?= attendanceStatusBadge($reg['attendance_status']) ?>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-sm-4">
                  <div class="text-muted-sm mb-1">Current Status</div>
                  <div class="fw-semibold"><?= ucfirst($reg['attendance_status'] ?? 'not_marked') ?></div>
                </div>
                <div class="col-sm-4">
                  <div class="text-muted-sm mb-1">Recorded Date</div>
                  <div class="fw-semibold"><?= $reg['attendance_date'] ? formatDate($reg['attendance_date']) : '—' ?></div>
                </div>
                <div class="col-sm-4">
                  <div class="text-muted-sm mb-1">Last Updated</div>
                  <div class="fw-semibold"><?= $reg['att_updated_at'] ? formatDateTime($reg['att_updated_at']) : '—' ?></div>
                </div>
              </div>

              <div class="mt-3 pt-3 border-top">
                <a href="<?= BASE_URL ?>/admin/attendance/manage.php?workshop_id=<?= $reg['workshop_id'] ?>" class="btn btn-sm btn-outline-secondary">
                  <i class="bi bi-pencil-square me-1"></i>Manage Attendance for this Workshop
                </a>
              </div>
            </div>
          </div>
        </div>

        <!-- Sidebar cards: Student & Actions -->
        <div class="col-lg-4">
          <!-- Student Card -->
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-person me-2"></i>Participant Profile</h5>
            </div>
            <div class="card-body">
              <div class="d-flex align-items-center gap-3 mb-3">
                <div class="topbar-avatar" style="width:48px;height:48px;font-size:1.1rem;background:var(--color-primary);">
                  <?= strtoupper(substr($reg['full_name'], 0, 1)) ?>
                </div>
                <div>
                  <h6 class="fw-bold mb-0"><?= e($reg['full_name']) ?></h6>
                  <span class="text-muted-sm"><?= e($reg['email']) ?></span>
                </div>
              </div>

              <div class="border-top pt-2">
                <div class="d-flex justify-content-between text-muted-sm py-1">
                  <span>Student ID:</span>
                  <span class="fw-semibold text-dark">#<?= (int)$reg['student_id'] ?></span>
                </div>
                <div class="d-flex justify-content-between text-muted-sm py-1">
                  <span>Joined Date:</span>
                  <span class="fw-semibold text-dark"><?= formatDate($reg['student_joined_at']) ?></span>
                </div>
              </div>
            </div>
          </div>

          <!-- Registration Status & Actions -->
          <div class="card">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-ticket-perforated me-2"></i>Status & Actions</h5>
              <?= registrationStatusBadge($reg['reg_status']) ?>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <div class="text-muted-sm mb-1">Registration Date:</div>
                <div class="fw-semibold"><?= formatDateTime($reg['registered_at']) ?></div>
              </div>

              <?php if (!empty($reg['reg_updated_at'])): ?>
              <div class="mb-3">
                <div class="text-muted-sm mb-1">Last Status Change:</div>
                <div class="fw-semibold"><?= formatDateTime($reg['reg_updated_at']) ?></div>
              </div>
              <?php endif; ?>

              <hr>

              <?php if ($reg['reg_status'] === 'registered'): ?>
                <form method="POST" action="">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="cancel">
                  <button type="submit" class="btn btn-outline-danger w-100"
                          data-confirm="Cancel this registration? This will release the reserved seat.">
                    <i class="bi bi-x-circle me-1"></i>Cancel Registration
                  </button>
                </form>
              <?php else: ?>
                <div class="alert alert-secondary mb-0 py-2 text-center text-muted-sm">
                  <i class="bi bi-slash-circle me-1"></i>This registration has been cancelled.
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

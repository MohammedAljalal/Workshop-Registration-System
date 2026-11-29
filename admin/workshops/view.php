<?php
// admin/workshops/view.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id < 1) { redirect(BASE_URL . '/admin/workshops/index.php'); }

$stmt = $db->prepare(
    'SELECT w.*, u.full_name AS created_by_name FROM workshops w
     LEFT JOIN users u ON u.id = w.created_by WHERE w.id = ?'
);
$stmt->execute([$id]);
$workshop = $stmt->fetch();

if (!$workshop) {
    setFlash('error', 'Workshop not found.');
    redirect(BASE_URL . '/admin/workshops/index.php');
}

// Registered participants
$participants = $db->prepare(
    "SELECT r.id AS reg_id, r.status, r.registered_at,
            u.full_name, u.email,
            a.attendance_status
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE r.workshop_id = ?
     ORDER BY r.registered_at ASC"
);
$participants->execute([$id]);
$participants = $participants->fetchAll();

$registeredCount = count(array_filter($participants, fn($p) => $p['status'] === 'registered'));
$availSeats      = availableSeats($workshop['capacity'], $registeredCount);

// Workshop reviews
$revStmt = $db->prepare(
    "SELECT r.*, u.full_name, u.email
     FROM workshop_reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.workshop_id = ?
     ORDER BY r.created_at DESC"
);
$revStmt->execute([$id]);
$workshopReviews = $revStmt->fetchAll();
$avgRating = !empty($workshopReviews)
    ? round(array_sum(array_column($workshopReviews, 'rating')) / count($workshopReviews), 1)
    : 0;

$pageTitle = e($workshop['title']);
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title"><?= e($workshop['title']) ?></div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/workshops/index.php">Workshops</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>View</span>
          </div>
          <h1><?= e($workshop['title']) ?></h1>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= BASE_URL ?>/admin/workshops/edit.php?id=<?= $id ?>" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Edit
          </a>
          <a href="<?= BASE_URL ?>/admin/workshops/delete.php?id=<?= $id ?>"
             class="btn btn-outline-danger"
             data-confirm="Delete this workshop? All related registrations and attendance records will also be removed.">
            <i class="bi bi-trash me-1"></i>Delete
          </a>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <!-- Workshop Info -->
        <div class="col-lg-8">
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-info-circle me-2"></i>Workshop Information</h5>
              <?= workshopStatusBadge($workshop['workshop_date'], $workshop['start_time'], $workshop['capacity'], $registeredCount) ?>
            </div>
            <div class="card-body">
              <p class="mb-3" style="color:var(--color-text);"><?= nl2br(e($workshop['description'])) ?></p>
              <div class="row g-3">
                <div class="col-sm-6">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-calendar3 text-primary"></i>
                    <span class="text-muted-sm">Date</span>
                  </div>
                  <div class="fw-semibold"><?= formatDate($workshop['workshop_date']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-clock text-primary"></i>
                    <span class="text-muted-sm">Time</span>
                  </div>
                  <div class="fw-semibold"><?= formatTime($workshop['start_time']) ?> – <?= formatTime($workshop['end_time']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-geo-alt text-primary"></i>
                    <span class="text-muted-sm">Location</span>
                  </div>
                  <div class="fw-semibold"><?= e($workshop['location']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-people text-primary"></i>
                    <span class="text-muted-sm">Capacity</span>
                  </div>
                  <div class="fw-semibold"><?= $registeredCount ?> / <?= $workshop['capacity'] ?> <span class="text-muted-sm">(<?= $availSeats ?> available)</span></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Stats -->
        <div class="col-lg-4">
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-bar-chart me-2"></i>Participant Summary</h5>
            </div>
            <div class="card-body">
              <?php
              $totalReg   = count($participants);
              $activeReg  = $registeredCount;
              $cancelled  = count(array_filter($participants, fn($p) => $p['status'] === 'cancelled'));
              $present    = count(array_filter($participants, fn($p) => $p['attendance_status'] === 'present'));
              $absent     = count(array_filter($participants, fn($p) => $p['attendance_status'] === 'absent'));
              ?>
              <div class="d-flex flex-column gap-2">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                  <span class="text-muted-sm">Registered</span>
                  <span class="fw-semibold text-success"><?= $activeReg ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                  <span class="text-muted-sm">Cancelled</span>
                  <span class="fw-semibold text-danger"><?= $cancelled ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                  <span class="text-muted-sm">Attended (Present)</span>
                  <span class="fw-semibold"><?= $present ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2">
                  <span class="text-muted-sm">Absent</span>
                  <span class="fw-semibold"><?= $absent ?></span>
                </div>
              </div>
              <div class="mt-3">
                <a href="<?= BASE_URL ?>/admin/attendance/manage.php?workshop_id=<?= $id ?>"
                   class="btn btn-primary w-100">
                  <i class="bi bi-clipboard-check me-1"></i>Manage Attendance
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Participants Table -->
      <div class="table-card">
        <div class="card-header">
          <h5 class="card-header-title"><i class="bi bi-people me-2"></i>Registered Participants</h5>
          <span class="badge bg-secondary"><?= $totalReg ?> total</span>
        </div>
        <?php if (empty($participants)): ?>
          <div class="empty-state py-4">
            <i class="bi bi-person-x empty-state-icon"></i>
            <h5>No registrations yet</h5>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Student</th>
                <th>Email</th>
                <th>Registered At</th>
                <th>Status</th>
                <th>Attendance</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($participants as $i => $p): ?>
              <tr>
                <td class="text-muted-sm"><?= $i + 1 ?></td>
                <td class="fw-semibold"><?= e($p['full_name']) ?></td>
                <td class="text-muted-sm"><?= e($p['email']) ?></td>
                <td class="text-muted-sm"><?= formatDateTime($p['registered_at']) ?></td>
                <td><?= registrationStatusBadge($p['status']) ?></td>
                <td><?= attendanceStatusBadge($p['attendance_status']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Workshop Reviews & Ratings Card -->
      <div class="card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-header-title"><i class="bi bi-star-half me-2"></i>Participant Ratings &amp; Feedback</h5>
          <?php if ($avgRating > 0): ?>
            <span class="text-warning"><?= renderStarRating($avgRating) ?> <strong><?= $avgRating ?></strong>/5.0 (<?= count($workshopReviews) ?> reviews)</span>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <?php if (empty($workshopReviews)): ?>
            <div class="empty-state py-3 text-muted-sm">
              <i class="bi bi-chat-square-dots empty-state-icon" style="font-size:1.8rem;"></i>
              <h6>No student reviews recorded yet for this session</h6>
            </div>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($workshopReviews as $rev): ?>
                <div class="p-3 border rounded-3 bg-light">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold text-dark"><?= e($rev['full_name']) ?> <span class="text-muted-sm fw-normal">(<?= e($rev['email']) ?>)</span></span>
                    <span class="text-muted-sm"><?= formatDateTime($rev['created_at']) ?></span>
                  </div>
                  <div class="mb-1"><?= renderStarRating((float)$rev['rating']) ?></div>
                  <?php if (!empty($rev['comment'])): ?>
                    <p class="text-muted mb-0 small"><?= nl2br(e($rev['comment'])) ?></p>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

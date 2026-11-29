<?php
// student/my_registrations.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireStudent();

$db  = getDB();
$uid = userId();

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verifyCsrf();
    $regId = (int)($_POST['reg_id'] ?? 0);
    if ($regId > 0) {
        // Confirm ownership
        $check = $db->prepare(
            "SELECT r.id FROM registrations r
             JOIN workshops w ON w.id = r.workshop_id
             WHERE r.id = ? AND r.user_id = ? AND r.status = 'registered'
             AND CONCAT(w.workshop_date, ' ', w.start_time) > NOW()"
        );
        $check->execute([$regId, $uid]);
        if ($check->fetch()) {
            $db->prepare("UPDATE registrations SET status = 'cancelled' WHERE id = ?")->execute([$regId]);
            setFlash('success', 'Registration cancelled. Your seat has been released.');
        } else {
            setFlash('error', 'Unable to cancel this registration (may have already started or not found).');
        }
    }
    redirect(BASE_URL . '/student/my_registrations.php');
}

$statusFilter = $_GET['status'] ?? '';
$page         = max(1, (int)($_GET['page'] ?? 1));
$limit        = ITEMS_PER_PAGE;
$offset       = ($page - 1) * $limit;

$where  = 'r.user_id = ?';
$params = [$uid];

if (in_array($statusFilter, ['registered', 'waitlist', 'cancelled'])) {
    $where   .= ' AND r.status = ?';
    $params[] = $statusFilter;
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM registrations r WHERE $where");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    "SELECT r.id, r.status, r.registered_at,
            w.id AS ws_id, w.title, w.workshop_date, w.start_time, w.end_time, w.location,
            COALESCE(a.attendance_status, 'not_marked') AS attendance_status
     FROM registrations r
     JOIN workshops w ON w.id = r.workshop_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE $where
     ORDER BY r.registered_at DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$registrations = $stmt->fetchAll();

$baseUrl   = BASE_URL . '/student/my_registrations.php?' . http_build_query(array_filter(['status' => $statusFilter]));
$pageTitle = 'My Registrations';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">My Registrations</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <h1>My Registrations</h1>
          <p class="lead">View all your workshop registrations and attendance records.</p>
        </div>
        <a href="<?= BASE_URL ?>/student/workshops.php" class="btn btn-primary">
          <i class="bi bi-search me-1"></i>Browse More
        </a>
      </div>

      <!-- Status Filter -->
      <div class="filter-bar mb-3">
        <div class="d-flex gap-2 flex-wrap">
          <a href="<?= BASE_URL ?>/student/my_registrations.php"
             class="btn btn-sm <?= !$statusFilter ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
          <a href="<?= BASE_URL ?>/student/my_registrations.php?status=registered"
             class="btn btn-sm <?= $statusFilter === 'registered' ? 'btn-success' : 'btn-outline-secondary' ?>">Registered</a>
          <a href="<?= BASE_URL ?>/student/my_registrations.php?status=waitlist"
             class="btn btn-sm <?= $statusFilter === 'waitlist' ? 'btn-warning text-dark' : 'btn-outline-secondary' ?>">Waitlist</a>
          <a href="<?= BASE_URL ?>/student/my_registrations.php?status=cancelled"
             class="btn btn-sm <?= $statusFilter === 'cancelled' ? 'btn-danger' : 'btn-outline-secondary' ?>">Cancelled</a>
          <span class="ms-auto text-muted-sm align-self-center"><?= $total ?> record<?= $total !== 1 ? 's' : '' ?></span>
        </div>
      </div>

      <?php if (empty($registrations)): ?>
        <div class="empty-state py-5">
          <i class="bi bi-journal-x empty-state-icon"></i>
          <h5>No registrations found</h5>
          <p><a href="<?= BASE_URL ?>/student/workshops.php">Browse workshops</a> and register for one.</p>
        </div>
      <?php else: ?>
      <div class="table-card">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Workshop</th>
                <th>Date &amp; Time</th>
                <th>Location</th>
                <th>Registered</th>
                <th>Status</th>
                <th>Attendance</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registrations as $i => $reg): ?>
              <?php $canCancel = $reg['status'] === 'registered' && !workshopHasStarted($reg['workshop_date'], $reg['start_time']); ?>
              <tr>
                <td class="text-muted-sm"><?= $offset + $i + 1 ?></td>
                <td>
                  <a href="<?= BASE_URL ?>/student/workshop_details.php?id=<?= $reg['ws_id'] ?>" class="fw-semibold text-dark">
                    <?= e($reg['title']) ?>
                  </a>
                </td>
                <td>
                  <?= formatDate($reg['workshop_date']) ?>
                  <div class="text-muted-sm"><?= formatTime($reg['start_time']) ?> – <?= formatTime($reg['end_time']) ?></div>
                </td>
                <td class="text-muted-sm"><?= e($reg['location']) ?></td>
                <td class="text-muted-sm"><?= formatDate($reg['registered_at']) ?></td>
                <td><?= registrationStatusBadge($reg['status']) ?></td>
                <td>
                  <?= attendanceStatusBadge($reg['attendance_status']) ?>
                  <?php if ($reg['attendance_status'] === 'present'): ?>
                    <div class="mt-1">
                      <a href="<?= BASE_URL ?>/student/certificate.php?id=<?= $reg['id'] ?>" target="_blank" class="btn btn-sm btn-success py-0 px-2" style="font-size:.75rem;">
                        <i class="bi bi-award me-1"></i>Certificate
                      </a>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <div class="d-flex gap-1 justify-content-end align-items-center flex-wrap">
                    <?php if ($reg['status'] === 'registered'): ?>
                      <?php
                        $calTitle = urlencode($reg['title']);
                        $calStart = date('Ymd\THis', strtotime($reg['workshop_date'] . ' ' . $reg['start_time']));
                        $calEnd   = date('Ymd\THis', strtotime($reg['workshop_date'] . ' ' . $reg['end_time']));
                        $calLoc   = urlencode($reg['location']);
                        $gCalUrl  = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$calTitle}&dates={$calStart}/{$calEnd}&location={$calLoc}";
                      ?>
                      <a href="<?= BASE_URL ?>/student/ticket.php?id=<?= $reg['id'] ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Admission QR Pass">
                        <i class="bi bi-qr-code"></i> Ticket
                      </a>
                      <a href="<?= $gCalUrl ?>" target="_blank" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Add to Google Calendar">
                        <i class="bi bi-calendar-plus"></i>
                      </a>
                      <a href="<?= BASE_URL ?>/student/download_ics.php?id=<?= $reg['ws_id'] ?>" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Download .ICS for Outlook/Apple">
                        <i class="bi bi-calendar-event"></i>
                      </a>
                    <?php endif; ?>

                    <?php if ($canCancel): ?>
                    <form method="POST" action="<?= BASE_URL ?>/student/cancel_registration.php" class="d-inline mb-0">
                      <?= csrfField() ?>
                      <input type="hidden" name="reg_id" value="<?= $reg['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"
                              data-confirm="Cancel your registration for '<?= e(addslashes($reg['title'])) ?>'?">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                      </button>
                    </form>
                    <?php elseif ($reg['status'] === 'waitlist'): ?>
                    <form method="POST" action="<?= BASE_URL ?>/student/cancel_registration.php" class="d-inline mb-0">
                      <?= csrfField() ?>
                      <input type="hidden" name="reg_id" value="<?= $reg['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-warning text-dark"
                              data-confirm="Leave the waiting list for '<?= e(addslashes($reg['title'])) ?>'?">
                        <i class="bi bi-x me-1"></i>Leave Waitlist
                      </button>
                    </form>
                    <?php elseif ($reg['status'] === 'cancelled'): ?>
                      <span class="text-muted-sm">Cancelled</span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top"><?= renderPagination($page, $totalPages, $baseUrl) ?></div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

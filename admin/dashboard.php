<?php
// admin/dashboard.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireAdmin();

$db = getDB();

// Dashboard statistics
$stats = [];

$stats['total_workshops'] = (int)$db->query(
    'SELECT COUNT(*) FROM workshops'
)->fetchColumn();

$stats['total_students'] = (int)$db->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student'"
)->fetchColumn();

$stats['active_registrations'] = (int)$db->query(
    "SELECT COUNT(*) FROM registrations WHERE status = 'registered'"
)->fetchColumn();

$stats['upcoming_workshops'] = (int)$db->query(
    "SELECT COUNT(*) FROM workshops WHERE workshop_date >= CURDATE()"
)->fetchColumn();

$stats['waitlist_count'] = (int)$db->query(
    "SELECT COUNT(*) FROM registrations WHERE status = 'waitlist'"
)->fetchColumn();

$stats['certificates_issued'] = (int)$db->query(
    "SELECT COUNT(*) FROM certificates"
)->fetchColumn();

// Recent workshops
$recentWorkshops = $db->query(
    "SELECT w.id, w.title, w.workshop_date, w.start_time, w.location, w.capacity,
            COUNT(r.id) AS registered_count
     FROM workshops w
     LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
     GROUP BY w.id
     ORDER BY w.created_at DESC
     LIMIT 5"
)->fetchAll();

// Recent registrations
$recentRegistrations = $db->query(
    "SELECT r.id, r.status, r.registered_at,
            u.full_name, u.email,
            w.title AS workshop_title, w.workshop_date
     FROM registrations r
     JOIN users      u ON u.id = r.user_id
     JOIN workshops  w ON w.id = r.workshop_id
     ORDER BY r.registered_at DESC
     LIMIT 5"
)->fetchAll();

// Attendance summary breakdown
$attendanceSummary = $db->query(
    "SELECT
        SUM(a.attendance_status = 'present')    AS present_count,
        SUM(a.attendance_status = 'absent')     AS absent_count,
        SUM(a.attendance_status = 'not_marked') AS not_marked_count
     FROM attendance a"
)->fetch();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <!-- Topbar -->
    <div class="topbar">
      <button class="topbar-toggle" aria-label="Toggle menu">
        <i class="bi bi-list"></i>
      </button>
      <div class="topbar-title">Dashboard</div>
      <div class="topbar-actions">
        <div class="topbar-user">
          <div class="topbar-avatar"><?= strtoupper(substr(userName(), 0, 1)) ?></div>
          <span class="d-none d-md-inline"><?= e(userName()) ?></span>
        </div>
      </div>
    </div>

    <!-- Page Body -->
    <div class="page-body">
      <?= renderFlash() ?>

      <!-- Page Header -->
      <div class="page-header">
        <div class="page-header-left">
          <h1>Dashboard Overview</h1>
          <p class="lead">Welcome back, <?= e(userName()) ?>. Here's what's happening.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/workshops/create.php" class="btn btn-primary">
          <i class="bi bi-plus-lg me-1"></i>New Workshop
        </a>
      </div>

      <!-- Statistics Cards -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-primary">
              <i class="bi bi-calendar-event-fill"></i>
            </div>
            <div class="stat-info">
              <div class="stat-value"><?= $stats['total_workshops'] ?></div>
              <div class="stat-label">Total Workshops</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-blue">
              <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-info">
              <div class="stat-value"><?= $stats['total_students'] ?></div>
              <div class="stat-label">Registered Students</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-success">
              <i class="bi bi-person-check-fill"></i>
            </div>
            <div class="stat-info">
              <div class="stat-value"><?= $stats['active_registrations'] ?></div>
              <div class="stat-label">Active Registrations</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-warning">
              <i class="bi bi-calendar-check-fill"></i>
            </div>
            <div class="stat-info">
              <div class="stat-value"><?= $stats['upcoming_workshops'] ?></div>
              <div class="stat-label">Upcoming Workshops</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Metric Pills -->
      <div class="d-flex gap-2 mb-4 flex-wrap">
        <div class="badge bg-white text-dark border p-2 d-flex align-items-center gap-2 shadow-sm">
          <i class="bi bi-hourglass-split text-warning fs-6"></i>
          <span>Waitlisted Students: <strong><?= $stats['waitlist_count'] ?></strong></span>
        </div>
        <div class="badge bg-white text-dark border p-2 d-flex align-items-center gap-2 shadow-sm">
          <i class="bi bi-award text-success fs-6"></i>
          <span>Official Certificates Issued: <strong><?= $stats['certificates_issued'] ?></strong></span>
        </div>
      </div>

      <div class="row g-3">
        <!-- Recent Workshops -->
        <div class="col-lg-7">
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-calendar-event me-2"></i>Recent Workshops</h5>
              <a href="<?= BASE_URL ?>/admin/workshops/index.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <?php if (empty($recentWorkshops)): ?>
              <div class="card-body">
                <div class="empty-state">
                  <i class="bi bi-calendar-x empty-state-icon"></i>
                  <h5>No workshops yet</h5>
                  <p>Create your first workshop to get started.</p>
                </div>
              </div>
            <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead>
                  <tr>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Seats</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentWorkshops as $ws): ?>
                  <tr>
                    <td>
                      <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $ws['id'] ?>" class="fw-semibold text-dark">
                        <?= e($ws['title']) ?>
                      </a>
                      <div class="text-muted-sm"><?= e($ws['location']) ?></div>
                    </td>
                    <td><?= formatDate($ws['workshop_date']) ?></td>
                    <td><?= $ws['registered_count'] ?>/<?= $ws['capacity'] ?></td>
                    <td><?= workshopStatusBadge($ws['workshop_date'], $ws['start_time'], $ws['capacity'], $ws['registered_count']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-5">
          <!-- Attendance Summary -->
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-clipboard-check me-2"></i>Attendance Overview</h5>
              <a href="<?= BASE_URL ?>/admin/attendance/index.php" class="btn btn-sm btn-outline-secondary">Manage</a>
            </div>
            <div class="card-body">
              <?php
              $present    = (int)($attendanceSummary['present_count']    ?? 0);
              $absent     = (int)($attendanceSummary['absent_count']     ?? 0);
              $notMarked  = (int)($attendanceSummary['not_marked_count'] ?? 0);
              $totalAtt   = $present + $absent + $notMarked;
              ?>
              <div class="d-flex flex-column gap-3">
                <div>
                  <div class="d-flex justify-content-between text-muted-sm mb-1">
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i>Present</span>
                    <span><?= $present ?></span>
                  </div>
                  <div class="capacity-bar">
                    <div class="capacity-fill capacity-fill-ok" style="width:<?= $totalAtt ? round($present/$totalAtt*100) : 0 ?>%"></div>
                  </div>
                </div>
                <div>
                  <div class="d-flex justify-content-between text-muted-sm mb-1">
                    <span><i class="bi bi-x-circle-fill text-danger me-1"></i>Absent</span>
                    <span><?= $absent ?></span>
                  </div>
                  <div class="capacity-bar">
                    <div class="capacity-fill capacity-fill-full" style="width:<?= $totalAtt ? round($absent/$totalAtt*100) : 0 ?>%"></div>
                  </div>
                </div>
                <div>
                  <div class="d-flex justify-content-between text-muted-sm mb-1">
                    <span><i class="bi bi-dash-circle text-secondary me-1"></i>Not Marked</span>
                    <span><?= $notMarked ?></span>
                  </div>
                  <div class="capacity-bar">
                    <div class="capacity-fill" style="background:#9ca3af;width:<?= $totalAtt ? round($notMarked/$totalAtt*100) : 0 ?>%"></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Recent Registrations -->
          <div class="card">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-person-lines-fill me-2"></i>Recent Registrations</h5>
              <a href="<?= BASE_URL ?>/admin/registrations/index.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <?php if (empty($recentRegistrations)): ?>
              <div class="card-body">
                <div class="empty-state">
                  <i class="bi bi-journal-x empty-state-icon"></i>
                  <h5>No registrations yet</h5>
                </div>
              </div>
            <?php else: ?>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php foreach ($recentRegistrations as $reg): ?>
                <li class="list-group-item px-3 py-2">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <div class="fw-semibold" style="font-size:.85rem;"><?= e($reg['full_name']) ?></div>
                      <div class="text-muted-sm"><?= e($reg['workshop_title']) ?></div>
                    </div>
                    <div><?= registrationStatusBadge($reg['status']) ?></div>
                  </div>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div><!-- /page-body -->
  </div><!-- /app-content -->
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

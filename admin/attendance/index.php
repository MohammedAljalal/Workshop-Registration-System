<?php
// admin/attendance/index.php – Select a workshop to manage attendance
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();

// Workshops with active registrations
$workshops = $db->query(
    "SELECT w.id, w.title, w.workshop_date, w.start_time, w.location,
            COUNT(r.id) AS registered_count,
            SUM(a.attendance_status = 'present') AS present_count,
            SUM(a.attendance_status = 'absent')  AS absent_count
     FROM workshops w
     LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
     LEFT JOIN attendance    a ON a.registration_id = r.id
     GROUP BY w.id
     HAVING registered_count > 0
     ORDER BY w.workshop_date DESC"
)->fetchAll();

$pageTitle = 'Attendance';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Attendance Tracking</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Attendance</span>
          </div>
          <h1>Attendance Tracking</h1>
          <p class="lead">Select a workshop to manage attendance records.</p>
        </div>
      </div>

      <?php if (empty($workshops)): ?>
        <div class="empty-state py-5">
          <i class="bi bi-clipboard-x empty-state-icon"></i>
          <h5>No workshops with registrations</h5>
          <p>Attendance can only be tracked for workshops with active registrations.</p>
        </div>
      <?php else: ?>
      <div class="table-card">
        <div class="card-header">
          <h5 class="card-header-title"><i class="bi bi-clipboard-check me-2"></i>Workshops with Active Registrations</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>Workshop</th>
                <th>Date</th>
                <th>Registered</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Attendance %</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($workshops as $ws): ?>
              <?php
                $reg  = (int)$ws['registered_count'];
                $pre  = (int)$ws['present_count'];
                $abs  = (int)$ws['absent_count'];
                $marked = $pre + $abs;
                $pct  = $marked > 0 ? round($pre / $marked * 100) : 0;
              ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= e($ws['title']) ?></div>
                  <div class="text-muted-sm"><?= e($ws['location']) ?></div>
                </td>
                <td>
                  <?= formatDate($ws['workshop_date']) ?>
                  <div class="text-muted-sm"><?= formatTime($ws['start_time']) ?></div>
                </td>
                <td><span class="badge bg-primary"><?= $reg ?></span></td>
                <td><span class="badge bg-success"><?= $pre ?></span></td>
                <td><span class="badge bg-danger"><?= $abs ?></span></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="flex-grow-1">
                      <div class="capacity-bar">
                        <div class="capacity-fill <?= $pct >= 80 ? 'capacity-fill-ok' : ($pct >= 50 ? 'capacity-fill-mid' : 'capacity-fill-full') ?>"
                             style="width:<?= $pct ?>%"></div>
                      </div>
                    </div>
                    <span class="text-muted-sm" style="min-width:30px;"><?= $pct ?>%</span>
                  </div>
                </td>
                <td class="text-end">
                  <a href="<?= BASE_URL ?>/admin/attendance/manage.php?workshop_id=<?= $ws['id'] ?>"
                     class="btn btn-sm btn-primary">
                    <i class="bi bi-clipboard-check me-1"></i>Manage
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

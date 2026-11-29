<?php
// student/dashboard.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireStudent();

$db  = getDB();
$uid = userId();

// Student stats
$statsStmt = $db->prepare(
    "SELECT
       SUM(r.status = 'registered') AS active_reg,
       SUM(r.status = 'waitlist')   AS waitlist_count,
       SUM(r.status = 'cancelled')  AS cancelled_reg,
       SUM(a.attendance_status = 'present') AS present_count
     FROM registrations r
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE r.user_id = ?"
);
$statsStmt->execute([$uid]);
$myStats = $statsStmt->fetch();

// Upcoming registered workshops
$upcomingStmt = $db->prepare(
    "SELECT w.id, w.title, w.workshop_date, w.start_time, w.end_time, w.location, w.capacity,
            r.status AS reg_status,
            COUNT(r2.id) AS registered_count
     FROM registrations r
     JOIN workshops w ON w.id = r.workshop_id
     LEFT JOIN registrations r2 ON r2.workshop_id = w.id AND r2.status = 'registered'
     WHERE r.user_id = ? AND r.status = 'registered' AND w.workshop_date >= CURDATE()
     GROUP BY w.id, r.status
     ORDER BY w.workshop_date ASC
     LIMIT 4"
);
$upcomingStmt->execute([$uid]);
$upcomingWorkshops = $upcomingStmt->fetchAll();

// Available workshops to browse
$browseStmt = $db->query(
    "SELECT w.id, w.title, w.description, w.workshop_date, w.start_time, w.end_time, w.location, w.capacity,
            COUNT(r.id) AS registered_count
     FROM workshops w
     LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
     WHERE w.workshop_date >= CURDATE()
     GROUP BY w.id
     ORDER BY w.workshop_date ASC
     LIMIT 6"
);
$availableWorkshops = $browseStmt->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">My Dashboard</div>
      <div class="topbar-actions">
        <a href="<?= BASE_URL ?>/student/workshops.php" class="btn btn-sm btn-primary">
          <i class="bi bi-search me-1"></i>Browse Workshops
        </a>
      </div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <!-- Welcome Banner -->
      <div class="welcome-banner">
        <h2>Welcome back, <?= e(userName()) ?>!</h2>
        <p>Explore upcoming workshops and manage your registrations below.</p>
      </div>

      <!-- Stats -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-success"><i class="bi bi-journal-bookmark-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= (int)($myStats['active_reg'] ?? 0) ?></div>
              <div class="stat-label">Active Registrations</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= (int)($myStats['waitlist_count'] ?? 0) ?></div>
              <div class="stat-label">Waiting List</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-primary"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= (int)($myStats['present_count'] ?? 0) ?></div>
              <div class="stat-label">Workshops Attended</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-info"><i class="bi bi-calendar-event-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= count($upcomingWorkshops) ?></div>
              <div class="stat-label">Upcoming Workshops</div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <!-- Upcoming Registered -->
        <div class="col-lg-6">
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-calendar-check me-2"></i>My Upcoming Workshops</h5>
              <a href="<?= BASE_URL ?>/student/my_registrations.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <?php if (empty($upcomingWorkshops)): ?>
              <div class="card-body">
                <div class="empty-state">
                  <i class="bi bi-calendar-x empty-state-icon"></i>
                  <h5>No upcoming workshops</h5>
                  <p>Browse and register for workshops below.</p>
                </div>
              </div>
            <?php else: ?>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php foreach ($upcomingWorkshops as $ws): ?>
                <li class="list-group-item px-3 py-2">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <div class="fw-semibold" style="font-size:.88rem;"><?= e($ws['title']) ?></div>
                      <div class="text-muted-sm">
                        <i class="bi bi-calendar3 me-1"></i><?= formatDate($ws['workshop_date']) ?>
                        · <i class="bi bi-clock me-1"></i><?= formatTime($ws['start_time']) ?>
                        · <i class="bi bi-geo-alt me-1"></i><?= e($ws['location']) ?>
                      </div>
                    </div>
                    <span class="badge bg-success flex-shrink-0">Registered</span>
                  </div>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Quick Browse -->
        <div class="col-lg-6">
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-search me-2"></i>Discover Workshops</h5>
              <a href="<?= BASE_URL ?>/student/workshops.php" class="btn btn-sm btn-outline-secondary">Browse All</a>
            </div>
            <?php if (empty($availableWorkshops)): ?>
              <div class="card-body">
                <div class="empty-state">
                  <i class="bi bi-calendar-x empty-state-icon"></i>
                  <h5>No upcoming workshops</h5>
                </div>
              </div>
            <?php else: ?>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php foreach (array_slice($availableWorkshops, 0, 5) as $ws): ?>
                <?php $avail = availableSeats($ws['capacity'], $ws['registered_count']); ?>
                <li class="list-group-item px-3 py-2">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                      <div class="fw-semibold" style="font-size:.88rem;"><?= e($ws['title']) ?></div>
                      <div class="text-muted-sm">
                        <?= formatDate($ws['workshop_date']) ?> · <?= e($ws['location']) ?>
                      </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                      <?= workshopStatusBadge($ws['workshop_date'], $ws['start_time'], $ws['capacity'], $ws['registered_count']) ?>
                      <div class="mt-1">
                        <a href="<?= BASE_URL ?>/student/workshop_details.php?id=<?= $ws['id'] ?>"
                           class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem;">
                          Details
                        </a>
                      </div>
                    </div>
                  </div>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

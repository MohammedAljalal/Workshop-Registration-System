<?php
// student/workshops.php – Browse all workshops
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash_messages.php';

requireStudent();

$db  = getDB();
$uid = userId();

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'upcoming'; // upcoming | all | available
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 9;
$offset = ($page - 1) * $limit;

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where   .= ' AND (w.title LIKE ? OR w.description LIKE ? OR w.location LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'upcoming') {
    $where .= ' AND w.workshop_date >= CURDATE()';
} elseif ($filter === 'available') {
    $where .= ' AND w.workshop_date >= CURDATE() AND registered_count < w.capacity';
}

$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM (
       SELECT w.id, COUNT(r.id) AS registered_count
       FROM workshops w
       LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
       WHERE $where
       GROUP BY w.id
     ) sub"
);
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    "SELECT w.id, w.title, w.description, w.workshop_date, w.start_time, w.end_time, w.location, w.capacity,
            COUNT(DISTINCT r.id) AS registered_count,
            MAX(CASE WHEN r2.user_id = $uid THEN r2.status ELSE NULL END) AS my_registration_status,
            ROUND(AVG(rev.rating), 1) AS avg_rating,
            COUNT(DISTINCT rev.id) AS review_count
     FROM workshops w
     LEFT JOIN registrations r   ON r.workshop_id   = w.id AND r.status   = 'registered'
     LEFT JOIN registrations r2  ON r2.workshop_id  = w.id AND r2.user_id = $uid
     LEFT JOIN workshop_reviews rev ON rev.workshop_id = w.id
     WHERE $where
     GROUP BY w.id
     ORDER BY w.workshop_date ASC, w.start_time ASC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$workshops = $stmt->fetchAll();

$baseUrl   = BASE_URL . '/student/workshops.php?' . http_build_query(array_filter(['search' => $search, 'filter' => $filter]));
$pageTitle = 'Browse Workshops';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Browse Workshops</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <h1>Browse Workshops</h1>
          <p class="lead">Discover and register for available workshops.</p>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar">
        <form method="GET" action="" class="row g-2 align-items-center">
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="search" class="form-control"
                     placeholder="Search workshops…" value="<?= e($search) ?>">
            </div>
          </div>
          <div class="col-auto">
            <select name="filter" class="form-select" onchange="this.form.submit()">
              <option value="upcoming"  <?= $filter === 'upcoming'  ? 'selected' : '' ?>>Upcoming</option>
              <option value="available" <?= $filter === 'available' ? 'selected' : '' ?>>Available Seats</option>
              <option value="all"       <?= $filter === 'all'       ? 'selected' : '' ?>>All</option>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search || $filter !== 'upcoming'): ?>
              <a href="<?= BASE_URL ?>/student/workshops.php" class="btn btn-outline-secondary ms-1">Reset</a>
            <?php endif; ?>
          </div>
          <div class="col-auto ms-auto text-muted-sm"><?= $total ?> workshop<?= $total !== 1 ? 's' : '' ?></div>
        </form>
      </div>

      <?php if (empty($workshops)): ?>
        <div class="empty-state py-5">
          <i class="bi bi-calendar-x empty-state-icon"></i>
          <h5>No workshops found</h5>
          <p>Try different search terms or filters.</p>
        </div>
      <?php else: ?>

      <div class="ws-browse-grid mb-3">
        <?php foreach ($workshops as $ws): ?>
        <?php
          $avail   = availableSeats($ws['capacity'], $ws['registered_count']);
          $started = workshopHasStarted($ws['workshop_date'], $ws['start_time']);
          $myReg   = $ws['my_registration_status'];
          $pct     = $ws['capacity'] > 0 ? round($ws['registered_count'] / $ws['capacity'] * 100) : 0;
        ?>
        <div class="workshop-card">
          <div class="workshop-card-header">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <div class="wc-date">
                <i class="bi bi-calendar3 me-1"></i>
                <?= formatDate($ws['workshop_date']) ?>
              </div>
              <?php if (!empty($ws['avg_rating'])): ?>
                <span class="badge bg-light text-dark border d-flex align-items-center gap-1" style="font-size:0.75rem;">
                  <i class="bi bi-star-fill text-warning"></i>
                  <strong><?= $ws['avg_rating'] ?></strong>
                  <span class="text-muted">(<?= $ws['review_count'] ?>)</span>
                </span>
              <?php endif; ?>
            </div>
            <h5 class="wc-title"><?= e($ws['title']) ?></h5>
          </div>

          <div class="workshop-card-body">
            <p class="wc-desc"><?= e(truncate($ws['description'], 100)) ?></p>

            <div class="wc-meta">
              <div class="wc-meta-item">
                <i class="bi bi-clock"></i>
                <span><?= formatTime($ws['start_time']) ?> – <?= formatTime($ws['end_time']) ?></span>
              </div>
              <div class="wc-meta-item">
                <i class="bi bi-geo-alt"></i>
                <span><?= e($ws['location']) ?></span>
              </div>
              <div class="wc-meta-item">
                <i class="bi bi-people"></i>
                <span><?= $ws['registered_count'] ?> / <?= $ws['capacity'] ?> registered</span>
              </div>
            </div>

            <!-- Capacity bar -->
            <div class="capacity-bar">
              <div class="capacity-fill <?= $pct >= 100 ? 'capacity-fill-full' : ($pct >= 75 ? 'capacity-fill-mid' : 'capacity-fill-ok') ?>"
                   style="width:<?= min(100,$pct) ?>%"></div>
            </div>
          </div>

          <div class="workshop-card-footer">
            <div class="seats-indicator">
              <?php if ($started): ?>
                <span class="seats-dot seats-dot-full"></span>
                <span class="text-muted-sm">Workshop ended</span>
              <?php elseif ($avail === 0): ?>
                <span class="seats-dot seats-dot-full"></span>
                <span class="text-muted-sm">Fully booked</span>
              <?php elseif ($avail <= 5): ?>
                <span class="seats-dot seats-dot-warning"></span>
                <span class="text-muted-sm"><?= $avail ?> seat<?= $avail !== 1 ? 's' : '' ?> left</span>
              <?php else: ?>
                <span class="seats-dot seats-dot-available"></span>
                <span class="text-muted-sm"><?= $avail ?> available</span>
              <?php endif; ?>
            </div>

            <div class="d-flex gap-1">
              <a href="<?= BASE_URL ?>/student/workshop_details.php?id=<?= $ws['id'] ?>"
                 class="btn btn-sm btn-outline-secondary">Details</a>

              <?php if ($myReg === 'registered'): ?>
                <span class="btn btn-sm btn-success disabled" style="pointer-events:none;">
                  <i class="bi bi-check me-1"></i>Registered
                </span>
              <?php elseif ($myReg === 'waitlist'): ?>
                <span class="btn btn-sm btn-warning text-dark disabled" style="pointer-events:none;">
                  <i class="bi bi-hourglass-split me-1"></i>Waitlist
                </span>
              <?php elseif (!$started && $avail > 0): ?>
                <a href="<?= BASE_URL ?>/student/workshop_details.php?id=<?= $ws['id'] ?>"
                   class="btn btn-sm btn-primary">Register</a>
              <?php elseif (!$started && $avail === 0): ?>
                <a href="<?= BASE_URL ?>/student/workshop_details.php?id=<?= $ws['id'] ?>"
                   class="btn btn-sm btn-outline-warning text-dark">Join Waitlist</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?= renderPagination($page, $totalPages, $baseUrl) ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

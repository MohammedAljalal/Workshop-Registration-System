<?php
// admin/workshops/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();

// Filters and search parameters
$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all'; // all | upcoming | past
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where  = '1=1';
$params = [];

if ($search !== '') {
    $where   .= ' AND (w.title LIKE ? OR w.location LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'upcoming') {
    $where .= ' AND w.workshop_date >= CURDATE()';
} elseif ($filter === 'past') {
    $where .= ' AND w.workshop_date < CURDATE()';
}

// Count total
$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM workshops w WHERE $where"
);
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $limit);

// Fetch workshops
$stmt = $db->prepare(
    "SELECT w.id, w.title, w.workshop_date, w.start_time, w.end_time,
            w.location, w.capacity, w.created_at,
            u.full_name AS created_by_name,
            COUNT(r.id) AS registered_count
     FROM workshops w
     LEFT JOIN users u ON u.id = w.created_by
     LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
     WHERE $where
     GROUP BY w.id
     ORDER BY w.workshop_date DESC, w.start_time DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$workshops = $stmt->fetchAll();

$pageTitle = 'Workshops';
$baseUrl   = BASE_URL . '/admin/workshops/index.php?' . http_build_query(array_filter(['search' => $search, 'filter' => $filter]));
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Workshops</div>
      <div class="topbar-actions d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/workshops/export.php" class="btn btn-outline-success btn-sm">
          <i class="bi bi-file-earmark-excel me-1"></i>Export CSV
        </a>
        <a href="<?= BASE_URL ?>/admin/workshops/create.php" class="btn btn-primary btn-sm">
          <i class="bi bi-plus-lg me-1"></i>Add Workshop
        </a>
      </div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <!-- Page Header -->
      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Workshops</span>
          </div>
          <h1>Workshop Management</h1>
          <p class="lead">Manage all workshops — create, edit, and delete.</p>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar">
        <form method="GET" action="" class="row g-2 align-items-center">
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="search" id="liveSearch" class="form-control"
                     placeholder="Search by title or location…" value="<?= e($search) ?>">
            </div>
          </div>
          <div class="col-auto">
            <select name="filter" class="form-select" onchange="this.form.submit()">
              <option value="all"      <?= $filter === 'all'      ? 'selected' : '' ?>>All Workshops</option>
              <option value="upcoming" <?= $filter === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
              <option value="past"     <?= $filter === 'past'     ? 'selected' : '' ?>>Past</option>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search || $filter !== 'all'): ?>
              <a href="<?= BASE_URL ?>/admin/workshops/index.php" class="btn btn-outline-secondary ms-1">Clear</a>
            <?php endif; ?>
          </div>
          <div class="col-auto ms-auto text-muted-sm">
            <?= $total ?> workshop<?= $total !== 1 ? 's' : '' ?> found
          </div>
        </form>
      </div>

      <!-- Workshop Table -->
      <div class="table-card">
        <?php if (empty($workshops)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-calendar-x empty-state-icon"></i>
            <h5>No workshops found</h5>
            <p>Try adjusting your search or <a href="<?= BASE_URL ?>/admin/workshops/create.php">create a new workshop</a>.</p>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Workshop</th>
                <th>Date &amp; Time</th>
                <th>Location</th>
                <th>Capacity</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($workshops as $i => $ws): ?>
              <?php $avail = availableSeats($ws['capacity'], $ws['registered_count']); ?>
              <tr data-searchable>
                <td class="text-muted-sm"><?= $offset + $i + 1 ?></td>
                <td>
                  <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $ws['id'] ?>" class="fw-semibold text-dark">
                    <?= e($ws['title']) ?>
                  </a>
                  <div class="text-muted-sm">by <?= e($ws['created_by_name'] ?? 'Admin') ?></div>
                </td>
                <td>
                  <?= formatDate($ws['workshop_date']) ?>
                  <div class="text-muted-sm"><?= formatTime($ws['start_time']) ?> – <?= formatTime($ws['end_time']) ?></div>
                </td>
                <td><?= e($ws['location']) ?></td>
                <td class="ws-capacity-cell">
                  <div class="d-flex align-items-center gap-2">
                    <span><?= $ws['registered_count'] ?>/<?= $ws['capacity'] ?></span>
                    <div class="flex-grow-1">
                      <?php $pct = $ws['capacity'] > 0 ? round($ws['registered_count']/$ws['capacity']*100) : 0; ?>
                      <div class="capacity-bar">
                        <div class="capacity-fill <?= $pct >= 100 ? 'capacity-fill-full' : ($pct >= 75 ? 'capacity-fill-mid' : 'capacity-fill-ok') ?>"
                             style="width:<?= min(100,$pct) ?>%"></div>
                      </div>
                    </div>
                  </div>
                </td>
                <td><?= workshopStatusBadge($ws['workshop_date'], $ws['start_time'], $ws['capacity'], $ws['registered_count']) ?></td>
                <td class="text-end">
                  <div class="d-flex gap-1 justify-content-end">
                    <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $ws['id'] ?>"
                       class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="View">
                      <i class="bi bi-eye"></i>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/workshops/edit.php?id=<?= $ws['id'] ?>"
                       class="btn btn-sm btn-outline-primary btn-icon" data-bs-toggle="tooltip" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/workshops/delete.php?id=<?= $ws['id'] ?>"
                       class="btn btn-sm btn-outline-danger btn-icon"
                       data-confirm="Delete '<?= e(addslashes($ws['title'])) ?>'? This cannot be undone."
                       data-bs-toggle="tooltip" title="Delete">
                      <i class="bi bi-trash"></i>
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top">
          <?= renderPagination($page, $totalPages, $baseUrl) ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

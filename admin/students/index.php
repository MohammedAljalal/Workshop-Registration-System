<?php
// admin/students/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();

$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where  = "u.role = 'student'";
$params = [];

if ($search !== '') {
    $where   .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM users u WHERE $where");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    "SELECT u.id, u.full_name, u.email, u.created_at,
            COUNT(DISTINCT r.id) AS total_registrations,
            SUM(r.status = 'registered') AS active_registrations
     FROM users u
     LEFT JOIN registrations r ON r.user_id = u.id
     WHERE $where
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$students = $stmt->fetchAll();

$baseUrl  = BASE_URL . '/admin/students/index.php?' . http_build_query(array_filter(['search' => $search]));
$pageTitle = 'Students';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Students</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Students</span>
          </div>
          <h1>Student Directory</h1>
          <p class="lead">View all registered students and their activity.</p>
        </div>
      </div>

      <!-- Search -->
      <div class="filter-bar">
        <form method="GET" action="" class="row g-2 align-items-center">
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="search" class="form-control"
                     placeholder="Search by name or email…" value="<?= e($search) ?>">
            </div>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search): ?>
              <a href="<?= BASE_URL ?>/admin/students/index.php" class="btn btn-outline-secondary ms-1">Clear</a>
            <?php endif; ?>
          </div>
          <div class="col-auto ms-auto text-muted-sm"><?= $total ?> student<?= $total !== 1 ? 's' : '' ?></div>
        </form>
      </div>

      <div class="table-card">
        <?php if (empty($students)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-people empty-state-icon"></i>
            <h5>No students found</h5>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Joined</th>
                <th>Total Registrations</th>
                <th>Active</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $i => $s): ?>
              <tr>
                <td class="text-muted-sm"><?= $offset + $i + 1 ?></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="topbar-avatar" style="width:30px;height:30px;font-size:.7rem;background:var(--color-primary);">
                      <?= strtoupper(substr($s['full_name'], 0, 1)) ?>
                    </div>
                    <span class="fw-semibold"><?= e($s['full_name']) ?></span>
                  </div>
                </td>
                <td class="text-muted-sm"><?= e($s['email']) ?></td>
                <td class="text-muted-sm"><?= formatDate($s['created_at']) ?></td>
                <td><?= (int)$s['total_registrations'] ?></td>
                <td>
                  <?php if ((int)$s['active_registrations'] > 0): ?>
                    <span class="badge bg-success"><?= (int)$s['active_registrations'] ?> active</span>
                  <?php else: ?>
                    <span class="text-muted-sm">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top"><?= renderPagination($page, $totalPages, $baseUrl) ?></div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

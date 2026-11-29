<?php
// admin/registrations/index.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();

// Cancel registration action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    verifyCsrf();
    $regId = (int)($_POST['reg_id'] ?? 0);
    if ($regId > 0) {
        $getWs = $db->prepare(
            "SELECT r.id, r.user_id, r.workshop_id, u.full_name, u.email, w.title, w.workshop_date
             FROM registrations r
             JOIN users u ON u.id = r.user_id
             JOIN workshops w ON w.id = r.workshop_id
             WHERE r.id = ?"
        );
        $getWs->execute([$regId]);
        $regDetails = $getWs->fetch();
        $targetWsId = (int)($regDetails['workshop_id'] ?? 0);

        $stmt = $db->prepare(
            "UPDATE registrations SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND status IN ('registered', 'waitlist')"
        );
        $stmt->execute([$regId]);
        if ($stmt->rowCount() > 0) {
            logActivity('ADMIN_CANCEL_REG', "Admin cancelled registration #$regId for workshop #$targetWsId");
            if ($regDetails) {
                require_once __DIR__ . '/../../includes/mailer.php';
                notifyRegistrationCancelled((int)$regDetails['user_id'], $regDetails['email'], $regDetails['full_name'], $regDetails);
            }
            $promoted = promoteWaitlistStudent($targetWsId);
            $msg = 'Registration cancelled successfully.';
            if ($promoted) {
                $msg .= " Seat automatically assigned to waitlisted student ($promoted).";
            }
            setFlash('success', $msg);
        } else {
            setFlash('warning', 'Registration could not be cancelled (may already be cancelled).');
        }
    }
    redirect(BASE_URL . '/admin/registrations/index.php?' . http_build_query(array_filter([
        'search'      => $_POST['search']      ?? '',
        'workshop_id' => $_POST['workshop_id'] ?? '',
        'status'      => $_POST['status']      ?? '',
    ])));
}

// Filters and pagination
$search      = trim($_GET['search']      ?? '');
$workshopId  = (int)($_GET['workshop_id'] ?? 0);
$statusFilter= $_GET['status'] ?? '';
$page        = max(1, (int)($_GET['page'] ?? 1));
$limit       = ITEMS_PER_PAGE;
$offset      = ($page - 1) * $limit;

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where   .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($workshopId > 0) {
    $where   .= ' AND r.workshop_id = ?';
    $params[] = $workshopId;
}
if (in_array($statusFilter, ['registered', 'cancelled', 'waitlist'])) {
    $where   .= ' AND r.status = ?';
    $params[] = $statusFilter;
}

$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN workshops w ON w.id = r.workshop_id
     WHERE $where"
);
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    "SELECT r.id, r.status, r.registered_at,
            u.full_name, u.email,
            w.id AS workshop_id, w.title AS workshop_title, w.workshop_date
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     JOIN workshops w ON w.id = r.workshop_id
     WHERE $where
     ORDER BY r.registered_at DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$registrations = $stmt->fetchAll();

// All workshops for filter dropdown
$allWorkshops = $db->query('SELECT id, title FROM workshops ORDER BY workshop_date DESC')->fetchAll();

$baseUrl = BASE_URL . '/admin/registrations/index.php?' . http_build_query(array_filter([
    'search' => $search, 'workshop_id' => $workshopId, 'status' => $statusFilter,
]));

$pageTitle = 'Registration Management';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Registrations</div>
      <div class="topbar-actions">
        <a href="<?= BASE_URL ?>/admin/registrations/export.php" class="btn btn-outline-success btn-sm">
          <i class="bi bi-file-earmark-excel me-1"></i>Export CSV
        </a>
      </div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Registrations</span>
          </div>
          <h1>Registration Management</h1>
          <p class="lead">View and manage all workshop registrations.</p>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar">
        <form method="GET" action="" class="row g-2 align-items-center">
          <div class="col-12 col-md-4">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="search" class="form-control"
                     placeholder="Search by student name or email…" value="<?= e($search) ?>">
            </div>
          </div>
          <div class="col-auto">
            <select name="workshop_id" class="form-select" onchange="this.form.submit()">
              <option value="">All Workshops</option>
              <?php foreach ($allWorkshops as $ws): ?>
                <option value="<?= $ws['id'] ?>" <?= $workshopId === (int)$ws['id'] ? 'selected' : '' ?>>
                  <?= e($ws['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-auto">
            <select name="status" class="form-select" onchange="this.form.submit()">
              <option value="">All Statuses</option>
              <option value="registered" <?= $statusFilter === 'registered' ? 'selected' : '' ?>>Registered</option>
              <option value="cancelled"  <?= $statusFilter === 'cancelled'  ? 'selected' : '' ?>>Cancelled</option>
              <option value="waitlist"   <?= $statusFilter === 'waitlist'   ? 'selected' : '' ?>>Waitlist</option>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search || $workshopId || $statusFilter): ?>
              <a href="<?= BASE_URL ?>/admin/registrations/index.php" class="btn btn-outline-secondary ms-1">Clear</a>
            <?php endif; ?>
          </div>
          <div class="col-auto ms-auto text-muted-sm"><?= $total ?> registration<?= $total !== 1 ? 's' : '' ?></div>
        </form>
      </div>

      <!-- Table -->
      <div class="table-card">
        <?php if (empty($registrations)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-journal-x empty-state-icon"></i>
            <h5>No registrations found</h5>
            <p>Adjust your filters or wait for students to register.</p>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Student</th>
                <th>Workshop</th>
                <th>Workshop Date</th>
                <th>Registered At</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registrations as $i => $reg): ?>
              <tr>
                <td class="text-muted-sm"><?= $offset + $i + 1 ?></td>
                <td>
                  <div class="fw-semibold"><?= e($reg['full_name']) ?></div>
                  <div class="text-muted-sm"><?= e($reg['email']) ?></div>
                </td>
                <td>
                  <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $reg['workshop_id'] ?>" class="text-dark fw-semibold">
                    <?= e($reg['workshop_title']) ?>
                  </a>
                </td>
                <td><?= formatDate($reg['workshop_date']) ?></td>
                <td class="text-muted-sm"><?= formatDateTime($reg['registered_at']) ?></td>
                <td><?= registrationStatusBadge($reg['status']) ?></td>
                <td class="text-end">
                  <div class="d-flex gap-1 justify-content-end align-items-center">
                    <a href="<?= BASE_URL ?>/admin/registrations/view.php?id=<?= $reg['id'] ?>"
                       class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="View Details">
                      <i class="bi bi-eye"></i>
                    </a>
                    <?php if ($reg['status'] === 'registered'): ?>
                    <form method="POST" action="" class="d-inline mb-0">
                      <?= csrfField() ?>
                      <input type="hidden" name="action"      value="cancel">
                      <input type="hidden" name="reg_id"      value="<?= $reg['id'] ?>">
                      <input type="hidden" name="search"      value="<?= e($search) ?>">
                      <input type="hidden" name="workshop_id" value="<?= $workshopId ?>">
                      <input type="hidden" name="status"      value="<?= e($statusFilter) ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"
                              data-confirm="Cancel this registration? The seat will be released.">
                        <i class="bi bi-x-circle me-1"></i>Cancel
                      </button>
                    </form>
                    <?php endif; ?>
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

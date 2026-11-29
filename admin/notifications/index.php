<?php
// Notification and email logs
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();

$search = trim($_GET['search'] ?? '');
$type   = $_GET['type'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where   .= ' AND (n.recipient_email LIKE ? OR n.subject LIKE ? OR u.full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($type !== '') {
    $where   .= ' AND n.type = ?';
    $params[] = $type;
}

$countStmt = $db->prepare("SELECT COUNT(*) FROM notifications n JOIN users u ON u.id = n.user_id WHERE $where");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    "SELECT n.*, u.full_name, u.role
     FROM notifications n
     JOIN users u ON u.id = n.user_id
     WHERE $where
     ORDER BY n.sent_at DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

$baseUrl   = BASE_URL . '/admin/notifications/index.php?' . http_build_query(array_filter(['search' => $search, 'type' => $type]));
$pageTitle = 'Email & Notification Logs';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Notification Spooler</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Notifications</span>
          </div>
          <h1>Email &amp; Notification Logs</h1>
          <p class="lead">Dispatched email notifications, confirmations, and automated reminders.</p>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar mb-3">
        <form method="GET" action="" class="row g-2 align-items-center">
          <div class="col-12 col-md-5">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="search" class="form-control"
                     placeholder="Search by recipient or subject…" value="<?= e($search) ?>">
            </div>
          </div>
          <div class="col-auto">
            <select name="type" class="form-select" onchange="this.form.submit()">
              <option value="">All Types</option>
              <option value="REGISTRATION_CONFIRMED" <?= $type === 'REGISTRATION_CONFIRMED' ? 'selected' : '' ?>>Registration Confirmed</option>
              <option value="WAITLIST_JOINED" <?= $type === 'WAITLIST_JOINED' ? 'selected' : '' ?>>Waitlist Joined</option>
              <option value="WAITLIST_PROMOTED" <?= $type === 'WAITLIST_PROMOTED' ? 'selected' : '' ?>>Waitlist Promoted</option>
              <option value="REGISTRATION_CANCELLED" <?= $type === 'REGISTRATION_CANCELLED' ? 'selected' : '' ?>>Cancelled</option>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($search || $type): ?>
              <a href="<?= BASE_URL ?>/admin/notifications/index.php" class="btn btn-outline-secondary ms-1">Reset</a>
            <?php endif; ?>
          </div>
          <div class="col-auto ms-auto text-muted-sm"><?= $total ?> notification<?= $total !== 1 ? 's' : '' ?></div>
        </form>
      </div>

      <div class="table-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-header-title mb-0"><i class="bi bi-envelope-check me-2"></i>Dispatched Messages</h5>
          <span class="badge bg-secondary"><?= $total ?> records</span>
        </div>

        <?php if (empty($notifications)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-envelope-x empty-state-icon"></i>
            <h5>No notification records found</h5>
            <p>Notifications sent upon registrations, cancellations, and promotions will be listed here.</p>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Recipient</th>
                <th>Subject</th>
                <th>Type</th>
                <th>Status</th>
                <th>Sent At</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($notifications as $i => $n): ?>
              <tr>
                <td class="text-muted-sm"><?= $offset + $i + 1 ?></td>
                <td>
                  <div class="fw-semibold"><?= e($n['full_name']) ?></div>
                  <div class="text-muted-sm"><?= e($n['recipient_email']) ?></div>
                </td>
                <td class="fw-medium text-dark"><?= e($n['subject']) ?></td>
                <td>
                  <span class="badge bg-light text-dark border font-monospace" style="font-size:.72rem;">
                    <?= e($n['type']) ?>
                  </span>
                </td>
                <td>
                  <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <i class="bi bi-check-circle me-1"></i><?= e($n['status']) ?>
                  </span>
                </td>
                <td class="text-muted-sm"><?= formatDateTime($n['sent_at']) ?></td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-outline-primary"
                          data-bs-toggle="modal"
                          data-bs-target="#emailModal<?= $n['id'] ?>">
                    <i class="bi bi-eye me-1"></i>Preview
                  </button>

                  <!-- Email Modal Preview -->
                  <div class="modal fade" id="emailModal<?= $n['id'] ?>" tabindex="-1" aria-hidden="true" style="text-align:left;">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content">
                        <div class="modal-header">
                          <h6 class="modal-title fw-bold">
                            <i class="bi bi-envelope me-2 text-primary"></i>Email Message Preview
                          </h6>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                          <div class="mb-2"><strong>To:</strong> <?= e($n['full_name']) ?> &lt;<?= e($n['recipient_email']) ?>&gt;</div>
                          <div class="mb-2"><strong>Subject:</strong> <?= e($n['subject']) ?></div>
                          <div class="mb-3"><strong>Sent:</strong> <?= formatDateTime($n['sent_at']) ?></div>
                          <hr>
                          <div class="p-3 bg-light rounded font-monospace small" style="white-space: pre-wrap; line-height: 1.6;">
                            <?= e($n['message']) ?>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                        </div>
                      </div>
                    </div>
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

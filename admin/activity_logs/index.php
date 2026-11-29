<?php
// System activity logs
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$total = (int)$db->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
$totalPages = (int)ceil($total / $limit);

$stmt = $db->prepare(
    "SELECT a.*, u.full_name, u.email, u.role
     FROM activity_logs a
     JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute();
$logs = $stmt->fetchAll();

$baseUrl   = BASE_URL . '/admin/activity_logs/index.php?';
$pageTitle = 'Activity Logs';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Audit Activity Logs</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Activity Logs</span>
          </div>
          <h1>System Audit Trail</h1>
          <p class="lead">Administrative governance and security activity log.</p>
        </div>
      </div>

      <div class="table-card">
        <div class="card-header">
          <h5 class="card-header-title"><i class="bi bi-shield-lock me-2"></i>Logged System Activities</h5>
          <span class="badge bg-secondary"><?= $total ?> total records</span>
        </div>
        <?php if (empty($logs)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-journal-x empty-state-icon"></i>
            <h5>No activity recorded yet</h5>
          </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Action</th>
                <th>Details</th>
                <th>User</th>
                <th>IP Address</th>
                <th>Timestamp</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $i => $log): ?>
              <tr>
                <td class="text-muted-sm"><?= $offset + $i + 1 ?></td>
                <td>
                  <span class="badge bg-primary font-monospace"><?= e($log['action']) ?></span>
                </td>
                <td><?= e($log['details']) ?></td>
                <td>
                  <div class="fw-semibold"><?= e($log['full_name']) ?></div>
                  <div class="text-muted-sm"><?= e($log['email']) ?> (<?= e($log['role']) ?>)</div>
                </td>
                <td><code class="text-muted"><?= e($log['ip_address']) ?></code></td>
                <td class="text-muted-sm"><?= formatDateTime($log['created_at']) ?></td>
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

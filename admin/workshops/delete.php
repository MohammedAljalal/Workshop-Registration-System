<?php
// admin/workshops/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id < 1) {
    redirect(BASE_URL . '/admin/workshops/index.php');
}

$stmt = $db->prepare('SELECT * FROM workshops WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$workshop = $stmt->fetch();

if (!$workshop) {
    setFlash('error', 'Workshop not found.');
    redirect(BASE_URL . '/admin/workshops/index.php');
}

// Perform deletion via GET (confirmed by JS dialog)
// The delete action is triggered by the confirmation dialog in the browser.
// For extra safety, verify the action is intentional.
if (isset($_GET['confirm']) && $_GET['confirm'] === '1') {
    // InnoDB CASCADE will remove registrations and attendance automatically
    $stmt = $db->prepare('DELETE FROM workshops WHERE id = ?');
    $stmt->execute([$id]);
    setFlash('success', 'Workshop "' . $workshop['title'] . '" has been deleted.');
    redirect(BASE_URL . '/admin/workshops/index.php');
} else {
    // Show confirmation page
    $pageTitle = 'Delete Workshop';
    include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>
  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Delete Workshop</div>
    </div>
    <div class="page-body">
      <?= renderFlash() ?>
      <div style="max-width:520px;margin:2rem auto;">
        <div class="card">
          <div class="card-header" style="border-left:4px solid var(--color-danger);">
            <h5 class="card-header-title text-danger">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Deletion
            </h5>
          </div>
          <div class="card-body">
            <p class="mb-1">You are about to permanently delete:</p>
            <p class="fw-semibold mb-3"><?= e($workshop['title']) ?></p>
            <div class="alert alert-danger d-flex gap-2 align-items-start">
              <i class="bi bi-exclamation-circle-fill mt-1"></i>
              <span>This action is irreversible. All registrations and attendance records for this workshop will also be deleted.</span>
            </div>
            <div class="d-flex gap-2 mt-3">
              <a href="<?= BASE_URL ?>/admin/workshops/delete.php?id=<?= $id ?>&confirm=1"
                 class="btn btn-danger">
                <i class="bi bi-trash me-1"></i>Yes, Delete Workshop
              </a>
              <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $id ?>" class="btn btn-outline-secondary">
                Cancel
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
    include __DIR__ . '/../../includes/footer.php';
}
?>

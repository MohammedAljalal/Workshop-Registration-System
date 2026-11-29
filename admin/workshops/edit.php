<?php
// admin/workshops/edit.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id < 1) {
    setFlash('error', 'Invalid workshop ID.');
    redirect(BASE_URL . '/admin/workshops/index.php');
}

$stmt = $db->prepare('SELECT * FROM workshops WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$workshop = $stmt->fetch();

if (!$workshop) {
    setFlash('error', 'Workshop not found.');
    redirect(BASE_URL . '/admin/workshops/index.php');
}

$errors   = [];
$formData = $workshop; // pre-populate

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $formData = [
        'title'         => trim($_POST['title']         ?? ''),
        'description'   => trim($_POST['description']   ?? ''),
        'workshop_date' => trim($_POST['workshop_date'] ?? ''),
        'start_time'    => trim($_POST['start_time']    ?? ''),
        'end_time'      => trim($_POST['end_time']      ?? ''),
        'location'      => trim($_POST['location']      ?? ''),
        'capacity'      => trim($_POST['capacity']      ?? ''),
    ];

    $errors = validateWorkshop($formData);

    // Capacity cannot be less than currently registered count
    if (empty($errors)) {
        $countStmt = $db->prepare(
            "SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'registered'"
        );
        $countStmt->execute([$id]);
        $regCount = (int)$countStmt->fetchColumn();

        if ((int)$formData['capacity'] < $regCount) {
            $errors[] = "Capacity cannot be reduced below the current registration count ($regCount).";
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare(
            'UPDATE workshops SET title=?, description=?, workshop_date=?, start_time=?, end_time=?,
             location=?, capacity=? WHERE id=?'
        );
        $stmt->execute([
            $formData['title'], $formData['description'],
            $formData['workshop_date'], $formData['start_time'], $formData['end_time'],
            $formData['location'], (int)$formData['capacity'], $id,
        ]);
        setFlash('success', 'Workshop updated successfully.');
        redirect(BASE_URL . '/admin/workshops/view.php?id=' . $id);
    }
}

$pageTitle = 'Edit Workshop';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Edit Workshop</div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <a href="<?= BASE_URL ?>/admin/workshops/index.php">Workshops</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Edit</span>
          </div>
          <h1>Edit Workshop</h1>
        </div>
        <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $id ?>" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i>Back
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2 align-items-start mb-3">
          <i class="bi bi-x-circle-fill mt-1"></i>
          <div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="card" style="max-width:720px;">
        <div class="card-header">
          <h5 class="card-header-title"><i class="bi bi-pencil me-2"></i>Workshop Details</h5>
        </div>
        <div class="card-body">
          <form method="POST" action="" class="needs-validation" novalidate>
            <?= csrfField() ?>

            <div class="mb-3">
              <label for="title" class="form-label">Workshop Title <span class="text-danger">*</span></label>
              <input type="text" id="title" name="title" class="form-control"
                     value="<?= e($formData['title']) ?>" required maxlength="200">
            </div>

            <div class="mb-3">
              <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
              <textarea id="description" name="description" class="form-control" rows="4" required><?= e($formData['description']) ?></textarea>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <label for="workshop_date" class="form-label">Date <span class="text-danger">*</span></label>
                <input type="date" id="workshop_date" name="workshop_date" class="form-control"
                       value="<?= e($formData['workshop_date']) ?>" required>
              </div>
              <div class="col-md-4">
                <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                <input type="time" id="start_time" name="start_time" class="form-control"
                       value="<?= e($formData['start_time']) ?>" required>
              </div>
              <div class="col-md-4">
                <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                <input type="time" id="end_time" name="end_time" class="form-control"
                       value="<?= e($formData['end_time']) ?>" required>
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-md-8">
                <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                <input type="text" id="location" name="location" class="form-control"
                       value="<?= e($formData['location']) ?>" required maxlength="200">
              </div>
              <div class="col-md-4">
                <label for="capacity" class="form-label">Max Capacity <span class="text-danger">*</span></label>
                <input type="number" id="capacity" name="capacity" class="form-control"
                       value="<?= e($formData['capacity']) ?>" required min="1" max="9999">
              </div>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>Save Changes
              </button>
              <a href="<?= BASE_URL ?>/admin/workshops/view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/validation.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

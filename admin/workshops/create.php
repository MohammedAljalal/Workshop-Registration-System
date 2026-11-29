<?php
// admin/workshops/create.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$errors   = [];
$formData = [
    'title' => '', 'description' => '',
    'workshop_date' => '', 'start_time' => '', 'end_time' => '',
    'location' => '', 'capacity' => '',
];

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

    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare(
            'INSERT INTO workshops (title, description, workshop_date, start_time, end_time, location, capacity, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $formData['title'],
            $formData['description'],
            $formData['workshop_date'],
            $formData['start_time'],
            $formData['end_time'],
            $formData['location'],
            (int)$formData['capacity'],
            userId(),
        ]);
        $newId = $db->lastInsertId();
        setFlash('success', 'Workshop "' . $formData['title'] . '" created successfully.');
        redirect(BASE_URL . '/admin/workshops/view.php?id=' . $newId);
    }
}

$pageTitle = 'Create Workshop';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Create Workshop</div>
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
            <span>Create</span>
          </div>
          <h1>Create New Workshop</h1>
        </div>
        <a href="<?= BASE_URL ?>/admin/workshops/index.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i>Back
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2 align-items-start mb-3">
          <i class="bi bi-x-circle-fill mt-1"></i>
          <div><?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="card" style="max-width:720px;">
        <div class="card-header">
          <h5 class="card-header-title"><i class="bi bi-calendar-plus me-2"></i>Workshop Details</h5>
        </div>
        <div class="card-body">
          <form method="POST" action="" class="needs-validation" novalidate>
            <?= csrfField() ?>

            <div class="mb-3">
              <label for="title" class="form-label">Workshop Title <span class="text-danger">*</span></label>
              <input type="text" id="title" name="title" class="form-control"
                     value="<?= e($formData['title']) ?>" required maxlength="200"
                     placeholder="e.g. Introduction to Python Programming">
            </div>

            <div class="mb-3">
              <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
              <textarea id="description" name="description" class="form-control" rows="4" required
                        placeholder="Describe the workshop content, objectives, and audience…"><?= e($formData['description']) ?></textarea>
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
                <div class="invalid-feedback">End time must be after start time.</div>
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-md-8">
                <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                <input type="text" id="location" name="location" class="form-control"
                       value="<?= e($formData['location']) ?>" required maxlength="200"
                       placeholder="e.g. Building A, Room 101">
              </div>
              <div class="col-md-4">
                <label for="capacity" class="form-label">Max Capacity <span class="text-danger">*</span></label>
                <input type="number" id="capacity" name="capacity" class="form-control"
                       value="<?= e($formData['capacity']) ?>" required min="1" max="9999"
                       placeholder="e.g. 30">
              </div>
            </div>

            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>Create Workshop
              </button>
              <a href="<?= BASE_URL ?>/admin/workshops/index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/validation.js"></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

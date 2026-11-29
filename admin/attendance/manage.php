<?php
// admin/attendance/manage.php – Mark attendance for a specific workshop
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/flash_messages.php';

requireAdmin();

$db         = getDB();
$workshopId = (int)($_GET['workshop_id'] ?? 0);

if ($workshopId < 1) { redirect(BASE_URL . '/admin/attendance/index.php'); }

$wsStmt = $db->prepare('SELECT * FROM workshops WHERE id = ? LIMIT 1');
$wsStmt->execute([$workshopId]);
$workshop = $wsStmt->fetch();

if (!$workshop) {
    setFlash('error', 'Workshop not found.');
    redirect(BASE_URL . '/admin/attendance/index.php');
}

// Save attendance updates or quick check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // Quick QR Check-in action
    if (($_POST['action'] ?? '') === 'quick_checkin') {
        $rawCode = trim($_POST['ticket_code'] ?? '');
        preg_match('/\d+/', $rawCode, $matches);
        $checkRegId = (int)($matches[0] ?? 0);

        if ($checkRegId > 0) {
            $check = $db->prepare(
                "SELECT r.id, u.full_name FROM registrations r 
                 JOIN users u ON u.id = r.user_id 
                 WHERE r.id = ? AND r.workshop_id = ? AND r.status = 'registered'"
            );
            $check->execute([$checkRegId, $workshopId]);
            $found = $check->fetch();

            if ($found) {
                $db->prepare(
                    "INSERT INTO attendance (registration_id, attendance_status, attendance_date) 
                     VALUES (?, 'present', CURDATE()) 
                     ON DUPLICATE KEY UPDATE attendance_status = 'present', attendance_date = CURDATE(), updated_at = NOW()"
                )->execute([$checkRegId]);

                logActivity('QUICK_CHECKIN_QR', "Checked in student {$found['full_name']} for workshop #$workshopId via QR ticket");
                setFlash('success', "Quick Check-in Success: {$found['full_name']} (ID #$checkRegId) marked Present!");
            } else {
                setFlash('error', "Check-in failed: No active registration found for Ticket #$checkRegId in this workshop.");
            }
        } else {
            setFlash('error', "Invalid ticket code. Expected format: REG-12 or ticket number.");
        }
        redirect(BASE_URL . '/admin/attendance/manage.php?workshop_id=' . $workshopId);
    }

    $attendanceData = $_POST['attendance'] ?? []; // reg_id => status

    $db->beginTransaction();
    try {
        foreach ($attendanceData as $regId => $attStatus) {
            $regId = (int)$regId;
            if (!in_array($attStatus, ['present', 'absent', 'not_marked'])) continue;

            // Check registration is active
            $check = $db->prepare("SELECT id FROM registrations WHERE id = ? AND status = 'registered' LIMIT 1");
            $check->execute([$regId]);
            if (!$check->fetch()) continue; // skip cancelled

            // Upsert attendance record
            $upsert = $db->prepare(
                "INSERT INTO attendance (registration_id, attendance_status, attendance_date)
                 VALUES (?, ?, CURDATE())
                 ON DUPLICATE KEY UPDATE attendance_status = VALUES(attendance_status),
                                         attendance_date   = VALUES(attendance_date),
                                         updated_at        = NOW()"
            );
            $upsert->execute([$regId, $attStatus]);
        }
        $db->commit();
        logActivity('ATTENDANCE_SAVED', "Updated attendance roster for workshop #$workshopId: {$workshop['title']}");
        setFlash('success', 'Attendance records saved successfully.');
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Attendance save error: ' . $e->getMessage());
        setFlash('error', 'An error occurred while saving attendance. Please try again.');
    }

    redirect(BASE_URL . '/admin/attendance/manage.php?workshop_id=' . $workshopId);
}

// Fetch registered participants with attendance status
$participants = $db->prepare(
    "SELECT r.id AS reg_id, u.full_name, u.email,
            COALESCE(a.attendance_status, 'not_marked') AS attendance_status,
            a.attendance_date, a.updated_at AS att_updated
     FROM registrations r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN attendance a ON a.registration_id = r.id
     WHERE r.workshop_id = ? AND r.status = 'registered'
     ORDER BY u.full_name ASC"
);
$participants->execute([$workshopId]);
$participants = $participants->fetchAll();

// Stats
$present   = count(array_filter($participants, fn($p) => $p['attendance_status'] === 'present'));
$absent    = count(array_filter($participants, fn($p) => $p['attendance_status'] === 'absent'));
$notMarked = count(array_filter($participants, fn($p) => $p['attendance_status'] === 'not_marked'));
$total     = count($participants);
$pct       = ($present + $absent) > 0 ? round($present / ($present + $absent) * 100) : 0;

$pageTitle = 'Manage Attendance';
include __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title">Attendance – <?= e($workshop['title']) ?></div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/admin/attendance/index.php">Attendance</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Manage</span>
          </div>
          <h1><?= e($workshop['title']) ?></h1>
          <p class="lead"><?= formatDate($workshop['workshop_date']) ?> · <?= e($workshop['location']) ?></p>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= BASE_URL ?>/admin/attendance/export.php?workshop_id=<?= $workshopId ?>" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i>Export CSV
          </a>
          <a href="<?= BASE_URL ?>/admin/attendance/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
          </a>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-blue"><i class="bi bi-people-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= $total ?></div>
              <div class="stat-label">Total Registered</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-success"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= $present ?></div>
              <div class="stat-label">Present</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-danger"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= $absent ?></div>
              <div class="stat-label">Absent</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon stat-icon-warning"><i class="bi bi-bar-chart-fill"></i></div>
            <div class="stat-info">
              <div class="stat-value"><?= $pct ?>%</div>
              <div class="stat-label">Attendance Rate</div>
            </div>
          </div>
        </div>
      </div>

      <?php if (empty($participants)): ?>
        <div class="empty-state py-5">
          <i class="bi bi-person-x empty-state-icon"></i>
          <h5>No registered participants</h5>
        </div>
      <?php else: ?>

      <!-- Quick Check-in & Bulk Actions Card -->
      <div class="card mb-3">
        <div class="card-body p-3">
          <div class="row g-3 align-items-center">
            <!-- Quick QR Code check-in form -->
            <div class="col-md-6 border-end">
              <form method="POST" action="" class="row g-2 align-items-center">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="quick_checkin">
                <div class="col-auto">
                  <label for="ticket_code" class="form-label mb-0 fw-semibold">
                    <i class="bi bi-qr-code-scan text-primary me-1"></i>Quick QR Check-in:
                  </label>
                </div>
                <div class="col">
                  <input type="text" name="ticket_code" id="ticket_code" class="form-control form-control-sm"
                         placeholder="Scan QR or enter pass ID (e.g. REG-14)" required>
                </div>
                <div class="col-auto">
                  <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-check-circle me-1"></i>Check In
                  </button>
                </div>
              </form>
            </div>

            <!-- Bulk mark actions -->
            <div class="col-md-6 d-flex gap-2 align-items-center justify-content-md-end">
              <span class="text-muted-sm fw-semibold">Mark all:</span>
              <button type="button" class="btn btn-sm btn-outline-success" id="markAllPresent">
                <i class="bi bi-check-all me-1"></i>All Present
              </button>
              <button type="button" class="btn btn-sm btn-outline-danger" id="markAllAbsent">
                <i class="bi bi-x-lg me-1"></i>All Absent
              </button>
            </div>
          </div>
        </div>
      </div>

      <form method="POST" action="">
        <?= csrfField() ?>
        <div class="table-card">
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Participant</th>
                  <th>Email</th>
                  <th>Last Updated</th>
                  <th>Attendance</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($participants as $i => $p): ?>
                <tr>
                  <td class="text-muted-sm"><?= $i + 1 ?></td>
                  <td class="fw-semibold"><?= e($p['full_name']) ?></td>
                  <td class="text-muted-sm"><?= e($p['email']) ?></td>
                  <td class="text-muted-sm">
                    <?= $p['att_updated'] ? formatDateTime($p['att_updated']) : '—' ?>
                  </td>
                  <td>
                    <div class="btn-group att-btn-group attendance-row" role="group">
                      <input type="radio" class="btn-check" name="attendance[<?= $p['reg_id'] ?>]"
                             id="p_<?= $p['reg_id'] ?>" value="present"
                             <?= $p['attendance_status'] === 'present' ? 'checked' : '' ?>>
                      <label class="btn btn-sm btn-outline-success" for="p_<?= $p['reg_id'] ?>">
                        <i class="bi bi-check-lg"></i> Present
                      </label>

                      <input type="radio" class="btn-check" name="attendance[<?= $p['reg_id'] ?>]"
                             id="a_<?= $p['reg_id'] ?>" value="absent"
                             <?= $p['attendance_status'] === 'absent' ? 'checked' : '' ?>>
                      <label class="btn btn-sm btn-outline-danger" for="a_<?= $p['reg_id'] ?>">
                        <i class="bi bi-x-lg"></i> Absent
                      </label>

                      <input type="radio" class="btn-check" name="attendance[<?= $p['reg_id'] ?>]"
                             id="nm_<?= $p['reg_id'] ?>" value="not_marked"
                             <?= $p['attendance_status'] === 'not_marked' ? 'checked' : '' ?>>
                      <label class="btn btn-sm btn-outline-secondary" for="nm_<?= $p['reg_id'] ?>">
                        <i class="bi bi-dash"></i> Not Marked
                      </label>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save me-1"></i>Save Attendance
            </button>
          </div>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  document.getElementById('markAllPresent')?.addEventListener('click', function () {
    document.querySelectorAll('[id^="p_"]').forEach(r => r.checked = true);
  });
  document.getElementById('markAllAbsent')?.addEventListener('click', function () {
    document.querySelectorAll('[id^="a_"]').forEach(r => r.checked = true);
  });
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

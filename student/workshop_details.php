<?php
// student/workshop_details.php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash_messages.php';
require_once __DIR__ . '/../includes/mailer.php';

requireStudent();

$db  = getDB();
$uid = userId();
$id  = (int)($_GET['id'] ?? 0);

if ($id < 1) { redirect(BASE_URL . '/student/workshops.php'); }

$stmt = $db->prepare(
    "SELECT w.*, u.full_name AS created_by_name,
            COUNT(r.id) AS registered_count
     FROM workshops w
     LEFT JOIN users u ON u.id = w.created_by
     LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
     WHERE w.id = ?
     GROUP BY w.id"
);
$stmt->execute([$id]);
$workshop = $stmt->fetch();

if (!$workshop) {
    setFlash('error', 'Workshop not found.');
    redirect(BASE_URL . '/student/workshops.php');
}

// Check student's existing registration
$myRegStmt = $db->prepare(
    'SELECT id, status FROM registrations WHERE user_id = ? AND workshop_id = ? ORDER BY registered_at DESC LIMIT 1'
);
$myRegStmt->execute([$uid, $id]);
$myReg = $myRegStmt->fetch();

$avail   = availableSeats($workshop['capacity'], $workshop['registered_count']);
$started = workshopHasStarted($workshop['workshop_date'], $workshop['start_time']);

// Process registration or waitlist actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCsrf();

    $action = $_POST['action'];

    if ($action === 'register') {
        // Server-side re-validation
        if ($started) {
            setFlash('error', 'This workshop has already started or ended.');
        } elseif ($myReg && $myReg['status'] === 'registered') {
            setFlash('warning', 'You are already registered for this workshop.');
        } else {
            // Use transaction + SELECT FOR UPDATE to prevent race condition
            $db->beginTransaction();
            try {
                // Lock and re-count
                $lockStmt = $db->prepare(
                    "SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'registered' FOR UPDATE"
                );
                $lockStmt->execute([$id]);
                $currentCount = (int)$lockStmt->fetchColumn();

                $cap = (int)$workshop['capacity'];

                if ($currentCount >= $cap) {
                    $db->rollBack();
                    setFlash('error', 'Sorry, this workshop is now full.');
                } else {
                    // Check for existing cancelled reg to reactivate
                    if ($myReg && $myReg['status'] === 'cancelled') {
                        $db->prepare(
                            "UPDATE registrations SET status = 'registered', updated_at = NOW() WHERE id = ?"
                        )->execute([$myReg['id']]);
                    } else {
                        $db->prepare(
                            "INSERT INTO registrations (user_id, workshop_id, status) VALUES (?, ?, 'registered')"
                        )->execute([$uid, $id]);
                    }
                    $db->commit();
                    logActivity('REGISTER_WORKSHOP', "Student #$uid registered for workshop #$id ({$workshop['title']})");
                    notifyRegistrationConfirmed($uid, userEmail(), userName(), $workshop);
                    setFlash('success', 'You have successfully registered for "' . $workshop['title'] . '".');
                }
            } catch (Exception $e) {
                $db->rollBack();
                error_log('Registration error: ' . $e->getMessage());
                setFlash('error', 'Registration failed. Please try again.');
            }
        }
    } elseif ($action === 'waitlist') {
        if ($started) {
            setFlash('error', 'Cannot join waiting list: This workshop has already started or concluded.');
        } elseif ($myReg && in_array($myReg['status'], ['registered', 'waitlist'])) {
            setFlash('warning', 'You already have an active registration or waiting list entry.');
        } else {
            if ($myReg && $myReg['status'] === 'cancelled') {
                $db->prepare("UPDATE registrations SET status = 'waitlist', updated_at = NOW() WHERE id = ?")->execute([$myReg['id']]);
            } else {
                $db->prepare("INSERT INTO registrations (user_id, workshop_id, status) VALUES (?, ?, 'waitlist')")->execute([$uid, $id]);
            }
            logActivity('JOIN_WAITLIST', "Student #$uid joined waiting list for workshop #$id ({$workshop['title']})");
            notifyWaitlistJoined($uid, userEmail(), userName(), $workshop);
            setFlash('success', 'You have been added to the waiting list! If another student cancels, you will be automatically enrolled.');
        }
    } elseif ($action === 'submit_review') {
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $comment = trim($_POST['comment'] ?? '');

        // Verify eligibility: student must have attended
        $checkAtt = $db->prepare(
            "SELECT a.id FROM attendance a 
             JOIN registrations r ON r.id = a.registration_id 
             WHERE r.workshop_id = ? AND r.user_id = ? AND a.attendance_status = 'present' 
             LIMIT 1"
        );
        $checkAtt->execute([$id, $uid]);
        if ($checkAtt->fetch()) {
            $db->prepare(
                "INSERT INTO workshop_reviews (workshop_id, user_id, rating, comment) 
                 VALUES (?, ?, ?, ?) 
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()"
            )->execute([$id, $uid, $rating, $comment]);
            logActivity('SUBMIT_REVIEW', "Student #$uid reviewed workshop #$id ($rating stars)");
            setFlash('success', 'Thank you! Your feedback and rating have been recorded.');
        } else {
            setFlash('error', 'Reviews are only available to students who officially attended this session.');
        }
    } elseif ($action === 'cancel') {
        if (!$myReg || $myReg['status'] !== 'registered') {
            setFlash('error', 'You do not have an active registration to cancel.');
        } else {
            $db->prepare(
                "UPDATE registrations SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND user_id = ?"
            )->execute([$myReg['id'], $uid]);
            
            logActivity('CANCEL_REGISTRATION', "Student #$uid cancelled registration for workshop #$id ({$workshop['title']})");
            notifyRegistrationCancelled($uid, userEmail(), userName(), $workshop);

            // Promote waitlisted student if any
            $promoted = promoteWaitlistStudent($id);
            $msg = 'Your registration has been cancelled. The seat has been released.';
            if ($promoted) {
                $msg .= ' A waiting student (' . $promoted . ') was automatically enrolled in your place.';
            }
            setFlash('success', $msg);
        }
    }

    redirect(BASE_URL . '/student/workshop_details.php?id=' . $id);
}

// Refresh after potential changes
$myRegStmt->execute([$uid, $id]);
$myReg = $myRegStmt->fetch();

// Also check attendance if registered
$myAttendance = null;
if ($myReg) {
    $attStmt = $db->prepare(
        'SELECT a.attendance_status FROM attendance a WHERE a.registration_id = ? LIMIT 1'
    );
    $attStmt->execute([$myReg['id']]);
    $myAttendance = $attStmt->fetchColumn();
}

// Fetch workshop reviews & average rating
$revStmt = $db->prepare(
    "SELECT r.*, u.full_name
     FROM workshop_reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.workshop_id = ?
     ORDER BY r.created_at DESC"
);
$revStmt->execute([$id]);
$reviews = $revStmt->fetchAll();

$avgRating = 0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

// Check existing user review
$myReviewStmt = $db->prepare('SELECT * FROM workshop_reviews WHERE workshop_id = ? AND user_id = ? LIMIT 1');
$myReviewStmt->execute([$id, $uid]);
$myReview = $myReviewStmt->fetch();

$pageTitle = e($workshop['title']);
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/student.css">

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/student_sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <div class="app-content">
    <div class="topbar">
      <button class="topbar-toggle"><i class="bi bi-list"></i></button>
      <div class="topbar-title"><?= e($workshop['title']) ?></div>
    </div>

    <div class="page-body">
      <?= renderFlash() ?>

      <div class="page-header">
        <div class="page-header-left">
          <div class="page-breadcrumb">
            <a href="<?= BASE_URL ?>/student/workshops.php">Workshops</a>
            <i class="bi bi-chevron-right" style="font-size:.65rem;"></i>
            <span>Details</span>
          </div>
          <h1><?= e($workshop['title']) ?></h1>
        </div>
        <a href="<?= BASE_URL ?>/student/workshops.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i>Back
        </a>
      </div>

      <div class="row g-3">
        <!-- Workshop Details -->
        <div class="col-lg-8">
          <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-header-title mb-0"><i class="bi bi-info-circle me-2"></i>About This Workshop</h5>
              <div class="d-flex align-items-center gap-2">
                <?php if ($avgRating > 0): ?>
                  <span class="badge bg-light text-dark border d-flex align-items-center gap-1">
                    <?= renderStarRating($avgRating) ?>
                    <strong><?= $avgRating ?></strong> <span class="text-muted">(<?= count($reviews) ?>)</span>
                  </span>
                <?php endif; ?>
                <?= workshopStatusBadge($workshop['workshop_date'], $workshop['start_time'], $workshop['capacity'], $workshop['registered_count']) ?>
              </div>
            </div>
            <div class="card-body">
              <p style="color:var(--color-text); line-height:1.7;"><?= nl2br(e($workshop['description'])) ?></p>

              <hr class="my-3">

              <div class="row g-3">
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-calendar3 me-1"></i>Date</div>
                  <div class="fw-semibold"><?= formatDate($workshop['workshop_date']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-clock me-1"></i>Time</div>
                  <div class="fw-semibold"><?= formatTime($workshop['start_time']) ?> – <?= formatTime($workshop['end_time']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-geo-alt me-1"></i>Location</div>
                  <div class="fw-semibold"><?= e($workshop['location']) ?></div>
                </div>
                <div class="col-sm-6">
                  <div class="text-muted-sm mb-1"><i class="bi bi-person me-1"></i>Instructor</div>
                  <div class="fw-semibold"><?= e($workshop['created_by_name'] ?? 'Administration') ?></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Reviews Section -->
          <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-header-title mb-0"><i class="bi bi-chat-heart me-2"></i>Participant Reviews &amp; Ratings</h5>
              <?php if ($avgRating > 0): ?>
                <span class="text-warning"><?= renderStarRating($avgRating) ?> <strong><?= $avgRating ?></strong>/5.0</span>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <?php if ($myAttendance === 'present'): ?>
                <div class="bg-light p-3 rounded-3 mb-4 border">
                  <h6 class="fw-bold mb-2">
                    <i class="bi bi-pencil-square text-primary me-1"></i><?= $myReview ? 'Update Your Feedback' : 'Rate & Review This Workshop' ?>
                  </h6>
                  <form method="POST" action="">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="submit_review">
                    <div class="mb-2">
                      <label for="rating" class="form-label text-muted-sm mb-1 fw-semibold">Your Rating:</label>
                      <select name="rating" id="rating" class="form-select form-select-sm" style="max-width:200px;">
                        <option value="5" <?= ($myReview['rating'] ?? 5) == 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ 5 - Excellent</option>
                        <option value="4" <?= ($myReview['rating'] ?? 5) == 4 ? 'selected' : '' ?>>⭐⭐⭐⭐ 4 - Very Good</option>
                        <option value="3" <?= ($myReview['rating'] ?? 5) == 3 ? 'selected' : '' ?>>⭐⭐⭐ 3 - Good</option>
                        <option value="2" <?= ($myReview['rating'] ?? 5) == 2 ? 'selected' : '' ?>>⭐⭐ 2 - Fair</option>
                        <option value="1" <?= ($myReview['rating'] ?? 5) == 1 ? 'selected' : '' ?>>⭐ 1 - Poor</option>
                      </select>
                    </div>
                    <div class="mb-2">
                      <textarea name="comment" class="form-control form-control-sm" rows="2" placeholder="Write your thoughts and feedback about this workshop..."><?= e($myReview['comment'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">
                      <i class="bi bi-send me-1"></i><?= $myReview ? 'Update Review' : 'Submit Review' ?>
                    </button>
                  </form>
                </div>
              <?php endif; ?>

              <?php if (empty($reviews)): ?>
                <div class="text-center py-4 text-muted-sm">
                  <i class="bi bi-chat-square-dots fs-2 d-block mb-1 text-muted"></i>
                  No student reviews yet for this workshop.
                </div>
              <?php else: ?>
                <div class="d-flex flex-column gap-3">
                  <?php foreach ($reviews as $rev): ?>
                    <div class="p-3 border rounded-3 bg-white">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold text-dark"><?= e($rev['full_name']) ?></span>
                        <span class="text-muted-sm"><?= formatDate($rev['created_at']) ?></span>
                      </div>
                      <div class="mb-2"><?= renderStarRating((float)$rev['rating']) ?></div>
                      <?php if (!empty($rev['comment'])): ?>
                        <p class="text-muted-sm mb-0"><?= nl2br(e($rev['comment'])) ?></p>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Registration Sidebar -->
        <div class="col-lg-4">
          <!-- Capacity Card -->
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-people me-2"></i>Availability</h5>
            </div>
            <div class="card-body">
              <?php
                $avail = availableSeats($workshop['capacity'], $workshop['registered_count']);
                $pct   = $workshop['capacity'] > 0 ? round($workshop['registered_count'] / $workshop['capacity'] * 100) : 0;
              ?>
              <div class="d-flex justify-content-between text-muted-sm mb-1">
                <span>Registered</span>
                <span><?= $workshop['registered_count'] ?> / <?= $workshop['capacity'] ?></span>
              </div>
              <div class="capacity-bar mb-2">
                <div class="capacity-fill <?= $pct >= 100 ? 'capacity-fill-full' : ($pct >= 75 ? 'capacity-fill-mid' : 'capacity-fill-ok') ?>"
                     style="width:<?= min(100,$pct) ?>%"></div>
              </div>
              <div class="text-center">
                <?php if ($avail === 0): ?>
                  <span class="badge bg-danger px-3 py-2">No seats available</span>
                <?php elseif ($avail <= 5): ?>
                  <span class="badge bg-warning text-dark px-3 py-2"><?= $avail ?> seat<?= $avail !== 1 ? 's' : '' ?> remaining</span>
                <?php else: ?>
                  <span class="badge bg-success px-3 py-2"><?= $avail ?> seats available</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Action Card -->
          <div class="card mb-3">
            <div class="card-header">
              <h5 class="card-header-title"><i class="bi bi-bookmark me-2"></i>Your Registration</h5>
            </div>
            <div class="card-body">
              <?php if ($myReg && $myReg['status'] === 'registered'): ?>
                <!-- Already registered -->
                <div class="alert alert-success d-flex gap-2 align-items-center mb-3">
                  <i class="bi bi-check-circle-fill"></i>
                  <span>You are registered!</span>
                </div>

                <?php if ($myAttendance): ?>
                  <div class="mb-3">
                    <div class="text-muted-sm mb-1">Attendance Status</div>
                    <?= attendanceStatusBadge($myAttendance) ?>
                    <?php if ($myAttendance === 'present'): ?>
                      <div class="mt-2">
                        <a href="<?= BASE_URL ?>/student/certificate.php?id=<?= $myReg['id'] ?>" target="_blank" class="btn btn-sm btn-success w-100">
                          <i class="bi bi-award-fill me-1"></i>View Official Certificate
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>

                <!-- Integration buttons -->
                <?php
                  $calTitle = urlencode($workshop['title']);
                  $calStart = date('Ymd\THis', strtotime($workshop['workshop_date'] . ' ' . $workshop['start_time']));
                  $calEnd   = date('Ymd\THis', strtotime($workshop['workshop_date'] . ' ' . $workshop['end_time']));
                  $calLoc   = urlencode($workshop['location']);
                  $gCalUrl  = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$calTitle}&dates={$calStart}/{$calEnd}&location={$calLoc}";
                ?>
                <div class="d-flex flex-column gap-2 mb-3">
                  <a href="<?= BASE_URL ?>/student/ticket.php?id=<?= $myReg['id'] ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-qr-code me-1"></i>View Admission Pass (QR Ticket)
                  </a>
                  <div class="d-flex gap-2">
                    <a href="<?= $gCalUrl ?>" target="_blank" class="btn btn-outline-secondary btn-sm flex-fill">
                      <i class="bi bi-calendar-plus me-1"></i>Google Cal
                    </a>
                    <a href="<?= BASE_URL ?>/student/download_ics.php?id=<?= $workshop['id'] ?>" class="btn btn-outline-secondary btn-sm flex-fill" title="Download for Outlook / Apple Calendar">
                      <i class="bi bi-calendar-event me-1"></i>.ICS File
                    </a>
                  </div>
                </div>

                <?php if (!$started): ?>
                <form method="POST" action="">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="cancel">
                  <button type="submit" class="btn btn-outline-danger w-100"
                          data-confirm="Cancel your registration? Your seat will be released.">
                    <i class="bi bi-x-circle me-1"></i>Cancel Registration
                  </button>
                </form>
                <?php else: ?>
                  <p class="text-muted-sm">The workshop has started — registration can no longer be modified.</p>
                <?php endif; ?>

              <?php elseif ($myReg && $myReg['status'] === 'waitlist'): ?>
                <!-- On Waiting List -->
                <div class="alert alert-warning d-flex gap-2 align-items-center mb-3">
                  <i class="bi bi-hourglass-split fs-4"></i>
                  <div>
                    <strong>You are on the Waiting List!</strong>
                    <div class="small">If an enrolled student cancels their registration, your seat will be automatically confirmed.</div>
                  </div>
                </div>

                <form method="POST" action="">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="cancel">
                  <button type="submit" class="btn btn-outline-secondary btn-sm w-100" data-confirm="Leave the waiting list?">
                    Leave Waiting List
                  </button>
                </form>

              <?php elseif ($myReg && $myReg['status'] === 'cancelled'): ?>
                <!-- Previously cancelled -->
                <div class="alert alert-warning d-flex gap-2 align-items-center mb-3">
                  <i class="bi bi-info-circle-fill"></i>
                  <span>Your previous registration was cancelled.</span>
                </div>

                <?php if (!$started && $avail > 0): ?>
                <form method="POST" action="">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="register">
                  <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-person-plus me-1"></i>Register Again
                  </button>
                </form>
                <?php elseif ($started): ?>
                  <p class="text-muted-sm">This workshop has already started.</p>
                <?php else: ?>
                  <p class="text-muted-sm mb-2">This workshop is full.</p>
                  <form method="POST" action="">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="waitlist">
                    <button type="submit" class="btn btn-warning w-100">
                      <i class="bi bi-hourglass-split me-1"></i>Join Waiting List
                    </button>
                  </form>
                <?php endif; ?>

              <?php else: ?>
                <!-- Not registered -->
                <?php if ($started): ?>
                  <div class="alert alert-secondary d-flex gap-2 align-items-center">
                    <i class="bi bi-clock-history"></i>
                    <span>Registration closed — this workshop has already started.</span>
                  </div>
                <?php elseif ($avail === 0): ?>
                  <div class="alert alert-danger d-flex gap-2 align-items-center mb-3">
                    <i class="bi bi-exclamation-circle"></i>
                    <span>This workshop is fully booked.</span>
                  </div>
                  <form method="POST" action="">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="waitlist">
                    <button type="submit" class="btn btn-warning w-100 py-2">
                      <i class="bi bi-hourglass-split me-1"></i>Join Waiting List
                    </button>
                  </form>
                  <p class="text-muted-sm text-center mt-2 small">
                    Get automatically enrolled if another student cancels.
                  </p>
                <?php else: ?>
                <form method="POST" action="">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="register">
                  <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-person-plus me-1"></i>Register for This Workshop
                  </button>
                </form>
                <p class="text-muted-sm text-center mt-2">
                  <i class="bi bi-info-circle me-1"></i>Free of charge · <?= $avail ?> seat<?= $avail !== 1 ? 's' : '' ?> left
                </p>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

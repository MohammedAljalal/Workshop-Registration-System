<?php
// Common helper functions

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/flash_messages.php';

// Escape HTML output for safety
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Simple redirect helper
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// Format date for display
function formatDate(?string $date): string
{
    if (!$date) return '—';
    return date(DATE_FORMAT, strtotime($date));
}

// Format date with time
function formatDateTime(?string $dt): string
{
    if (!$dt) return '—';
    return date(DATETIME_FORMAT, strtotime($dt));
}

// Format time only
function formatTime(?string $time): string
{
    if (!$time) return '—';
    return date(TIME_FORMAT, strtotime($time));
}

// Check if workshop date/time is in the past
function workshopHasStarted(string $date, string $startTime): bool
{
    $workshopStart = strtotime($date . ' ' . $startTime);
    return time() >= $workshopStart;
}

// Calculate remaining seats
function availableSeats(int $capacity, int $registeredCount): int
{
    return max(0, $capacity - $registeredCount);
}

// Badge indicating workshop availability status
function workshopStatusBadge(string $date, string $startTime, int $capacity, int $registered): string
{
    if (workshopHasStarted($date, $startTime)) {
        return '<span class="badge bg-secondary">Ended</span>';
    }
    $remaining = availableSeats($capacity, $registered);
    if ($remaining === 0) {
        return '<span class="badge bg-danger">Full</span>';
    }
    if ($remaining <= 5) {
        return '<span class="badge bg-warning text-dark">Almost Full</span>';
    }
    return '<span class="badge bg-success">Available</span>';
}

// Badge for registration status
function registrationStatusBadge(string $status): string
{
    return match($status) {
        'registered' => '<span class="badge bg-success">Registered</span>',
        'cancelled'  => '<span class="badge bg-danger">Cancelled</span>',
        'waitlist'   => '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Waitlist</span>',
        default      => '<span class="badge bg-secondary">' . e(ucfirst($status)) . '</span>',
    };
}

// Badge for attendance status
function attendanceStatusBadge(?string $status): string
{
    return match($status) {
        'present'    => '<span class="badge bg-success">Present</span>',
        'absent'     => '<span class="badge bg-danger">Absent</span>',
        'not_marked' => '<span class="badge bg-secondary">Not Marked</span>',
        null, ''     => '<span class="badge bg-light text-dark border">Not Marked</span>',
        default      => '<span class="badge bg-secondary">' . e(ucfirst($status)) . '</span>',
    };
}

// Render pagination links
function renderPagination(int $currentPage, int $totalPages, string $baseUrl): string
{
    if ($totalPages <= 1) return '';

    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center mb-0">';

    // Previous link
    $prevDisabled = $currentPage <= 1 ? 'disabled' : '';
    $prevPage     = max(1, $currentPage - 1);
    $html .= "<li class=\"page-item {$prevDisabled}\">
        <a class=\"page-link\" href=\"{$baseUrl}&page={$prevPage}\" aria-label=\"Previous\">
            <i class=\"bi bi-chevron-left\"></i>
        </a></li>";

    // Numbered pages
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        $active = ($i === $currentPage) ? 'active' : '';
        $html .= "<li class=\"page-item {$active}\">
            <a class=\"page-link\" href=\"{$baseUrl}&page={$i}\">{$i}</a></li>";
    }

    // Next link
    $nextDisabled = $currentPage >= $totalPages ? 'disabled' : '';
    $nextPage     = min($totalPages, $currentPage + 1);
    $html .= "<li class=\"page-item {$nextDisabled}\">
        <a class=\"page-link\" href=\"{$baseUrl}&page={$nextPage}\" aria-label=\"Next\">
            <i class=\"bi bi-chevron-right\"></i>
        </a></li>";

    $html .= '</ul></nav>';
    return $html;
}

// Truncate text to a given length
function truncate(string $str, int $length = 80): string
{
    return mb_strlen($str) > $length
        ? mb_substr($str, 0, $length) . '…'
        : $str;
}

// Log admin/user action to activity table
function logActivity(string $action, ?string $details = null): void
{
    try {
        $db = getDB();
        $uid = userId() ?? 1;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $db->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
        $stmt->execute([$uid, $action, $details, $ip]);
    } catch (Exception $e) {
        error_log('Activity log error: ' . $e->getMessage());
    }
}

// Fetch existing certificate code or generate a new one for attendees
function getOrCreateCertificate(int $registrationId): ?string
{
    try {
        $db = getDB();
        $stmt = $db->prepare('SELECT certificate_code FROM certificates WHERE registration_id = ? LIMIT 1');
        $stmt->execute([$registrationId]);
        $code = $stmt->fetchColumn();
        if ($code) return $code;

        // Student must be marked present to receive certificate
        $check = $db->prepare(
            "SELECT r.id, r.user_id, r.workshop_id 
             FROM registrations r
             JOIN attendance a ON a.registration_id = r.id
             WHERE r.id = ? AND r.status = 'registered' AND a.attendance_status = 'present'
             LIMIT 1"
        );
        $check->execute([$registrationId]);
        $reg = $check->fetch();
        if (!$reg) return null;

        // Create new unique certificate code
        $code = sprintf('CERT-%s-W%d-U%d-%s', date('Y'), $reg['workshop_id'], $reg['user_id'], strtoupper(substr(md5(uniqid('', true)), 0, 4)));
        $insert = $db->prepare('INSERT INTO certificates (registration_id, certificate_code) VALUES (?, ?)');
        $insert->execute([$registrationId, $code]);
        return $code;
    } catch (Exception $e) {
        error_log('Certificate error: ' . $e->getMessage());
        return null;
    }
}

// Render star icons for review ratings
function renderStarRating(float $rating): string
{
    $fullStars  = floor($rating);
    $halfStar   = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

    $html = '<span class="text-warning">';
    for ($i = 0; $i < $fullStars; $i++)  $html .= '<i class="bi bi-star-fill"></i> ';
    if ($halfStar)                       $html .= '<i class="bi bi-star-half"></i> ';
    for ($i = 0; $i < $emptyStars; $i++) $html .= '<i class="bi bi-star"></i> ';
    $html .= '</span>';
    return $html;
}

// Promote first waiting student if a seat opens up
function promoteWaitlistStudent(int $workshopId): ?string
{
    try {
        $db = getDB();
        $wsStmt = $db->prepare('SELECT id, title, capacity, workshop_date, start_time, end_time, location FROM workshops WHERE id = ?');
        $wsStmt->execute([$workshopId]);
        $workshop = $wsStmt->fetch();
        if (!$workshop) return null;
        $cap = (int)$workshop['capacity'];

        $countStmt = $db->prepare("SELECT COUNT(*) FROM registrations WHERE workshop_id = ? AND status = 'registered'");
        $countStmt->execute([$workshopId]);
        $currentCount = (int)$countStmt->fetchColumn();

        if ($currentCount >= $cap) return null;

        $waitStmt = $db->prepare(
            "SELECT r.id, u.id AS user_id, u.full_name, u.email 
             FROM registrations r 
             JOIN users u ON u.id = r.user_id 
             WHERE r.workshop_id = ? AND r.status = 'waitlist' 
             ORDER BY r.registered_at ASC 
             LIMIT 1"
        );
        $waitStmt->execute([$workshopId]);
        $next = $waitStmt->fetch();

        if ($next) {
            $db->prepare("UPDATE registrations SET status = 'registered', updated_at = NOW() WHERE id = ?")->execute([$next['id']]);
            logActivity('WAITLIST_PROMOTED', "Auto-promoted student {$next['full_name']} from waitlist for workshop #$workshopId");
            
            // Notify promoted student
            require_once __DIR__ . '/mailer.php';
            notifyWaitlistPromoted((int)$next['user_id'], $next['email'], $next['full_name'], $workshop);

            return $next['full_name'];
        }
        return null;
    } catch (Exception $e) {
        error_log('Waitlist promotion error: ' . $e->getMessage());
        return null;
    }
}

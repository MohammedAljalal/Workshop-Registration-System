<?php
// Export workshops to CSV
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$db = getDB();

logActivity('EXPORT_WORKSHOPS_CSV', 'Exported workshop list to CSV');

$stmt = $db->query(
    "SELECT w.id, w.title, w.workshop_date, w.start_time, w.end_time, w.location, w.capacity,
            u.full_name AS created_by_name,
            COUNT(r.id) AS registered_count
     FROM workshops w
     LEFT JOIN users u ON u.id = w.created_by
     LEFT JOIN registrations r ON r.workshop_id = w.id AND r.status = 'registered'
     GROUP BY w.id
     ORDER BY w.workshop_date DESC"
);
$rows = $stmt->fetchAll();

$filename = 'workshops_export_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
// UTF-8 BOM for Microsoft Excel Arabic support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['ID', 'Workshop Title', 'Date', 'Start Time', 'End Time', 'Location', 'Capacity', 'Enrolled', 'Available Seats', 'Author']);

foreach ($rows as $r) {
    fputcsv($output, [
        $r['id'],
        $r['title'],
        $r['workshop_date'],
        $r['start_time'],
        $r['end_time'],
        $r['location'],
        $r['capacity'],
        $r['registered_count'],
        max(0, $r['capacity'] - $r['registered_count']),
        $r['created_by_name']
    ]);
}

fclose($output);
exit;

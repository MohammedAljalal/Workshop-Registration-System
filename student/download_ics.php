<?php
// Download workshop event as .ics calendar file
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = getDB();
$workshopId = (int)($_GET['id'] ?? 0);
$regId      = (int)($_GET['reg_id'] ?? 0);

if ($workshopId < 1 && $regId > 0) {
    $stmt = $db->prepare('SELECT workshop_id FROM registrations WHERE id = ?');
    $stmt->execute([$regId]);
    $workshopId = (int)$stmt->fetchColumn();
}

if ($workshopId < 1) {
    header('Location: ' . BASE_URL . '/student/workshops.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM workshops WHERE id = ? LIMIT 1');
$stmt->execute([$workshopId]);
$ws = $stmt->fetch();

if (!$ws) {
    header('HTTP/1.0 404 Not Found');
    echo 'Workshop not found.';
    exit;
}

// Format start and end date-times in iCalendar UTC/Local format: YYYYMMDDTHHMMSS
$dtStart = date('Ymd\THis', strtotime($ws['workshop_date'] . ' ' . $ws['start_time']));
$dtEnd   = date('Ymd\THis', strtotime($ws['workshop_date'] . ' ' . $ws['end_time']));
$dtStamp = gmdate('Ymd\THis\Z');

$uid = 'workshop-' . $ws['id'] . '-' . md5($ws['title']) . '@workshop.local';

// Clean summary and description for iCal formatting
$summary     = str_replace(["\r", "\n"], ' ', $ws['title']);
$description = str_replace(["\r\n", "\r", "\n"], "\\n", $ws['description']);
$location    = str_replace(["\r", "\n"], ' ', $ws['location']);

$ics = "BEGIN:VCALENDAR\r\n" .
       "VERSION:2.0\r\n" .
       "PRODID:-//University of Tabuk//Workshop Registration System//EN\r\n" .
       "CALSCALE:GREGORIAN\r\n" .
       "METHOD:PUBLISH\r\n" .
       "BEGIN:VEVENT\r\n" .
       "UID:" . $uid . "\r\n" .
       "DTSTAMP:" . $dtStamp . "\r\n" .
       "DTSTART:" . $dtStart . "\r\n" .
       "DTEND:" . $dtEnd . "\r\n" .
       "SUMMARY:" . $summary . "\r\n" .
       "DESCRIPTION:" . $description . "\r\n" .
       "LOCATION:" . $location . "\r\n" .
       "STATUS:CONFIRMED\r\n" .
       "END:VEVENT\r\n" .
       "END:VCALENDAR\r\n";

$safeTitle = preg_replace('/[^A-Za-z0-9_-]/', '_', substr($ws['title'], 0, 30));
$filename  = 'workshop-' . $ws['id'] . '-' . $safeTitle . '.ics';

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($ics));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $ics;
exit;

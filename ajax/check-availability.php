<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verify_csrf();

$room_id   = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
$check_in  = trim($_POST['check_in'] ?? '');
$check_out = trim($_POST['check_out'] ?? '');

if (!$room_id || !$check_in || !$check_out) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

// Validate dates
$today = new DateTime('today');
$in    = DateTime::createFromFormat('Y-m-d', $check_in);
$out   = DateTime::createFromFormat('Y-m-d', $check_out);

if (!$in || !$out || $in < $today || $out <= $in) {
    echo json_encode(['available' => false, 'error' => 'Invalid dates']);
    exit;
}

$pdo = get_pdo();

// Check room exists and is available
$stmt = $pdo->prepare("SELECT id FROM rooms WHERE id = ? AND status = 'available'");
$stmt->execute([$room_id]);
if (!$stmt->fetch()) {
    echo json_encode(['available' => false]);
    exit;
}

// Overlap check: existing booking overlaps if its check_in < requested check_out AND its check_out > requested check_in
$stmt = $pdo->prepare(
    "SELECT id FROM bookings
     WHERE room_id = ?
       AND status NOT IN ('cancelled', 'completed')
       AND check_in  < ?
       AND check_out > ?"
);
$stmt->execute([$room_id, $check_out, $check_in]);
$conflict = $stmt->fetch();

echo json_encode(['available' => !$conflict]);

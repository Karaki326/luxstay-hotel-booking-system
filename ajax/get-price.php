<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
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

$in  = DateTime::createFromFormat('Y-m-d', $check_in);
$out = DateTime::createFromFormat('Y-m-d', $check_out);

if (!$in || !$out || $out <= $in) {
    echo json_encode(['error' => 'Invalid dates']);
    exit;
}

$nights = (int) $in->diff($out)->days;

$pdo  = get_pdo();
$stmt = $pdo->prepare("SELECT price_per_night FROM rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    echo json_encode(['error' => 'Room not found']);
    exit;
}

$total = $nights * $room['price_per_night'];

echo json_encode([
    'nights'          => $nights,
    'price_per_night' => number_format($room['price_per_night'], 2),
    'total'           => number_format($total, 2),
]);

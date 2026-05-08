<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verify_csrf();

$notification_id = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'notif_id', FILTER_VALIDATE_INT);

if (!$notification_id) {
    echo json_encode(['error' => 'Invalid notification ID']);
    exit;
}

$pdo = get_pdo();
$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->execute([$notification_id, $_SESSION['user_id']]);

echo json_encode([
    'success'  => true,
    'affected' => $stmt->rowCount(),
]);

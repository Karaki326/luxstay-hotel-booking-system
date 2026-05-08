<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Delete Room — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo     = get_pdo();
$room_id = filter_input(INPUT_GET,  'id',      FILTER_VALIDATE_INT)
         ?: filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);

if (!$room_id) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid room.'];
    header('Location: ' . BASE_URL . '/admin/rooms.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Room not found.'];
    header('Location: ' . BASE_URL . '/admin/rooms.php');
    exit;
}

// Check for active bookings
$active = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status NOT IN ('cancelled','completed')"
);
$active->execute([$room_id]);
$active_count = (int)$active->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($active_count > 0) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => "Cannot delete Room {$room['room_number']}: it has {$active_count} active booking(s)."];
        header('Location: ' . BASE_URL . '/admin/rooms.php');
        exit;
    }

    // Delete in correct order to respect FK constraints
    // 1. Get all booking IDs for this room
    $bookingIds = $pdo->prepare("SELECT id FROM bookings WHERE room_id = ?");
    $bookingIds->execute([$room_id]);
    $ids = $bookingIds->fetchAll(\PDO::FETCH_COLUMN);

    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        // 2. Delete payments linked to those bookings
        $pdo->prepare("DELETE FROM payments WHERE booking_id IN ($placeholders)")->execute($ids);
        // 3. Delete notifications (none linked to bookings directly, skip)
        // 4. Delete reviews linked to those bookings
        $pdo->prepare("DELETE FROM reviews WHERE booking_id IN ($placeholders)")->execute($ids);
        // 5. Delete the bookings
        $pdo->prepare("DELETE FROM bookings WHERE room_id = ?")->execute([$room_id]);
    }

    // 6. Delete remaining reviews and room images
    $pdo->prepare("DELETE FROM reviews     WHERE room_id = ?")->execute([$room_id]);
    $pdo->prepare("DELETE FROM room_images WHERE room_id = ?")->execute([$room_id]);

    // 7. Delete image file from disk
    if (!empty($room['image']) && file_exists(UPLOAD_PATH . $room['image'])) {
        @unlink(UPLOAD_PATH . $room['image']);
    }

    $pdo->prepare("DELETE FROM rooms WHERE id = ?")->execute([$room_id]);

    $_SESSION['flash'] = ['type' => 'success', 'message' => "Room {$room['room_number']} deleted successfully."];
    header('Location: ' . BASE_URL . '/admin/rooms.php');
    exit;
}

// GET — confirmation page
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow border-danger text-center">
                <div class="card-body p-5">
                    <i class="bi bi-trash-fill text-danger" style="font-size:3.5rem;"></i>
                    <h3 class="mt-3 mb-2">Delete Room?</h3>
                    <p class="text-muted mb-1">
                        Room <strong><?= htmlspecialchars($room['room_number']) ?></strong>
                        &mdash; <?= ucfirst($room['type']) ?>
                    </p>
                    <p class="text-muted mb-4">
                        $<?= number_format($room['price_per_night'], 2) ?>/night &bull; Capacity: <?= $room['capacity'] ?>
                    </p>

                    <?php if ($active_count > 0): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            This room has <strong><?= $active_count ?> active booking<?= $active_count > 1 ? 's' : '' ?></strong>.
                            You must cancel or complete those bookings before deleting this room.
                        </div>
                        <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-secondary px-4">Go Back</a>
                    <?php else: ?>
                        <p class="text-danger small mb-4">This will permanently delete the room, all its bookings, payments, and reviews. This action cannot be undone.</p>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="room_id"    value="<?= $room_id ?>">
                            <div class="d-flex gap-3 justify-content-center">
                                <button type="submit" class="btn btn-danger px-4">
                                    <i class="bi bi-trash me-1"></i>Yes, Delete
                                </button>
                                <a href="<?= BASE_URL ?>/admin/rooms.php" class="btn btn-outline-secondary px-4">
                                    <i class="bi bi-arrow-left me-1"></i>Cancel
                                </a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

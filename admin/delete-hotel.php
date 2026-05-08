<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo      = get_pdo();
$hotel_id = filter_input(INPUT_GET,  'id',       FILTER_VALIDATE_INT)
          ?: filter_input(INPUT_POST, 'hotel_id', FILTER_VALIDATE_INT);

if (!$hotel_id) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid hotel.'];
    header('Location: ' . BASE_URL . '/admin/hotels.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = ?");
$stmt->execute([$hotel_id]);
$hotel = $stmt->fetch();

if (!$hotel) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Hotel not found.'];
    header('Location: ' . BASE_URL . '/admin/hotels.php');
    exit;
}

// Count active bookings across all rooms in this hotel
$active_stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings b
     JOIN rooms r ON r.id = b.room_id
     WHERE r.hotel_id = ? AND b.status NOT IN ('cancelled','completed')"
);
$active_stmt->execute([$hotel_id]);
$active_count = (int)$active_stmt->fetchColumn();

// Count total rooms
$room_count = (int)$pdo->prepare("SELECT COUNT(*) FROM rooms WHERE hotel_id = ?")
                        ->execute([$hotel_id]) ? $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE hotel_id = ?")
                        ->execute([$hotel_id]) : 0;
$rc_stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE hotel_id = ?");
$rc_stmt->execute([$hotel_id]);
$room_count = (int)$rc_stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($active_count > 0) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => "Cannot delete '{$hotel['name']}': {$active_count} active booking(s) exist. Cancel them first."];
        header('Location: ' . BASE_URL . '/admin/hotels.php');
        exit;
    }

    // Get all room IDs for this hotel
    $room_ids_stmt = $pdo->prepare("SELECT id FROM rooms WHERE hotel_id = ?");
    $room_ids_stmt->execute([$hotel_id]);
    $room_ids = $room_ids_stmt->fetchAll(PDO::FETCH_COLUMN);

    if ($room_ids) {
        $ph = implode(',', array_fill(0, count($room_ids), '?'));

        // Get all booking IDs for these rooms
        $booking_stmt = $pdo->prepare("SELECT id FROM bookings WHERE room_id IN ($ph)");
        $booking_stmt->execute($room_ids);
        $booking_ids = $booking_stmt->fetchAll(PDO::FETCH_COLUMN);

        if ($booking_ids) {
            $bph = implode(',', array_fill(0, count($booking_ids), '?'));
            $pdo->prepare("DELETE FROM payments WHERE booking_id IN ($bph)")->execute($booking_ids);
            $pdo->prepare("DELETE FROM reviews  WHERE booking_id IN ($bph)")->execute($booking_ids);
            $pdo->prepare("DELETE FROM bookings WHERE id          IN ($bph)")->execute($booking_ids);
        }

        // Delete remaining reviews and images for these rooms
        $pdo->prepare("DELETE FROM reviews     WHERE room_id IN ($ph)")->execute($room_ids);
        $pdo->prepare("DELETE FROM room_images WHERE room_id IN ($ph)")->execute($room_ids);

        // Delete room image files from disk
        $img_stmt = $pdo->prepare("SELECT image FROM rooms WHERE hotel_id = ? AND image IS NOT NULL");
        $img_stmt->execute([$hotel_id]);
        foreach ($img_stmt->fetchAll(PDO::FETCH_COLUMN) as $img) {
            $path = BASE_PATH . '/assets/uploads/rooms/' . $img;
            if (file_exists($path)) @unlink($path);
        }

        $pdo->prepare("DELETE FROM rooms WHERE hotel_id = ?")->execute([$hotel_id]);
    }

    // Delete hotel image
    if (!empty($hotel['image'])) {
        $himg = BASE_PATH . '/assets/uploads/hotels/' . $hotel['image'];
        if (file_exists($himg)) @unlink($himg);
    }

    $pdo->prepare("DELETE FROM hotels WHERE id = ?")->execute([$hotel_id]);

    $_SESSION['flash'] = ['type' => 'success', 'message' => "Hotel '{$hotel['name']}' and all its rooms deleted."];
    header('Location: ' . BASE_URL . '/admin/hotels.php');
    exit;
}

$page_title = 'Delete Hotel — LuxStay Admin';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow border-danger text-center">
                <div class="card-body p-5">
                    <i class="bi bi-trash-fill text-danger" style="font-size:3.5rem;"></i>
                    <h3 class="mt-3 mb-2">Delete Hotel?</h3>
                    <p class="text-muted mb-1">
                        <strong><?= htmlspecialchars($hotel['name'], ENT_QUOTES) ?></strong>
                    </p>
                    <p class="text-muted mb-4">
                        <?= htmlspecialchars($hotel['city'], ENT_QUOTES) ?>,
                        <?= htmlspecialchars($hotel['country'], ENT_QUOTES) ?>
                        &bull; <?= $room_count ?> room<?= $room_count !== 1 ? 's' : '' ?>
                    </p>

                    <?php if ($active_count > 0): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            This hotel has <strong><?= $active_count ?> active booking<?= $active_count > 1 ? 's' : '' ?></strong>
                            across its rooms. Cancel or complete them before deleting this hotel.
                        </div>
                        <a href="<?= BASE_URL ?>/admin/hotels.php" class="btn btn-secondary px-4">Go Back</a>
                    <?php else: ?>
                        <p class="text-danger small mb-4">
                            This will permanently delete the hotel, all <?= $room_count ?> room<?= $room_count !== 1 ? 's' : '' ?>,
                            their bookings, payments, and reviews. This action cannot be undone.
                        </p>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="hotel_id"   value="<?= $hotel_id ?>">
                            <div class="d-flex gap-3 justify-content-center">
                                <button type="submit" class="btn btn-danger px-4">
                                    <i class="bi bi-trash me-1"></i>Yes, Delete
                                </button>
                                <a href="<?= BASE_URL ?>/admin/hotels.php" class="btn btn-outline-secondary px-4">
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

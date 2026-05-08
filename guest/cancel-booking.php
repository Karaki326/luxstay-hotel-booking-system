<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Cancel Booking — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/notifications.php';
require_role('guest');

$pdo = get_pdo();
$booking_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
            ?: filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid booking.'];
    header('Location: ' . BASE_URL . '/guest/my-bookings.php');
    exit;
}

// Fetch booking (ensure it belongs to the logged-in guest)
$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, r.type FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     WHERE b.id = ? AND b.user_id = ?"
);
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Booking not found.'];
    header('Location: ' . BASE_URL . '/guest/my-bookings.php');
    exit;
}

if ($booking['status'] !== 'pending') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Only pending bookings can be cancelled.'];
    header('Location: ' . BASE_URL . '/guest/my-bookings.php');
    exit;
}

// POST — perform cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$booking_id]);
    $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE booking_id = ? AND status = 'pending'")->execute([$booking_id]);

    send_notification(
        $pdo,
        $_SESSION['user_id'],
        'Booking Cancelled',
        'Your booking for Room ' . $booking['room_number'] . ' (' . $booking['check_in'] . ' → ' . $booking['check_out'] . ') has been cancelled.'
    );

    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Booking cancelled successfully.'];
    header('Location: ' . BASE_URL . '/guest/my-bookings.php');
    exit;
}

// GET — show confirmation page
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow text-center border-danger">
                <div class="card-body p-5">
                    <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:3.5rem;"></i>
                    <h3 class="mt-3 mb-2">Cancel Booking?</h3>
                    <p class="text-muted mb-1">Room <strong><?= htmlspecialchars($booking['room_number']) ?></strong> &mdash; <?= ucfirst($booking['type']) ?></p>
                    <p class="text-muted mb-1">
                        <i class="bi bi-calendar3 me-1"></i>
                        <?= htmlspecialchars($booking['check_in']) ?> &rarr; <?= htmlspecialchars($booking['check_out']) ?>
                    </p>
                    <p class="text-muted mb-4">
                        Total paid: <strong>$<?= number_format($booking['total_price'], 2) ?></strong>
                    </p>
                    <p class="text-danger small mb-4">This action cannot be undone. The booking status will be set to <em>cancelled</em>.</p>

                    <form method="POST">
                        <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
                        <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                        <div class="d-flex gap-3 justify-content-center">
                            <button type="submit" class="btn btn-danger px-4">
                                <i class="bi bi-x-circle me-1"></i>Yes, Cancel
                            </button>
                            <a href="<?= BASE_URL ?>/guest/my-bookings.php" class="btn btn-outline-secondary px-4">
                                <i class="bi bi-arrow-left me-1"></i>Go Back
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

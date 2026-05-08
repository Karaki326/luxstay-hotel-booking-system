<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/notifications.php';
require_role(['receptionist', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/receptionist/bookings.php');
}

verify_csrf();

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$new_status = trim($_POST['new_status'] ?? '');
$redirect_to = resolve_app_redirect($_POST['redirect_to'] ?? null, BASE_URL . '/receptionist/bookings.php');
$allowed_statuses = ['confirmed', 'checked_in', 'completed', 'cancelled'];

if (!$booking_id || !in_array($new_status, $allowed_statuses, true)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid request.'];
    redirect_to($redirect_to);
}

$pdo = get_pdo();

$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, u.name AS guest_name, u.email AS guest_email
     FROM bookings b
     JOIN rooms r ON b.room_id = r.id
     JOIN users u ON b.user_id = u.id
     WHERE b.id = ?"
);
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Booking not found.'];
    redirect_to($redirect_to);
}

$transitions = [
    'pending' => ['confirmed', 'cancelled'],
    'confirmed' => ['checked_in', 'cancelled'],
    'checked_in' => ['completed'],
];

$current = $booking['status'];
if (!isset($transitions[$current]) || !in_array($new_status, $transitions[$current], true)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => "Cannot transition from '{$current}' to '{$new_status}'."];
    redirect_to($redirect_to);
}

try {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?")->execute([$new_status, $booking_id]);

    switch ($new_status) {
        case 'confirmed':
            $pdo->prepare(
                "UPDATE payments SET status = 'paid', paid_at = NOW() WHERE booking_id = ? AND status = 'pending'"
            )->execute([$booking_id]);
            send_notification(
                $pdo,
                (int) $booking['user_id'],
                'Booking Confirmed!',
                'Great news! Your booking for Room ' . $booking['room_number'] .
                ' (' . $booking['check_in'] . ' to ' . $booking['check_out'] . ') has been confirmed.'
            );
            break;

        case 'checked_in':
            send_notification(
                $pdo,
                (int) $booking['user_id'],
                'Welcome to LuxStay!',
                'Check-in complete for Room ' . $booking['room_number'] . '. Enjoy your stay!'
            );
            break;

        case 'completed':
            send_notification(
                $pdo,
                (int) $booking['user_id'],
                'Stay Completed',
                'Thank you for staying at LuxStay. We hope you had a wonderful experience. Please leave us a review.'
            );
            break;

        case 'cancelled':
            $pdo->prepare(
                "UPDATE payments SET status = 'refunded' WHERE booking_id = ? AND status IN ('pending','paid')"
            )->execute([$booking_id]);
            send_notification(
                $pdo,
                (int) $booking['user_id'],
                'Booking Cancelled',
                'Your booking for Room ' . $booking['room_number'] .
                ' (' . $booking['check_in'] . ' to ' . $booking['check_out'] . ') has been cancelled.'
            );
            break;
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log_exception($e, 'Booking status update failed', [
        'booking_id' => $booking_id,
        'new_status' => $new_status,
    ]);
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Could not update booking status right now.'];
    redirect_to($redirect_to);
}

$labels = [
    'confirmed' => 'Booking confirmed.',
    'checked_in' => 'Guest checked in.',
    'completed' => 'Booking marked as completed.',
    'cancelled' => 'Booking cancelled.',
];
$_SESSION['flash'] = ['type' => 'success', 'message' => $labels[$new_status]];
redirect_to($redirect_to);

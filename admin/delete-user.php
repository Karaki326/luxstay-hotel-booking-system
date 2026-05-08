<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Delete User — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo     = get_pdo();
$user_id = filter_input(INPUT_GET,  'id',      FILTER_VALIDATE_INT)
         ?: filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid user.'];
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Cannot delete own account
if ($user_id === $_SESSION['user_id']) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'You cannot delete your own account.'];
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$target = $stmt->fetch();

if (!$target) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'User not found.'];
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Cannot delete admin accounts
if ($target['role'] === 'admin') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Admin accounts cannot be deleted.'];
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Check for any booking history
$bchk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
$bchk->execute([$user_id]);
$booking_count = (int)$bchk->fetchColumn();

// Active (non-closed) bookings
$achk = $pdo->prepare(
    "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status NOT IN ('cancelled','completed')"
);
$achk->execute([$user_id]);
$active_count = (int)$achk->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($active_count > 0) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => "Cannot delete user: they have {$active_count} active booking(s). Cancel or complete those first."];
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }

    if ($booking_count > 0) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => "Cannot delete user with booking history ({$booking_count} booking(s)). This protects financial records."];
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }

    // Safe to delete — remove related records first
    $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$user_id]);
    $pdo->prepare("DELETE FROM reviews       WHERE user_id = ?")->execute([$user_id]);
    $pdo->prepare("DELETE FROM users         WHERE id = ?")->execute([$user_id]);

    $_SESSION['flash'] = ['type' => 'success', 'message' => "User '{$target['name']}' deleted successfully."];
    header('Location: ' . BASE_URL . '/admin/users.php');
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
                    <i class="bi bi-person-x-fill text-danger" style="font-size:3.5rem;"></i>
                    <h3 class="mt-3 mb-2">Delete User?</h3>
                    <p class="mb-1"><strong><?= htmlspecialchars($target['name']) ?></strong></p>
                    <p class="text-muted mb-1"><?= htmlspecialchars($target['email']) ?></p>
                    <p class="text-muted mb-4">
                        Role: <span class="badge bg-primary"><?= ucfirst($target['role']) ?></span>
                        &bull; Bookings: <strong><?= $booking_count ?></strong>
                    </p>

                    <?php if ($active_count > 0): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            This user has <strong><?= $active_count ?> active booking<?= $active_count > 1 ? 's' : '' ?></strong>.
                            Cancel or complete those bookings first.
                        </div>
                        <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Go Back</a>

                    <?php elseif ($booking_count > 0): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-info-circle me-1"></i>
                            This user has <strong><?= $booking_count ?> booking record<?= $booking_count > 1 ? 's' : '' ?></strong>
                            in the system. Deletion is blocked to preserve financial records.
                        </div>
                        <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Go Back</a>

                    <?php else: ?>
                        <p class="text-danger small mb-4">This will permanently remove the user account and all associated data. This action cannot be undone.</p>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="user_id"    value="<?= $user_id ?>">
                            <div class="d-flex gap-3 justify-content-center">
                                <button type="submit" class="btn btn-danger px-4">
                                    <i class="bi bi-trash me-1"></i>Yes, Delete
                                </button>
                                <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary px-4">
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

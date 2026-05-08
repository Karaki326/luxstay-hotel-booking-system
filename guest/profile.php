<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'My Profile — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('guest');

$pdo     = get_pdo();
$user_id = (int) $_SESSION['user_id'];

// Fetch current user data
$stmt = $pdo->prepare('SELECT id, name, email, phone, created_at FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$errors  = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name  = trim(filter_input(INPUT_POST, 'name',  FILTER_SANITIZE_SPECIAL_CHARS) ?? '');
    $phone = trim(filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_NUMBER_INT)    ?? '');
    $new_password     = $_POST['new_password']     ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || mb_strlen($name) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!empty($phone) && mb_strlen($phone) < 7) {
        $errors[] = 'Phone number must be at least 7 digits.';
    }
    if (!empty($new_password)) {
        if (mb_strlen($new_password) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }
    }

    if (empty($errors)) {
        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?')
                ->execute([$name, $phone, $hashed, $user_id]);
        } else {
            $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')
                ->execute([$name, $phone, $user_id]);
        }

        $_SESSION['user_name'] = $name;
        $success = 'Profile updated successfully.';

        // Refresh user data
        $stmt = $pdo->prepare('SELECT id, name, email, phone, created_at FROM users WHERE id = ?');
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }
}

// Booking stats
$stats = $pdo->prepare('SELECT status, COUNT(*) as count FROM bookings WHERE user_id = ? GROUP BY status');
$stats->execute([$user_id]);
$booking_counts = [];
foreach ($stats->fetchAll() as $row) {
    $booking_counts[$row['status']] = $row['count'];
}
$total_bookings = array_sum($booking_counts);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <h2 class="fw-bold mb-4">
                <i class="bi bi-person-circle me-2" style="color:#c9a96e;"></i>My Profile
            </h2>

            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-4">
                    <div class="card border-0 shadow-sm text-center py-3">
                        <div class="fs-3 fw-bold" style="color:#c9a96e;"><?= $total_bookings ?></div>
                        <div class="text-muted small">Total Bookings</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm text-center py-3">
                        <div class="fs-3 fw-bold text-success"><?= $booking_counts['completed'] ?? 0 ?></div>
                        <div class="text-muted small">Completed</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm text-center py-3">
                        <div class="fs-3 fw-bold text-warning"><?= ($booking_counts['pending'] ?? 0) + ($booking_counts['confirmed'] ?? 0) ?></div>
                        <div class="text-muted small">Upcoming</div>
                    </div>
                </div>
            </div>

            <!-- Profile Form -->
            <div class="card border-0 shadow-sm">
                <div class="card-header fw-semibold py-3" style="background:#1a1a2e; color:#c9a96e;">
                    <i class="bi bi-pencil-square me-2"></i>Edit Profile
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" class="form-control"
                                   value="<?= htmlspecialchars($user['email']) ?>" disabled>
                            <small class="text-muted">Email cannot be changed.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>

                        <hr class="my-4">
                        <h6 class="fw-semibold mb-3">Change Password <small class="text-muted fw-normal">(leave blank to keep current)</small></h6>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" name="new_password" class="form-control"
                                   placeholder="Min. 8 characters">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control"
                                   placeholder="Repeat new password">
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn px-4 fw-semibold"
                                    style="background:#c9a96e; color:#fff; border:none;">
                                <i class="bi bi-save me-1"></i>Save Changes
                            </button>
                            <a href="<?= BASE_URL ?>/guest/my-bookings.php"
                               class="btn btn-outline-secondary px-4">
                                <i class="bi bi-calendar me-1"></i>My Bookings
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <p class="text-muted small mt-3">
                Member since <?= date('F Y', strtotime($user['created_at'])) ?>
            </p>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

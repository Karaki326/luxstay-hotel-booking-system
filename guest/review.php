<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Leave a Review — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('guest');

$pdo = get_pdo();
$booking_id = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT)
            ?: filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid booking.'];
    header('Location: ' . BASE_URL . '/guest/my-bookings.php');
    exit;
}

// Verify booking ownership and completion
$stmt = $pdo->prepare(
    "SELECT b.*, r.room_number, r.type, r.id as room_id
     FROM bookings b JOIN rooms r ON b.room_id = r.id
     WHERE b.id = ? AND b.user_id = ? AND b.status = 'completed'"
);
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'You can only review completed bookings.'];
    header('Location: ' . BASE_URL . '/guest/my-bookings.php');
    exit;
}

// Check for existing review
$rev_stmt = $pdo->prepare("SELECT * FROM reviews WHERE booking_id = ?");
$rev_stmt->execute([$booking_id]);
$existing = $rev_stmt->fetch();

$errors = [];

// POST — save review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['delete'])) {
        if ($existing) {
            $pdo->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?")
                ->execute([$existing['id'], $_SESSION['user_id']]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Review deleted.'];
        }
        header('Location: ' . BASE_URL . '/guest/my-bookings.php');
        exit;
    }

    $rating  = (int)($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment']  ?? '');

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please select a rating between 1 and 5.';
    }
    if (mb_strlen($comment) < 10) {
        $errors[] = 'Comment must be at least 10 characters.';
    }

    if (empty($errors)) {
        if ($existing) {
            $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ?")
                ->execute([$rating, $comment, $existing['id']]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Review updated successfully.'];
        } else {
            $pdo->prepare(
                "INSERT INTO reviews (user_id, room_id, booking_id, rating, comment)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([$_SESSION['user_id'], $booking['room_id'], $booking_id, $rating, $comment]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Review submitted! Thank you for your feedback.'];
        }
        header('Location: ' . BASE_URL . '/guest/my-bookings.php');
        exit;
    }
}

// Pre-fill from existing review or POST
$current_rating  = (int)($_POST['rating']  ?? $existing['rating']  ?? 0);
$current_comment = $_POST['comment'] ?? ($existing['comment'] ?? '');

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">

            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/guest/my-bookings.php">My Bookings</a></li>
                    <li class="breadcrumb-item active"><?= $existing ? 'Edit Review' : 'Leave a Review' ?></li>
                </ol>
            </nav>

            <h2 class="mb-4" style="color:var(--primary);">
                <i class="bi bi-star-fill me-2" style="color:var(--accent);"></i>
                <?= $existing ? 'Edit Your Review' : 'Leave a Review' ?>
            </h2>

            <!-- Booking info -->
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <div>
                        <i class="bi bi-building" style="font-size:2.5rem;color:var(--accent);"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Room <?= htmlspecialchars($booking['room_number']) ?> &mdash; <?= ucfirst($booking['type']) ?></h6>
                        <small class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i>
                            <?= htmlspecialchars($booking['check_in']) ?> &rarr; <?= htmlspecialchars($booking['check_out']) ?>
                        </small>
                    </div>
                </div>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger" data-auto-dismiss>
                    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <div class="card shadow">
                <div class="card-body p-4">
                    <form method="POST" id="review-form" novalidate>
                        <input type="hidden" name="csrf_token"  value="<?= csrf_token() ?>">
                        <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
                        <input type="hidden" name="rating" id="rating" value="<?= $current_rating ?>">

                        <!-- Star Rating -->
                        <div class="mb-4 text-center">
                            <label class="form-label fw-semibold d-block mb-2">Your Rating</label>
                            <div class="star-rating-input d-inline-flex gap-1" data-initial="<?= $current_rating ?>">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star-btn" data-value="<?= $i ?>"
                                          style="font-size:2.2rem;cursor:pointer;transition:color 0.15s;
                                                 color:<?= $i <= $current_rating ? '#c9a96e' : '#ccc' ?>;">&#9733;</span>
                                <?php endfor; ?>
                            </div>
                            <div id="star-label" class="text-muted small mt-1">
                                <?php
                                $labels = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
                                echo $current_rating ? $labels[$current_rating] : 'Click a star to rate';
                                ?>
                            </div>
                        </div>

                        <!-- Comment -->
                        <div class="mb-4">
                            <label for="comment" class="form-label fw-semibold">Your Comment</label>
                            <textarea class="form-control" id="comment" name="comment"
                                      rows="5" minlength="10" required
                                      placeholder="Share your experience (min. 10 characters)..."><?= htmlspecialchars($current_comment) ?></textarea>
                            <div class="form-text">
                                <span id="comment-count">0</span> characters (min 10)
                            </div>
                            <div class="invalid-feedback">Please write at least 10 characters.</div>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="submit" class="btn btn-gold px-4">
                                <i class="bi bi-send me-1"></i>
                                <?= $existing ? 'Update Review' : 'Submit Review' ?>
                            </button>
                            <?php if ($existing): ?>
                                <button type="button" class="btn btn-outline-danger" id="delete-review-btn">
                                    <i class="bi bi-trash me-1"></i>Delete
                                </button>
                            <?php endif; ?>
                            <a href="<?= BASE_URL ?>/guest/my-bookings.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>

                    <?php if ($existing): ?>
                    <!-- Delete review form -->
                    <form method="POST" action="<?= BASE_URL ?>/guest/review.php?booking_id=<?= $booking_id ?>&delete=1" id="delete-review-form" class="d-none">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
                        <input type="hidden" name="delete" value="1">
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Character counter
const commentEl = document.getElementById('comment');
const countEl   = document.getElementById('comment-count');
if (commentEl) {
    const update = () => countEl.textContent = commentEl.value.length;
    commentEl.addEventListener('input', update);
    update();
}
// Delete review
const delBtn = document.getElementById('delete-review-btn');
if (delBtn) {
    delBtn.addEventListener('click', () => {
        if (confirm('Delete your review permanently?')) {
            document.getElementById('delete-review-form').submit();
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

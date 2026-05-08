<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Book a Room - LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('guest');

$pdo = get_pdo();
$errors = [];

$room_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);

if (!$room_id) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'No room selected.'];
    redirect_to(BASE_URL . '/guest/browse.php');
}

$stmt = $pdo->prepare(
    "SELECT rooms.*, hotels.name AS hotel_name, hotels.city AS hotel_city, hotels.id AS hotel_id
     FROM rooms
     LEFT JOIN hotels ON hotels.id = rooms.hotel_id
     WHERE rooms.id = ? AND rooms.status = 'available'"
);
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Room not found or unavailable.'];
    redirect_to(BASE_URL . '/guest/browse.php');
}

$prefill_in = htmlspecialchars(trim($_GET['check_in'] ?? ''), ENT_QUOTES, 'UTF-8');
$prefill_out = htmlspecialchars(trim($_GET['check_out'] ?? ''), ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $check_in = trim($_POST['check_in'] ?? '');
    $check_out = trim($_POST['check_out'] ?? '');
    $guests = (int) ($_POST['guests'] ?? 0);
    $method = trim($_POST['payment_method'] ?? 'cash');

    $today = new DateTime('today');
    $dt_in = DateTime::createFromFormat('Y-m-d', $check_in);
    $dt_out = DateTime::createFromFormat('Y-m-d', $check_out);

    if (!$dt_in || $dt_in < $today) {
        $errors[] = 'Check-in date must be today or a future date.';
    }
    if (!$dt_out || ($dt_in && $dt_out <= $dt_in)) {
        $errors[] = 'Check-out date must be after check-in date.';
    }
    if ($guests < 1 || $guests > (int) $room['capacity']) {
        $errors[] = 'Number of guests must be between 1 and ' . (int) $room['capacity'] . '.';
    }
    if (!in_array($method, ['cash', 'card', 'online'], true)) {
        $errors[] = 'Invalid payment method.';
    }

    if (empty($errors)) {
        $nights = $dt_in->diff($dt_out)->days;
        $total = $nights * (float) $room['price_per_night'];

        $ov = $pdo->prepare(
            "SELECT id FROM bookings
             WHERE room_id = ? AND status NOT IN ('cancelled','completed')
             AND check_in < ? AND check_out > ?"
        );
        $ov->execute([$room_id, $check_out, $check_in]);

        if ($ov->fetch()) {
            $errors[] = 'Room not available for selected dates.';
        } else {
            try {
                $pdo->beginTransaction();

                $ins = $pdo->prepare(
                    "INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_price, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'pending')"
                );
                $ins->execute([$_SESSION['user_id'], $room_id, $check_in, $check_out, $guests, $total]);
                $booking_id = (int) $pdo->lastInsertId();

                $ref = strtoupper(uniqid('TXN'));
                $pay = $pdo->prepare(
                    "INSERT INTO payments (booking_id, amount, method, status, transaction_ref)
                     VALUES (?, ?, ?, 'pending', ?)"
                );
                $pay->execute([$booking_id, $total, $method, $ref]);

                require_once __DIR__ . '/../includes/notifications.php';
                send_notification(
                    $pdo,
                    (int) $_SESSION['user_id'],
                    'Booking Received',
                    'Your booking for Room ' . $room['room_number'] . ' (' . $check_in . ' to ' . $check_out . ') has been received and is pending confirmation.'
                );

                $pdo->commit();
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Booking submitted successfully. We will confirm it shortly.'];
                redirect_to(BASE_URL . '/guest/my-bookings.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                app_log_exception($e, 'Booking creation failed', [
                    'user_id' => $_SESSION['user_id'] ?? null,
                    'room_id' => $room_id,
                    'check_in' => $check_in,
                    'check_out' => $check_out,
                ]);
                $errors[] = 'We could not complete your booking right now. Please try again.';
            }
        }
    }
}

$book_thumbs_stmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ? ORDER BY id LIMIT 3");
$book_thumbs_stmt->execute([$room_id]);
$book_thumbs = $book_thumbs_stmt->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
$today_str = date('Y-m-d');
?>
<meta name="base-url" content="<?= BASE_URL ?>">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_URL ?>/guest/hotels.php">Hotels</a>
                    </li>
                    <?php if (!empty($room['hotel_id'])): ?>
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_URL ?>/guest/hotel-detail.php?id=<?= (int) $room['hotel_id'] ?>">
                            <?= htmlspecialchars($room['hotel_name'] ?? 'Hotel', ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_URL ?>/guest/room-detail.php?id=<?= (int) $room['id'] ?>">
                            Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                    <li class="breadcrumb-item active">Book</li>
                </ol>
            </nav>

            <h2 class="mb-4" style="color:var(--primary);">
                <i class="bi bi-calendar-check me-2" style="color:var(--accent);"></i>Book Your Stay
            </h2>

            <?php if ($errors): ?>
                <div class="alert alert-danger alert-dismissible fade show" data-auto-dismiss role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card shadow-sm h-100">
                        <?php $room_image_url = uploaded_image_url($room['image'] ?? null, 'room'); ?>
                        <?php if ($room_image_url): ?>
                            <img src="<?= htmlspecialchars($room_image_url, ENT_QUOTES, 'UTF-8') ?>"
                                 class="card-img-top" style="height:160px;object-fit:cover;" alt="Room">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center bg-light" style="height:160px;">
                                <i class="bi bi-building" style="font-size:3rem;color:#ccc;"></i>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($book_thumbs)): ?>
                            <div class="d-flex gap-1 px-2 pb-2 pt-1">
                                <?php foreach ($book_thumbs as $bt): ?>
                                    <?php $thumb_url = uploaded_image_url($bt, 'room'); ?>
                                    <?php if ($thumb_url): ?>
                                    <img src="<?= htmlspecialchars($thumb_url, ENT_QUOTES, 'UTF-8') ?>"
                                         style="height:46px; flex:1; object-fit:cover; border-radius:5px;"
                                         alt="Room detail">
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <?php if (!empty($room['hotel_name'])): ?>
                                <p class="text-muted small mb-1" style="font-size:.78rem;">
                                    <i class="bi bi-building me-1"></i>
                                    <?= htmlspecialchars($room['hotel_name'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($room['hotel_city'])): ?>
                                        &middot; <?= htmlspecialchars($room['hotel_city'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                            <h5 class="card-title mb-1">Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <span class="room-type-badge badge-type-<?= htmlspecialchars($room['type'], ENT_QUOTES, 'UTF-8') ?> badge rounded-pill mb-2">
                                <?= ucfirst(htmlspecialchars($room['type'], ENT_QUOTES, 'UTF-8')) ?>
                            </span>
                            <p class="mb-1 text-muted small"><?= htmlspecialchars($room['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="mb-1"><i class="bi bi-people me-1"></i>Capacity: <?= (int) $room['capacity'] ?> guest<?= (int) $room['capacity'] > 1 ? 's' : '' ?></p>
                            <p class="price-display mb-0">$<?= number_format((float) $room['price_per_night'], 2) ?><small class="text-muted">/night</small></p>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <form method="POST" id="booking-form" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="room_id" id="room_id" value="<?= (int) $room['id'] ?>">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="check_in" class="form-label fw-semibold">Check-in Date</label>
                                        <input type="date" class="form-control" id="check_in" name="check_in"
                                               min="<?= $today_str ?>"
                                               value="<?= htmlspecialchars($_POST['check_in'] ?? $prefill_in, ENT_QUOTES, 'UTF-8') ?>"
                                               required>
                                        <div class="invalid-feedback">Please select a valid check-in date.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="check_out" class="form-label fw-semibold">Check-out Date</label>
                                        <input type="date" class="form-control" id="check_out" name="check_out"
                                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                               value="<?= htmlspecialchars($_POST['check_out'] ?? $prefill_out, ENT_QUOTES, 'UTF-8') ?>"
                                               required>
                                        <div class="invalid-feedback">Please select a valid check-out date.</div>
                                    </div>

                                    <div class="col-12">
                                        <div id="availability-area"></div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="guests" class="form-label fw-semibold">Number of Guests</label>
                                        <input type="number" class="form-control" id="guests" name="guests"
                                               min="1" max="<?= (int) $room['capacity'] ?>"
                                               value="<?= (int) ($_POST['guests'] ?? 1) ?>"
                                               required>
                                        <div class="form-text">Max: <?= (int) $room['capacity'] ?> guest<?= (int) $room['capacity'] > 1 ? 's' : '' ?></div>
                                        <div class="invalid-feedback">Enter a valid number of guests.</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="payment_method" class="form-label fw-semibold">Payment Method</label>
                                        <select class="form-select" id="payment_method" name="payment_method">
                                            <option value="cash" <?= ($_POST['payment_method'] ?? '') === 'cash' ? 'selected' : '' ?>>Cash</option>
                                            <option value="card" <?= ($_POST['payment_method'] ?? '') === 'card' ? 'selected' : '' ?>>Credit / Debit Card</option>
                                            <option value="online" <?= ($_POST['payment_method'] ?? '') === 'online' ? 'selected' : '' ?>>Online Transfer</option>
                                        </select>
                                    </div>

                                    <div class="col-12" id="price-summary-wrap" style="display:none;">
                                        <div style="border:2px solid #c9a96e; border-radius:10px; background:#fffdf7; padding:1.1rem 1.25rem;">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted small">
                                                    <i class="bi bi-moon-stars me-1"></i>Nights
                                                </span>
                                                <strong id="summary-nights">-</strong>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-muted small">
                                                    <i class="bi bi-tag me-1"></i>Rate / night
                                                </span>
                                                <strong>$<?= number_format((float) $room['price_per_night'], 2) ?></strong>
                                            </div>
                                            <hr class="my-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="fw-bold" style="color:#1a1a2e;">
                                                    <i class="bi bi-receipt me-1"></i>Total to Pay
                                                </span>
                                                <span id="summary-total"
                                                      style="font-size:1.55rem; font-weight:800; color:#c9a96e;">-</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 mt-2">
                                        <button type="submit" id="submit-booking" class="btn btn-gold w-100 py-2">
                                            <i class="bi bi-check-circle me-2"></i>Confirm Booking
                                        </button>
                                        <a href="<?= BASE_URL ?>/guest/browse.php" class="btn btn-outline-secondary w-100 mt-2">
                                            <i class="bi bi-arrow-left me-1"></i>Back to Rooms
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var pricePerNight = <?= (float) $room['price_per_night'] ?>;
    var ciInput = document.getElementById('check_in');
    var coInput = document.getElementById('check_out');
    var wrap = document.getElementById('price-summary-wrap');
    var nightsEl = document.getElementById('summary-nights');
    var totalEl = document.getElementById('summary-total');

    function update() {
        var ci = ciInput.value;
        var co = coInput.value;
        if (!ci || !co || co <= ci) {
            wrap.style.display = 'none';
            return;
        }
        var nights = Math.round((new Date(co) - new Date(ci)) / 86400000);
        if (nights < 1) {
            wrap.style.display = 'none';
            return;
        }

        var total = nights * pricePerNight;
        nightsEl.textContent = nights + ' night' + (nights !== 1 ? 's' : '');
        totalEl.textContent = '$' + total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        wrap.style.display = 'block';
    }

    ciInput.addEventListener('change', update);
    coInput.addEventListener('change', update);

    if (ciInput.value && coInput.value) {
        update();
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

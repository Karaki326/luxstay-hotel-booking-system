<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';

$pdo = get_pdo();

// ── Fetch room ────────────────────────────────────────────────────────────────
$room_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT rooms.*,
            COALESCE(AVG(reviews.rating), 0) AS avg_rating,
            COUNT(DISTINCT reviews.id)        AS review_count,
            hotels.name  AS hotel_name,
            hotels.city  AS hotel_city,
            hotels.country AS hotel_country
     FROM rooms
     LEFT JOIN reviews ON reviews.room_id = rooms.id
     LEFT JOIN hotels  ON hotels.id = rooms.hotel_id
     WHERE rooms.id = ?
     GROUP BY rooms.id
     LIMIT 1"
);
$stmt->execute([$room_id]);
$room = $stmt->fetch();

// ── Fetch reviews with reviewer first names ───────────────────────────────────
$reviews = [];
if ($room) {
    $rev_stmt = $pdo->prepare(
        "SELECT reviews.rating, reviews.comment, reviews.created_at,
                users.name AS reviewer_name
         FROM reviews
         JOIN users ON users.id = reviews.user_id
         WHERE reviews.room_id = ?
         ORDER BY reviews.created_at DESC"
    );
    $rev_stmt->execute([$room_id]);
    $reviews = $rev_stmt->fetchAll();
}

// ── Page setup ────────────────────────────────────────────────────────────────
$page_title = $room
    ? 'Room ' . htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') . ' — LuxStay'
    : '404 Not Found — LuxStay';

require_once __DIR__ . '/../includes/header.php';

// ── 404 ───────────────────────────────────────────────────────────────────────
if (!$room):
?>
<div class="container py-5 text-center">
    <i class="bi bi-door-closed" style="font-size:5rem; color:#c9a96e; opacity:.6;"></i>
    <h2 class="mt-3 fw-bold" style="color:#1a1a2e;">Room Not Found</h2>
    <p class="text-muted">The room you are looking for does not exist or has been removed.</p>
    <a href="<?= BASE_URL ?>/guest/browse.php"
       class="btn mt-2 fw-semibold"
       style="background:#c9a96e; color:#1a1a2e; border:none;">
        <i class="bi bi-arrow-left me-2"></i>Back to Browse
    </a>
</div>
<?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
endif;

// ── Helpers ───────────────────────────────────────────────────────────────────
$avg_rating   = round((float)$room['avg_rating'], 1);
$review_count = (int)$room['review_count'];
$img_src      = uploaded_image_url($room['image'] ?? null, 'room');

// Collect all room photos (main + extras from room_images table)
$all_room_imgs = [];
if ($img_src) $all_room_imgs[] = $img_src;
$extra_stmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ? ORDER BY id");
$extra_stmt->execute([$room_id]);
foreach ($extra_stmt->fetchAll(PDO::FETCH_COLUMN) as $ep) {
    $extra_img = uploaded_image_url($ep, 'room');
    if ($extra_img) {
        $all_room_imgs[] = $extra_img;
    }
}

$type_icons = [
    'single' => 'bi-person',
    'double' => 'bi-people',
    'suite'  => 'bi-star',
    'deluxe' => 'bi-gem',
];
$icon = $type_icons[$room['type']] ?? 'bi-door-open';

// Pre-fill dates from query string (passed from browse page)
$pre_checkin  = htmlspecialchars(trim($_GET['check_in']  ?? ''), ENT_QUOTES, 'UTF-8');
$pre_checkout = htmlspecialchars(trim($_GET['check_out'] ?? ''), ENT_QUOTES, 'UTF-8');
$csrf_token   = csrf_token();

$calendar_start = new DateTime('first day of this month');
$calendar_end = (clone $calendar_start)->modify('+4 months')->modify('last day of this month');
$booking_blocks = $pdo->prepare(
    "SELECT check_in, check_out
     FROM bookings
     WHERE room_id = ?
       AND status NOT IN ('cancelled', 'completed')
       AND check_in <= ?
       AND check_out >= ?"
);
$booking_blocks->execute([
    $room_id,
    $calendar_end->format('Y-m-d'),
    $calendar_start->format('Y-m-d'),
]);

$booked_days = [];
foreach ($booking_blocks->fetchAll() as $block) {
    $start = new DateTime(max($block['check_in'], $calendar_start->format('Y-m-d')));
    $end = new DateTime(min($block['check_out'], $calendar_end->format('Y-m-d')));

    while ($start < $end) {
        $booked_days[$start->format('Y-m-d')] = true;
        $start->modify('+1 day');
    }
}
?>

<div class="container py-5">

    <!-- Breadcrumb -->
    <?php
    $hotel_id_for_bc = (int)($room['hotel_id'] ?? 0);
    ?>
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb" style="font-size:.85rem;">
            <li class="breadcrumb-item">
                <a href="<?= BASE_URL ?>/guest/hotels.php" style="color:#c9a96e; text-decoration:none;">Hotels</a>
            </li>
            <?php if ($hotel_id_for_bc): ?>
            <li class="breadcrumb-item">
                <a href="<?= BASE_URL ?>/guest/hotel-detail.php?id=<?= $hotel_id_for_bc ?>"
                   style="color:#c9a96e; text-decoration:none;">
                    <?= htmlspecialchars($room['hotel_name'] ?? 'Hotel', ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
            <?php endif; ?>
            <li class="breadcrumb-item active text-muted">
                Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>
            </li>
        </ol>
    </nav>

    <div class="row g-4 mt-1">

        <!-- ── Left: Image + Room Details ───────────────────────────────────── -->
        <div class="col-lg-8">

            <!-- Photo Carousel / Hero -->
            <?php if (count($all_room_imgs) > 1): ?>
                <div id="roomCarousel" class="carousel slide rounded-3 shadow" data-bs-ride="false">
                    <div class="carousel-indicators">
                        <?php foreach ($all_room_imgs as $ci => $_): ?>
                            <button type="button" data-bs-target="#roomCarousel"
                                    data-bs-slide-to="<?= $ci ?>"
                                    class="<?= $ci === 0 ? 'active' : '' ?>"
                                    style="width:10px;height:10px;border-radius:50%;background:#c9a96e;border:none;opacity:<?= $ci===0?'1':'.5' ?>;"></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="carousel-inner rounded-3">
                        <?php foreach ($all_room_imgs as $ci => $csrc): ?>
                            <div class="carousel-item <?= $ci === 0 ? 'active' : '' ?>">
                                <img src="<?= $csrc ?>"
                                     class="d-block w-100"
                                     style="height:460px; object-fit:cover;"
                                     alt="Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?> — photo <?= $ci+1 ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#roomCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#roomCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>
                <!-- Thumbnail strip -->
                <div class="d-flex gap-2 mt-2 overflow-auto pb-1" id="room-thumbs">
                    <?php foreach ($all_room_imgs as $ci => $csrc): ?>
                        <img src="<?= $csrc ?>"
                             class="room-thumb flex-shrink-0"
                             data-idx="<?= $ci ?>"
                             style="height:62px; width:88px; object-fit:cover; border-radius:6px; cursor:pointer;
                                    border:<?= $ci===0 ? '2px solid #c9a96e' : '2px solid transparent' ?>;"
                             alt="Thumb <?= $ci+1 ?>">
                    <?php endforeach; ?>
                </div>
                <script>
                (function(){
                    var car = new bootstrap.Carousel(document.getElementById('roomCarousel'), {ride: false});
                    document.querySelectorAll('.room-thumb').forEach(function(th){
                        th.addEventListener('click', function(){
                            car.to(parseInt(this.dataset.idx));
                            document.querySelectorAll('.room-thumb').forEach(function(t){
                                t.style.border = '2px solid transparent';
                            });
                            this.style.border = '2px solid #c9a96e';
                        });
                    });
                    document.getElementById('roomCarousel').addEventListener('slid.bs.carousel', function(e){
                        document.querySelectorAll('.room-thumb').forEach(function(t){ t.style.border='2px solid transparent'; });
                        var active = document.querySelector('.room-thumb[data-idx="'+e.to+'"]');
                        if (active) active.style.border = '2px solid #c9a96e';
                    });
                })();
                </script>

            <?php elseif ($img_src): ?>
                <img src="<?= $img_src ?>"
                     alt="Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>"
                     class="img-fluid rounded-3 shadow w-100"
                     style="max-height:460px; object-fit:cover;">
            <?php else: ?>
                <div class="rounded-3 shadow d-flex align-items-center justify-content-center w-100"
                     style="height:360px; background:linear-gradient(135deg,#1a1a2e 0%,#2d2d5e 100%);">
                    <i class="bi <?= $icon ?>" style="font-size:6rem; color:#c9a96e; opacity:.8;"></i>
                </div>
            <?php endif; ?>

            <!-- Room Title Row -->
            <div class="d-flex flex-wrap justify-content-between align-items-start mt-4 mb-2 gap-2">
                <div>
                    <span class="badge text-uppercase fw-semibold me-2"
                          style="background:#1a1a2e; color:#c9a96e; font-size:.75rem; letter-spacing:.05em; padding:.4em .8em;">
                        <i class="bi <?= $icon ?> me-1"></i><?= ucfirst($room['type']) ?>
                    </span>
                    <h2 class="d-inline fw-bold" style="color:#1a1a2e;">
                        Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                </div>
                <!-- Price -->
                <div class="text-end">
                    <span class="fw-bold fs-3" style="color:#c9a96e;">
                        $<?= number_format((float)$room['price_per_night'], 2) ?>
                    </span>
                    <span class="text-muted small"> / night</span>
                </div>
            </div>

            <!-- Star Rating Summary -->
            <div class="d-flex align-items-center gap-1 mb-3">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="bi bi-star<?= $s <= $avg_rating ? '-fill' : ($s - 0.5 <= $avg_rating ? '-half' : '') ?>"
                       style="color:#c9a96e; font-size:1rem;"></i>
                <?php endfor; ?>
                <span class="ms-2 fw-semibold"><?= $avg_rating > 0 ? number_format($avg_rating, 1) : 'No ratings yet' ?></span>
                <?php if ($review_count > 0): ?>
                    <span class="text-muted small">(<?= $review_count ?> review<?= $review_count !== 1 ? 's' : '' ?>)</span>
                <?php endif; ?>
            </div>

            <!-- Meta Chips -->
            <div class="d-flex flex-wrap gap-3 mb-4">
                <span class="badge rounded-pill px-3 py-2" style="background:#f0e8d8; color:#1a1a2e;">
                    <i class="bi bi-people me-1"></i>
                    Up to <?= (int)$room['capacity'] ?> guest<?= $room['capacity'] > 1 ? 's' : '' ?>
                </span>
                <span class="badge rounded-pill px-3 py-2"
                      style="background:<?= $room['status'] === 'available' ? '#d4edda' : '#f8d7da' ?>; color:#1a1a2e;">
                    <i class="bi bi-<?= $room['status'] === 'available' ? 'check-circle' : 'tools' ?> me-1"></i>
                    <?= ucfirst($room['status']) ?>
                </span>
            </div>

            <!-- Description -->
            <h5 class="fw-bold mb-2" style="color:#1a1a2e;">About this room</h5>
            <p class="text-muted" style="line-height:1.8;">
                <?= nl2br(htmlspecialchars($room['description'] ?? 'No description available.', ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <!-- ── Reviews ──────────────────────────────────────────────────── -->
            <hr class="my-4">
            <h5 class="fw-bold mb-3" style="color:#1a1a2e;">
                <i class="bi bi-chat-quote me-2" style="color:#c9a96e;"></i>Guest Reviews
            </h5>

            <?php if (empty($reviews)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-chat-dots" style="font-size:2.5rem; opacity:.4;"></i>
                    <p class="mt-2 mb-0">No reviews yet. Be the first to review this room.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                <?php foreach ($reviews as $rev):
                    $first_name = explode(' ', $rev['reviewer_name'])[0];
                ?>
                    <div class="card border-0 shadow-sm p-3" style="border-radius:10px;">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                     style="width:38px;height:38px;background:#1a1a2e;color:#c9a96e;font-size:.9rem;">
                                    <?= strtoupper(substr($first_name, 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-semibold small" style="color:#1a1a2e;">
                                        <?= htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="text-muted" style="font-size:.75rem;">
                                        <?= date('M j, Y', strtotime($rev['created_at'])) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="bi bi-star<?= $s <= (int)$rev['rating'] ? '-fill' : '' ?>"
                                       style="color:#c9a96e; font-size:.85rem;"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="mb-0 text-muted small" style="line-height:1.7;">
                            <?= nl2br(htmlspecialchars($rev['comment'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div><!-- /.col-lg-8 -->

        <!-- ── Right: Availability + Book ──────────────────────────────────── -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top:80px; border-radius:12px; overflow:hidden;">
                <div class="card-header text-center py-3"
                     style="background:#1a1a2e; color:#c9a96e; font-weight:700; font-size:1rem; letter-spacing:.04em;">
                    <i class="bi bi-calendar3 me-2"></i>Check Availability
                </div>
                <div class="card-body p-4">

                    <!-- Price display -->
                    <div class="text-center mb-3">
                        <span class="fw-bold fs-4" style="color:#1a1a2e;">
                            $<?= number_format((float)$room['price_per_night'], 2) ?>
                        </span>
                        <span class="text-muted small"> / night</span>
                    </div>

                    <!-- Date pickers -->
                    <div class="mb-3">
                        <label for="avail_checkin" class="form-label fw-semibold small">Check-In</label>
                        <input type="date" id="avail_checkin" class="form-control"
                               min="<?= date('Y-m-d') ?>"
                               value="<?= $pre_checkin ?>">
                    </div>
                    <div class="mb-3">
                        <label for="avail_checkout" class="form-label fw-semibold small">Check-Out</label>
                        <input type="date" id="avail_checkout" class="form-control"
                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                               value="<?= $pre_checkout ?>">
                    </div>

                    <!-- Availability Badge -->
                    <div id="avail-badge" class="text-center my-3" style="min-height:32px;"></div>

                    <!-- Night/Price Summary -->
                    <div id="avail-summary" class="alert alert-light border small text-center py-2 mb-3 d-none">
                        <span id="avail-nights"></span> night(s) &times; $<?= number_format((float)$room['price_per_night'], 2) ?>
                        = <strong id="avail-total"></strong>
                    </div>

                    <div class="border rounded-3 p-3 mb-3 availability-calendar-card" style="background:#fcfaf5;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="fw-semibold" style="color:#1a1a2e;">
                                <i class="bi bi-calendar-week me-2" style="color:#c9a96e;"></i>Availability Calendar
                            </div>
                            <div class="small text-muted">Next 5 months</div>
                        </div>
                        <div class="d-flex gap-3 small mb-2">
                            <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#d4edda;"></span>Available</span>
                            <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#f8d7da;"></span>Booked</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="avail-cal-prev">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <div class="fw-semibold small" id="avail-cal-label" style="color:#1a1a2e;"></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="avail-cal-next">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                        <div class="availability-weekdays text-center small text-muted mb-1">
                            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                        </div>
                        <div id="availability-calendar" class="availability-calendar-grid"></div>
                    </div>

                    <!-- Book Now Button -->
                    <a id="book-btn"
                       href="<?= BASE_URL ?>/guest/book.php?id=<?= (int)$room['id'] ?><?= $pre_checkin ? '&check_in=' . urlencode($pre_checkin) : '' ?><?= $pre_checkout ? '&check_out=' . urlencode($pre_checkout) : '' ?>"
                       class="btn w-100 fw-bold py-2"
                       style="background:#c9a96e; color:#1a1a2e; border:none; border-radius:8px;">
                        <i class="bi bi-calendar-plus me-2"></i>Book Now
                    </a>

                    <!-- Capacity note -->
                    <p class="text-center text-muted mt-3 mb-0 small">
                        <i class="bi bi-people me-1"></i>
                        Sleeps up to <?= (int)$room['capacity'] ?> guest<?= $room['capacity'] > 1 ? 's' : '' ?>
                    </p>
                </div>
            </div>
        </div><!-- /.col-lg-4 -->

    </div><!-- /.row -->
</div><!-- /.container -->

<script>
(function () {
    var roomId   = <?= (int)$room['id'] ?>;
    var pricePN  = <?= (float)$room['price_per_night'] ?>;
    var baseUrl  = '<?= BASE_URL ?>';
    var csrfToken = '<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>';
    var blockedDays = <?= json_encode(array_keys($booked_days), JSON_UNESCAPED_SLASHES) ?>;

    var ciInput  = document.getElementById('avail_checkin');
    var coInput  = document.getElementById('avail_checkout');
    var badge    = document.getElementById('avail-badge');
    var summary  = document.getElementById('avail-summary');
    var nightsEl = document.getElementById('avail-nights');
    var totalEl  = document.getElementById('avail-total');
    var bookBtn  = document.getElementById('book-btn');
    var calendarWrap = document.getElementById('availability-calendar');
    var calendarLabel = document.getElementById('avail-cal-label');
    var prevBtn = document.getElementById('avail-cal-prev');
    var nextBtn = document.getElementById('avail-cal-next');
    var blockedSet = new Set(blockedDays);
    var calendarCursor = new Date();
    calendarCursor.setDate(1);

    function sameDay(a, b) {
        return a.getFullYear() === b.getFullYear()
            && a.getMonth() === b.getMonth()
            && a.getDate() === b.getDate();
    }

    function toIsoLocal(dateObj) {
        var year = dateObj.getFullYear();
        var month = String(dateObj.getMonth() + 1).padStart(2, '0');
        var day = String(dateObj.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    function renderCalendar() {
        if (!calendarWrap || !calendarLabel) return;

        var first = new Date(calendarCursor.getFullYear(), calendarCursor.getMonth(), 1);
        var last = new Date(calendarCursor.getFullYear(), calendarCursor.getMonth() + 1, 0);
        var startWeekday = first.getDay();
        var totalDays = last.getDate();
        var today = new Date();
        today.setHours(0, 0, 0, 0);

        calendarLabel.textContent = first.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        calendarWrap.innerHTML = '';

        for (var pad = 0; pad < startWeekday; pad++) {
            var empty = document.createElement('div');
            empty.className = 'availability-calendar-cell availability-calendar-cell-empty';
            calendarWrap.appendChild(empty);
        }

        for (var day = 1; day <= totalDays; day++) {
            var dateObj = new Date(calendarCursor.getFullYear(), calendarCursor.getMonth(), day);
            dateObj.setHours(0, 0, 0, 0);
            var iso = toIsoLocal(dateObj);
            var isPast = dateObj < today;
            var isBooked = blockedSet.has(iso);
            var isSelectedCheckIn = ciInput.value === iso;
            var isSelectedCheckOut = coInput.value === iso;

            var cell = document.createElement('div');
            cell.className = 'availability-calendar-cell';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm w-100';
            btn.textContent = String(day);
            btn.disabled = isPast || isBooked;
            btn.style.minHeight = '38px';
            btn.style.borderRadius = '10px';
            btn.style.border = '1px solid #eadfca';

            if (isSelectedCheckIn || isSelectedCheckOut) {
                btn.style.background = '#1a1a2e';
                btn.style.color = '#fff';
                btn.style.borderColor = '#1a1a2e';
            } else if (isBooked) {
                btn.style.background = '#f8d7da';
                btn.style.color = '#842029';
                btn.style.borderColor = '#f1b7bf';
            } else if (isPast) {
                btn.style.background = '#f8f9fa';
                btn.style.color = '#adb5bd';
            } else {
                btn.style.background = '#d4edda';
                btn.style.color = '#0f5132';
                btn.style.borderColor = '#badbcc';
            }

            btn.addEventListener('click', function (clickedIso) {
                return function () {
                    if (!ciInput.value || (ciInput.value && coInput.value)) {
                        ciInput.value = clickedIso;
                        coInput.value = '';
                        updateCoMin();
                    } else if (clickedIso <= ciInput.value) {
                        ciInput.value = clickedIso;
                        coInput.value = '';
                        updateCoMin();
                    } else {
                        coInput.value = clickedIso;
                    }
                    checkAvailability();
                    renderCalendar();
                };
            }(iso));

            cell.appendChild(btn);
            calendarWrap.appendChild(cell);
        }
    }

    function updateCoMin() {
        if (ciInput.value) {
            var next = new Date(ciInput.value);
            next.setDate(next.getDate() + 1);
            var y = next.getFullYear();
            var m = String(next.getMonth() + 1).padStart(2, '0');
            var d = String(next.getDate()).padStart(2, '0');
            coInput.min = y + '-' + m + '-' + d;
            if (coInput.value && coInput.value <= ciInput.value) {
                coInput.value = coInput.min;
            }
        }
    }

    function checkAvailability() {
        var ci = ciInput.value;
        var co = coInput.value;
        if (!ci || !co || co <= ci) {
            badge.innerHTML   = '';
            summary.classList.add('d-none');
            bookBtn.href = baseUrl + '/guest/book.php?id=' + roomId;
            return;
        }

        // Night count + price summary
        var msPerDay = 86400000;
        var nights   = Math.round((new Date(co) - new Date(ci)) / msPerDay);
        if (nights < 1) {
            badge.innerHTML = '';
            summary.classList.add('d-none');
            return;
        }
        nightsEl.textContent = nights;
        totalEl.textContent  = '$' + (nights * pricePN).toFixed(2);
        summary.classList.remove('d-none');

        // Update Book Now href with pre-filled dates
        bookBtn.href = baseUrl + '/guest/book.php?id=' + roomId
                     + '&check_in=' + encodeURIComponent(ci)
                     + '&check_out=' + encodeURIComponent(co);

        // AJAX availability check
        badge.innerHTML = '<span class="badge bg-secondary"><i class="bi bi-arrow-repeat me-1"></i>Checking…</span>';

        var formData = new FormData();
        formData.append('room_id', roomId);
        formData.append('check_in', ci);
        formData.append('check_out', co);
        formData.append('csrf_token', csrfToken);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', baseUrl + '/ajax/check-availability.php', true);
        xhr.onload = function () {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.available) {
                        badge.innerHTML = '<span class="badge bg-success px-3 py-2">'
                                        + '<i class="bi bi-check-circle me-1"></i>Available for those dates!'
                                        + '</span>';
                    } else {
                        badge.innerHTML = '<span class="badge bg-danger px-3 py-2">'
                                        + '<i class="bi bi-x-circle me-1"></i>Not available for those dates'
                                        + '</span>';
                    }
                } catch (e) {
                    badge.innerHTML = '';
                }
            }
        };
        xhr.onerror = function () { badge.innerHTML = ''; };
        xhr.send(formData);
    }

    ciInput.addEventListener('change', function () { updateCoMin(); checkAvailability(); });
    ciInput.addEventListener('change', renderCalendar);
    coInput.addEventListener('change', function () { checkAvailability(); renderCalendar(); });
    prevBtn.addEventListener('click', function () {
        calendarCursor.setMonth(calendarCursor.getMonth() - 1);
        renderCalendar();
    });
    nextBtn.addEventListener('click', function () {
        calendarCursor.setMonth(calendarCursor.getMonth() + 1);
        renderCalendar();
    });

    // Run on load if dates are pre-filled
    updateCoMin();
    renderCalendar();
    if (ciInput.value && coInput.value) {
        checkAvailability();
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
$pdo = get_pdo();

$hotel_id = (int)($_GET['id'] ?? 0);
$filter_type     = trim($_GET['type']      ?? '');
$filter_checkin  = trim($_GET['check_in']  ?? '');
$filter_checkout = trim($_GET['check_out'] ?? '');

// Fetch hotel
$stmt = $pdo->prepare(
    "SELECT h.*,
            COUNT(DISTINCT r.id)         AS room_count,
            COALESCE(AVG(rev.rating), 0) AS avg_rating,
            COUNT(DISTINCT rev.id)       AS review_count
     FROM hotels h
     LEFT JOIN rooms   r   ON r.hotel_id = h.id AND r.status = 'available'
     LEFT JOIN reviews rev ON rev.room_id = r.id
     WHERE h.id = ? AND h.status = 'active'
     GROUP BY h.id"
);
$stmt->execute([$hotel_id]);
$hotel = $stmt->fetch();

if (!$hotel) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Hotel not found.'];
    header('Location: ' . BASE_URL . '/guest/hotels.php');
    exit;
}

$page_title = htmlspecialchars($hotel['name'], ENT_QUOTES) . ' — LuxStay';

// Ensure hotel_images table exists (created on first visit)
$pdo->exec("CREATE TABLE IF NOT EXISTS hotel_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hotel_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
)");

// Fetch hotel indoor photos
$indoor_stmt = $pdo->prepare("SELECT image_path FROM hotel_images WHERE hotel_id = ? ORDER BY id LIMIT 4");
$indoor_stmt->execute([$hotel_id]);
$hotel_indoor_imgs = $indoor_stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch rooms for this hotel (with availability filter if dates given)
$room_where  = ["r.hotel_id = ?", "r.status = 'available'"];
$room_params = [$hotel_id];

$valid_types = ['single','double','suite','deluxe'];
if ($filter_type !== '' && in_array($filter_type, $valid_types, true)) {
    $room_where[]  = 'r.type = ?';
    $room_params[] = $filter_type;
}

$date_active = false;
if ($filter_checkin !== '' && $filter_checkout !== '') {
    $ci = DateTime::createFromFormat('Y-m-d', $filter_checkin);
    $co = DateTime::createFromFormat('Y-m-d', $filter_checkout);
    if ($ci && $co && $co > $ci) {
        $date_active   = true;
        $room_where[]  = "r.id NOT IN (
            SELECT room_id FROM bookings
            WHERE status NOT IN ('cancelled','completed')
            AND check_in < ? AND check_out > ?
        )";
        $room_params[] = $filter_checkout;
        $room_params[] = $filter_checkin;
    }
}

$where_sql = implode(' AND ', $room_where);
$rooms_stmt = $pdo->prepare(
    "SELECT r.*,
            COALESCE(AVG(rev.rating), 0) AS avg_rating,
            COUNT(DISTINCT rev.id)       AS review_count
     FROM rooms r
     LEFT JOIN reviews rev ON rev.room_id = r.id
     WHERE $where_sql
     GROUP BY r.id
     ORDER BY r.price_per_night"
);
$rooms_stmt->execute($room_params);
$rooms = $rooms_stmt->fetchAll();

$flags = [
    'United States'  => '🇺🇸',
    'France'         => '🇫🇷',
    'UAE'            => '🇦🇪',
    'Japan'          => '🇯🇵',
    'United Kingdom' => '🇬🇧',
];
$flag = $flags[$hotel['country']] ?? '🏨';

$type_icons = ['single'=>'bi-person','double'=>'bi-people','suite'=>'bi-star','deluxe'=>'bi-gem'];

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.hotel-hero {
    background: linear-gradient(rgba(13,13,26,.72), rgba(13,13,26,.72)),
                url('<?= htmlspecialchars(uploaded_image_url($hotel['image'] ?? null, 'hotel', BASE_URL . '/assets/images/hero-bg.jpg'), ENT_QUOTES, 'UTF-8') ?>') center/cover no-repeat;
    min-height: 280px;
    display: flex; align-items: flex-end;
    padding: 2.5rem 0;
    color: #fff;
}
.room-card-wrap {
    border-radius:12px; overflow:hidden; border:1px solid #e9ecef;
    transition: transform .2s, box-shadow .2s;
    background:#fff;
}
.room-card-wrap:hover { transform:translateY(-4px); box-shadow:0 10px 28px rgba(0,0,0,.1); }
.type-filter-btn {
    border-radius:20px; font-size:.83rem; font-weight:600; padding:.35em .9em;
    border:1.5px solid #dee2e6; background:#fff; color:#495057;
    text-decoration:none; transition:all .2s;
}
.type-filter-btn:hover, .type-filter-btn.active {
    background:#c9a96e; border-color:#c9a96e; color:#fff;
}
</style>

<!-- Hotel Hero -->
<div class="hotel-hero">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb mb-0" style="font-size:.83rem;">
                <li class="breadcrumb-item">
                    <a href="<?= BASE_URL ?>/guest/hotels.php" style="color:#c9a96e;">Hotels</a>
                </li>
                <li class="breadcrumb-item active text-white-50">
                    <?= htmlspecialchars($hotel['name'], ENT_QUOTES) ?>
                </li>
            </ol>
        </nav>

        <div class="d-flex align-items-start gap-3 flex-wrap">
            <div class="flex-grow-1">
                <div class="mb-1">
                    <span class="badge rounded-pill px-3 py-1"
                          style="background:rgba(201,169,110,.25); color:#c9a96e; border:1px solid #c9a96e; font-size:.78rem;">
                        <?= $flag ?> <?= htmlspecialchars($hotel['city'], ENT_QUOTES) ?>, <?= htmlspecialchars($hotel['country'], ENT_QUOTES) ?>
                    </span>
                </div>
                <h1 class="fw-bold mb-1" style="font-size:2rem;">
                    <?= htmlspecialchars($hotel['name'], ENT_QUOTES) ?>
                </h1>
                <div class="mb-2">
                    <?php for ($s = 1; $s <= (int)$hotel['star_rating']; $s++): ?>
                        <i class="bi bi-star-fill" style="color:#c9a96e; font-size:.9rem;"></i>
                    <?php endfor; ?>
                    <?php if ((float)$hotel['avg_rating'] > 0): ?>
                        <span class="ms-2 text-white-50 small">
                            <?= number_format((float)$hotel['avg_rating'], 1) ?> avg ·
                            <?= (int)$hotel['review_count'] ?> review<?= $hotel['review_count'] != 1 ? 's' : '' ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($hotel['address'])): ?>
                    <p class="text-white-50 small mb-0">
                        <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($hotel['address'], ENT_QUOTES) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">

    <!-- Photo Grid: outdoor (left big) + indoor (right column) -->
    <?php
    $outdoor_src = uploaded_image_url($hotel['image'] ?? null, 'hotel');
    if ($outdoor_src || !empty($hotel_indoor_imgs)):
    ?>
    <div class="hotel-gallery-grid row g-2 mb-4">

        <!-- Outdoor / main photo -->
        <div class="hotel-gallery-main col-<?= !empty($hotel_indoor_imgs) ? '8' : '12' ?> p-0 pe-1">
            <?php if ($outdoor_src): ?>
                <img src="<?= $outdoor_src ?>"
                     alt="<?= htmlspecialchars($hotel['name'], ENT_QUOTES) ?> — exterior"
                     class="hotel-gallery-img hotel-gallery-img-main">
            <?php else: ?>
                <div class="hotel-gallery-placeholder hotel-gallery-img-main">
                    <i class="bi bi-building" style="font-size:6rem;color:#c9a96e;opacity:.7;"></i>
                </div>
            <?php endif; ?>
        </div>

        <!-- Indoor photos (stacked) -->
        <?php if (!empty($hotel_indoor_imgs)): ?>
        <div class="hotel-gallery-side col-4 p-0 d-flex flex-column gap-2">
            <?php
            $indoor_count = min(2, count($hotel_indoor_imgs));
            $panel_h      = $indoor_count === 1 ? '100%' : '49%';
            foreach (array_slice($hotel_indoor_imgs, 0, 2) as $i => $ipath):
                $br = ($i === 0) ? '0 12px 0 0' : '0 0 12px 0';
            ?>
                <img src="<?= htmlspecialchars(uploaded_image_url($ipath, 'hotel') ?? '', ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($hotel['name'], ENT_QUOTES) ?> — interior"
                     class="hotel-gallery-img hotel-gallery-img-side"
                     style="border-radius:<?= $br ?>; flex:1;">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
    <?php endif; ?>

    <!-- Description -->
    <?php if (!empty($hotel['description'])): ?>
    <div class="row mb-4">
        <div class="col-lg-8">
            <p class="text-muted" style="line-height:1.8;">
                <?= nl2br(htmlspecialchars($hotel['description'], ENT_QUOTES)) ?>
            </p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter bar -->
    <div class="card border-0 shadow-sm mb-4" style="background:#fffdf8; border:1.5px solid #f0e8d8 !important;">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="id" value="<?= $hotel_id ?>">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">Room Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <?php foreach ($valid_types as $t): ?>
                            <option value="<?= $t ?>" <?= $filter_type === $t ? 'selected' : '' ?>>
                                <?= ucfirst($t) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">Check-In</label>
                    <input type="date" name="check_in" class="form-control form-control-sm"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($filter_checkin, ENT_QUOTES) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">Check-Out</label>
                    <input type="date" name="check_out" class="form-control form-control-sm"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                           value="<?= htmlspecialchars($filter_checkout, ENT_QUOTES) ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm fw-semibold w-100"
                            style="background:#c9a96e; color:#fff; border:none;">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                    <a href="?id=<?= $hotel_id ?>" class="btn btn-sm btn-outline-secondary" title="Clear">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Results summary -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <p class="text-muted small mb-0">
            <?= count($rooms) ?> room<?= count($rooms) !== 1 ? 's' : '' ?> available
            <?php if ($date_active): ?>
                <span class="badge ms-1" style="background:#c9a96e; color:#1a1a2e;">
                    <?= htmlspecialchars($filter_checkin) ?> → <?= htmlspecialchars($filter_checkout) ?>
                </span>
            <?php endif; ?>
        </p>
    </div>

    <!-- Room cards -->
    <?php if (empty($rooms)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-door-closed" style="font-size:3rem; opacity:.35;"></i>
            <p class="mt-3 fw-semibold">No rooms match your filters.</p>
            <a href="?id=<?= $hotel_id ?>" class="btn btn-outline-secondary mt-1">Clear filters</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
        <?php foreach ($rooms as $room):
            $avg      = round((float)$room['avg_rating'], 1);
            $icon     = $type_icons[$room['type']] ?? 'bi-door-open';
            $img_src  = uploaded_image_url($room['image'] ?? null, 'room');
            $book_url = BASE_URL . '/guest/book.php?id=' . (int)$room['id']
                      . ($date_active ? '&check_in='.urlencode($filter_checkin).'&check_out='.urlencode($filter_checkout) : '');
            $detail_url = BASE_URL . '/guest/room-detail.php?id=' . (int)$room['id']
                        . ($date_active ? '&check_in='.urlencode($filter_checkin).'&check_out='.urlencode($filter_checkout) : '');
        ?>
        <div class="col-lg-4 col-md-6">
            <div class="room-card-wrap shadow-sm h-100 d-flex flex-column">

                <!-- Image -->
                <?php if ($img_src): ?>
                    <img src="<?= $img_src ?>"
                         alt="Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES) ?>"
                         style="height:200px; width:100%; object-fit:cover;">
                <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center"
                         style="height:200px; background:linear-gradient(135deg,#1a1a2e,#2d2d5e);">
                        <i class="bi <?= $icon ?>" style="font-size:3.5rem; color:#c9a96e; opacity:.8;"></i>
                    </div>
                <?php endif; ?>

                <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="badge text-uppercase fw-semibold"
                              style="background:#1a1a2e; color:#c9a96e; font-size:.7rem;">
                            <i class="bi <?= $icon ?> me-1"></i><?= ucfirst($room['type']) ?>
                        </span>
                        <span class="text-muted small">Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES) ?></span>
                    </div>

                    <!-- Stars -->
                    <div class="mb-1" style="font-size:.8rem;">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <i class="bi bi-star<?= $s <= $avg ? '-fill' : '' ?>"
                               style="color:#c9a96e;"></i>
                        <?php endfor; ?>
                        <small class="text-muted ms-1">
                            <?= $avg > 0 ? number_format($avg,1) : 'No ratings' ?>
                            <?= (int)$room['review_count'] > 0 ? '('.((int)$room['review_count']).')' : '' ?>
                        </small>
                    </div>

                    <p class="text-muted small flex-grow-1 mb-2"
                       style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
                        <?= htmlspecialchars($room['description'] ?? '', ENT_QUOTES) ?>
                    </p>

                    <div class="d-flex align-items-center text-muted small mb-3">
                        <i class="bi bi-people me-1"></i>Up to <?= (int)$room['capacity'] ?> guest<?= $room['capacity'] > 1 ? 's' : '' ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-auto pt-2"
                         style="border-top:1px solid #f0e8d8;">
                        <div>
                            <span class="fw-bold fs-6" style="color:#c9a96e;">
                                $<?= number_format((float)$room['price_per_night'], 2) ?>
                            </span>
                            <span class="text-muted" style="font-size:.78rem;"> / night</span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= $detail_url ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if (is_logged_in() && ($_SESSION['user_role'] ?? '') === 'guest'): ?>
                                <a href="<?= $book_url ?>"
                                   class="btn btn-sm fw-semibold"
                                   style="background:#c9a96e; color:#1a1a2e; border:none;">
                                    <i class="bi bi-calendar-plus me-1"></i>Book
                                </a>
                            <?php elseif (!is_logged_in()): ?>
                                <a href="<?= BASE_URL ?>/auth/login.php"
                                   class="btn btn-sm fw-semibold"
                                   style="background:#c9a96e; color:#1a1a2e; border:none;">
                                    Login to Book
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script>
(function(){
    var ci = document.querySelector('input[name="check_in"]');
    var co = document.querySelector('input[name="check_out"]');
    if (!ci || !co) return;
    function sync(){
        if(ci.value){
            var d = new Date(ci.value); d.setDate(d.getDate()+1);
            co.min = d.toISOString().split('T')[0];
            if(co.value && co.value <= ci.value) co.value = co.min;
        }
    }
    ci.addEventListener('change', sync); sync();
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

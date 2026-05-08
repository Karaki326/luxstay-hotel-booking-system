<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
$page_title = 'Browse Hotels — LuxStay';
$pdo = get_pdo();

// All distinct countries for filter
$countries = $pdo->query("SELECT DISTINCT country FROM hotels WHERE status='active' ORDER BY country")
                 ->fetchAll(PDO::FETCH_COLUMN);

$filter_country  = trim($_GET['country']   ?? '');
$filter_checkin  = trim($_GET['check_in']  ?? '');
$filter_checkout = trim($_GET['check_out'] ?? '');

// Build hotel query
$where  = ["h.status = 'active'"];
$params = [];

if ($filter_country !== '') {
    $where[]  = 'h.country = ?';
    $params[] = $filter_country;
}

$where_sql = implode(' AND ', $where);

$hotels = $pdo->prepare(
    "SELECT h.*,
            COUNT(DISTINCT r.id)               AS room_count,
            MIN(r.price_per_night)             AS price_from,
            COALESCE(AVG(rev.rating), 0)       AS avg_rating,
            COUNT(DISTINCT rev.id)             AS review_count
     FROM hotels h
     LEFT JOIN rooms r   ON r.hotel_id = h.id AND r.status = 'available'
     LEFT JOIN reviews rev ON rev.room_id = r.id
     WHERE $where_sql
     GROUP BY h.id
     ORDER BY h.country, h.name"
);
$hotels->execute($params);
$hotels = $hotels->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.country-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:1.5rem; }
.country-tab {
    padding:.45em 1.1em; border-radius:20px; border:1.5px solid #dee2e6;
    font-size:.85rem; font-weight:600; color:#495057;
    text-decoration:none; transition:all .2s;
    background:#fff;
}
.country-tab:hover, .country-tab.active {
    background:#c9a96e; border-color:#c9a96e; color:#fff;
}
.hotel-card {
    border-radius:14px; overflow:hidden; border:1px solid #e9ecef;
    transition:transform .22s ease, box-shadow .22s ease;
    background:#fff;
}
.hotel-card:hover {
    transform:translateY(-5px);
    box-shadow:0 12px 32px rgba(0,0,0,.12);
}
/* hotel-img base styles now in global style.css */
.star-gold { color:#c9a96e; font-size:.85rem; }
.price-from { font-size:.78rem; color:#6c757d; }
.flag { font-size:1.4rem; }
</style>

<div class="container-fluid px-4 py-4">

    <!-- Page heading -->
    <div class="mb-4">
        <h2 class="fw-bold mb-0" style="color:#1a1a2e;">
            <i class="bi bi-globe2 me-2" style="color:#c9a96e;"></i>Browse Hotels
        </h2>
        <p class="text-muted mt-1">Discover our luxury properties around the world.</p>
    </div>

    <!-- Search bar -->
    <div class="card border-0 shadow-sm mb-4" style="border:1.5px solid #f0e8d8 !important; background:#fffdf8;">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small mb-1">Country</label>
                    <select name="country" class="form-select">
                        <option value="">All Countries</option>
                        <?php foreach ($countries as $c): ?>
                            <option value="<?= htmlspecialchars($c, ENT_QUOTES) ?>"
                                    <?= $filter_country === $c ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c, ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">Check-In</label>
                    <input type="date" name="check_in" class="form-control"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($filter_checkin, ENT_QUOTES) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">Check-Out</label>
                    <input type="date" name="check_out" class="form-control"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                           value="<?= htmlspecialchars($filter_checkout, ENT_QUOTES) ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn fw-semibold w-100"
                            style="background:#c9a96e; color:#fff; border:none;">
                        <i class="bi bi-search me-1"></i>Search
                    </button>
                    <a href="hotels.php" class="btn btn-outline-secondary" title="Clear">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Country quick-tabs -->
    <div class="country-tabs">
        <a href="hotels.php<?= $filter_checkin ? '?check_in='.urlencode($filter_checkin).'&check_out='.urlencode($filter_checkout) : '' ?>"
           class="country-tab <?= $filter_country === '' ? 'active' : '' ?>">
            All Countries
        </a>
        <?php
        $flags = [
            'United States'  => '🇺🇸',
            'France'         => '🇫🇷',
            'UAE'            => '🇦🇪',
            'Japan'          => '🇯🇵',
            'United Kingdom' => '🇬🇧',
        ];
        foreach ($countries as $c):
            $flag = $flags[$c] ?? '🏨';
            $qs   = '?country=' . urlencode($c)
                  . ($filter_checkin  ? '&check_in='  . urlencode($filter_checkin)  : '')
                  . ($filter_checkout ? '&check_out=' . urlencode($filter_checkout) : '');
        ?>
            <a href="hotels.php<?= $qs ?>"
               class="country-tab <?= $filter_country === $c ? 'active' : '' ?>">
                <span class="flag me-1"><?= $flag ?></span><?= htmlspecialchars($c, ENT_QUOTES) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Results count -->
    <p class="text-muted small mb-3">
        <?= count($hotels) ?> hotel<?= count($hotels) !== 1 ? 's' : '' ?> found
        <?= $filter_country ? 'in <strong>' . htmlspecialchars($filter_country, ENT_QUOTES) . '</strong>' : 'worldwide' ?>
    </p>

    <!-- Hotel cards -->
    <?php if (empty($hotels)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-building-slash" style="font-size:3.5rem; opacity:.35;"></i>
            <p class="mt-3 fw-semibold">No hotels found for this country.</p>
            <a href="hotels.php" class="btn btn-outline-secondary mt-1">Show all hotels</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
        <?php foreach ($hotels as $h):
            $flag      = $flags[$h['country']] ?? '🏨';
            $avg       = round((float)$h['avg_rating'], 1);
            $img_src   = uploaded_image_url($h['image'] ?? null, 'hotel');
            $detail_url = BASE_URL . '/guest/hotel-detail.php?id=' . (int)$h['id']
                        . ($filter_checkin  ? '&check_in='  . urlencode($filter_checkin)  : '')
                        . ($filter_checkout ? '&check_out=' . urlencode($filter_checkout) : '');
        ?>
        <div class="col-lg-4 col-md-6">
            <div class="hotel-card shadow-sm h-100 d-flex flex-column">

                <!-- Image -->
                <?php if ($img_src): ?>
                    <img src="<?= $img_src ?>" class="hotel-img" alt="<?= htmlspecialchars($h['name'], ENT_QUOTES) ?>">
                <?php else: ?>
                    <div class="hotel-img-placeholder">
                        <i class="bi bi-building" style="font-size:5rem; color:#c9a96e; opacity:.7;"></i>
                    </div>
                <?php endif; ?>

                <div class="p-4 d-flex flex-column flex-grow-1">

                    <!-- Location badge -->
                    <div class="mb-2">
                        <span class="badge rounded-pill px-3 py-1"
                              style="background:#f0e8d8; color:#1a1a2e; font-size:.75rem;">
                            <span class="me-1"><?= $flag ?></span>
                            <?= htmlspecialchars($h['city'], ENT_QUOTES) ?>,
                            <?= htmlspecialchars($h['country'], ENT_QUOTES) ?>
                        </span>
                    </div>

                    <!-- Name -->
                    <h5 class="fw-bold mb-1" style="color:#1a1a2e;">
                        <?= htmlspecialchars($h['name'], ENT_QUOTES) ?>
                    </h5>

                    <!-- Stars -->
                    <div class="mb-2">
                        <?php for ($s = 1; $s <= $h['star_rating']; $s++): ?>
                            <i class="bi bi-star-fill star-gold"></i>
                        <?php endfor; ?>
                        <?php if ($avg > 0): ?>
                            <small class="text-muted ms-1">
                                <?= number_format($avg, 1) ?>
                                (<?= (int)$h['review_count'] ?> review<?= $h['review_count'] != 1 ? 's' : '' ?>)
                            </small>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <p class="text-muted small flex-grow-1 mb-3">
                        <?= htmlspecialchars(mb_strimwidth($h['description'] ?? '', 0, 120, '…'), ENT_QUOTES) ?>
                    </p>

                    <!-- Footer row -->
                    <div class="d-flex justify-content-between align-items-center mt-auto pt-2"
                         style="border-top:1px solid #f0e8d8;">
                        <div>
                            <?php if ($h['room_count'] > 0): ?>
                                <div class="fw-bold" style="color:#c9a96e;">
                                    From $<?= number_format((float)$h['price_from'], 0) ?>
                                    <span class="price-from">/ night</span>
                                </div>
                                <div class="text-muted" style="font-size:.78rem;">
                                    <i class="bi bi-door-open me-1"></i><?= (int)$h['room_count'] ?> room<?= $h['room_count'] != 1 ? 's' : '' ?> available
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">No rooms available</span>
                            <?php endif; ?>
                        </div>
                        <a href="<?= $detail_url ?>"
                           class="btn btn-sm fw-semibold px-3"
                           style="background:#1a1a2e; color:#c9a96e; border:none; border-radius:8px;">
                            <i class="bi bi-eye me-1"></i>View Rooms
                        </a>
                    </div>

                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<script>
// Keep check-out min in sync with check-in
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

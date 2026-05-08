<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';

$pdo = get_pdo();

// ── Filters from GET ──────────────────────────────────────────────────────────
$filter_type     = trim($_GET['type']      ?? '');
$filter_max      = trim($_GET['max_price'] ?? '');
$filter_checkin  = trim($_GET['check_in']  ?? '');
$filter_checkout = trim($_GET['check_out'] ?? '');

// ── Pagination ────────────────────────────────────────────────────────────────
$per_page    = 12;
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($current_page - 1) * $per_page;

// ── Build query ───────────────────────────────────────────────────────────────
$where  = ["rooms.status = 'available'"];
$params = [];

$valid_types = ['single', 'double', 'suite', 'deluxe'];
if ($filter_type !== '' && in_array($filter_type, $valid_types, true)) {
    $where[]  = 'rooms.type = ?';
    $params[] = $filter_type;
}

if ($filter_max !== '' && is_numeric($filter_max) && (float)$filter_max > 0) {
    $where[]  = 'rooms.price_per_night <= ?';
    $params[] = (float)$filter_max;
}

$date_filter_active = false;
if ($filter_checkin !== '' && $filter_checkout !== '') {
    $ci = DateTime::createFromFormat('Y-m-d', $filter_checkin);
    $co = DateTime::createFromFormat('Y-m-d', $filter_checkout);
    if ($ci && $co && $co > $ci) {
        $date_filter_active = true;
        $where[]  = "rooms.id NOT IN (
                        SELECT room_id FROM bookings
                        WHERE status NOT IN ('cancelled','completed')
                        AND check_in  < ?
                        AND check_out > ?
                     )";
        $params[] = $filter_checkout;
        $params[] = $filter_checkin;
    }
}

$where_sql = implode(' AND ', $where);

// ── Count total rows for pagination ──────────────────────────────────────────
$count_sql  = "SELECT COUNT(DISTINCT rooms.id)
               FROM rooms
               LEFT JOIN reviews ON reviews.room_id = rooms.id
               WHERE $where_sql";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_rows  = (int)$count_stmt->fetchColumn();
$total_pages = (int)ceil($total_rows / $per_page);
$current_page = min($current_page, max(1, $total_pages));

// ── Fetch rooms ───────────────────────────────────────────────────────────────
$sql = "SELECT rooms.*,
               COALESCE(AVG(reviews.rating), 0)    AS avg_rating,
               COUNT(DISTINCT reviews.id)           AS review_count
        FROM rooms
        LEFT JOIN reviews ON reviews.room_id = rooms.id
        WHERE $where_sql
        GROUP BY rooms.id
        ORDER BY rooms.type
        LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);
$all_params = array_merge($params, [$per_page, $offset]);
$stmt->execute($all_params);
$rooms = $stmt->fetchAll();

// ── Page title & include header ───────────────────────────────────────────────
$page_title = 'Browse Rooms — LuxStay';
require_once __DIR__ . '/../includes/header.php';

// ── Type icon map ─────────────────────────────────────────────────────────────
$type_icons = [
    'single' => 'bi-person',
    'double' => 'bi-people',
    'suite'  => 'bi-star',
    'deluxe' => 'bi-gem',
];

// ── Build pagination URL helper ───────────────────────────────────────────────
function browse_page_url(int $page): string {
    $q = $_GET;
    $q['page'] = $page;
    return '?' . http_build_query($q);
}
?>

<div class="container-fluid px-4 py-4">

    <!-- Page Heading -->
    <div class="row mb-4">
        <div class="col">
            <h2 class="fw-bold mb-0" style="color:#1a1a2e;">
                <i class="bi bi-door-open me-2" style="color:#c9a96e;"></i>Browse Rooms
            </h2>
            <p class="text-muted mt-1">Find your perfect room for an unforgettable stay.</p>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="get" action="" class="row g-3 align-items-end">
                <!-- Room Type -->
                <div class="col-12 col-md-3">
                    <label for="type" class="form-label fw-semibold small">Room Type</label>
                    <select name="type" id="type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach ($valid_types as $t): ?>
                            <option value="<?= $t ?>" <?= $filter_type === $t ? 'selected' : '' ?>>
                                <?= ucfirst($t) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Max Price -->
                <div class="col-12 col-md-2">
                    <label for="max_price" class="form-label fw-semibold small">Max Price / Night ($)</label>
                    <input type="number" name="max_price" id="max_price"
                           class="form-control"
                           min="1" step="1"
                           placeholder="Any"
                           value="<?= htmlspecialchars($filter_max, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- Check-in -->
                <div class="col-12 col-md-3">
                    <label for="check_in" class="form-label fw-semibold small">Check-In</label>
                    <input type="date" name="check_in" id="check_in"
                           class="form-control"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($filter_checkin, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- Check-out -->
                <div class="col-12 col-md-3">
                    <label for="check_out" class="form-label fw-semibold small">Check-Out</label>
                    <input type="date" name="check_out" id="check_out"
                           class="form-control"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                           value="<?= htmlspecialchars($filter_checkout, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- Buttons -->
                <div class="col-12 col-md-1 d-flex gap-2">
                    <button type="submit" class="btn w-100 fw-semibold"
                            style="background:#c9a96e; color:#1a1a2e; border:none;">
                        <i class="bi bi-search"></i>
                    </button>
                    <a href="browse.php" class="btn btn-outline-secondary w-100"
                       title="Clear filters">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Summary -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-muted mb-0 small">
            <?php if ($total_rows === 0): ?>
                No rooms found matching your criteria.
            <?php else: ?>
                Showing
                <strong><?= ($offset + 1) ?></strong>–<strong><?= min($offset + $per_page, $total_rows) ?></strong>
                of <strong><?= $total_rows ?></strong> available room<?= $total_rows !== 1 ? 's' : '' ?>.
                <?php if ($date_filter_active): ?>
                    <span class="badge ms-1" style="background:#c9a96e; color:#1a1a2e;">
                        Availability checked for
                        <?= htmlspecialchars($filter_checkin, ENT_QUOTES, 'UTF-8') ?> →
                        <?= htmlspecialchars($filter_checkout, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </p>
    </div>

    <!-- Room Cards -->
    <?php if (empty($rooms)): ?>
        <div class="text-center py-5">
            <i class="bi bi-door-closed" style="font-size:4rem; color:#c9a96e; opacity:.6;"></i>
            <p class="mt-3 text-muted fs-5">No rooms available for your selected criteria.</p>
            <a href="browse.php" class="btn mt-2 fw-semibold"
               style="background:#c9a96e; color:#1a1a2e; border:none;">
                Clear Filters
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($rooms as $room):
                $avg      = round((float)$room['avg_rating'], 1);
                $rcnt     = (int)$room['review_count'];
                $icon     = $type_icons[$room['type']] ?? 'bi-door-open';
                $img_src  = uploaded_image_url($room['image'] ?? null, 'room');
                $book_url = BASE_URL . '/guest/book.php?id=' . (int)$room['id']
                          . ($date_filter_active
                              ? '&check_in='  . urlencode($filter_checkin)
                                . '&check_out=' . urlencode($filter_checkout)
                              : '');
                $detail_url = BASE_URL . '/guest/room-detail.php?id=' . (int)$room['id']
                          . ($date_filter_active
                              ? '&check_in='  . urlencode($filter_checkin)
                                . '&check_out=' . urlencode($filter_checkout)
                              : '');
            ?>
            <div class="col-lg-4 col-md-6 col-12">
                <div class="card h-100 border-0 shadow-sm room-card"
                     style="border-radius:12px; overflow:hidden; transition:transform .2s, box-shadow .2s;"
                     onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 30px rgba(0,0,0,.15)';"
                     onmouseout="this.style.transform='';this.style.boxShadow='';">

                    <!-- Image / Placeholder -->
                    <?php if ($img_src): ?>
                        <img src="<?= $img_src ?>"
                             alt="Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>"
                             class="card-img-top">
                    <?php else: ?>
                        <div class="room-card-placeholder d-flex align-items-center justify-content-center">
                            <i class="bi <?= $icon ?>" style="font-size:4rem; color:#c9a96e; opacity:.8;"></i>
                        </div>
                    <?php endif; ?>

                    <div class="card-body d-flex flex-column p-4">
                        <!-- Type badge + Room # -->
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge text-uppercase fw-semibold"
                                  style="background:#1a1a2e; color:#c9a96e; font-size:.72rem; letter-spacing:.05em; padding:.35em .7em;">
                                <i class="bi <?= $icon ?> me-1"></i><?= ucfirst($room['type']) ?>
                            </span>
                            <span class="text-muted small">Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <!-- Star Rating -->
                        <div class="d-flex align-items-center gap-1 mb-2">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi bi-star<?= $s <= $avg ? '-fill' : ($s - 0.5 <= $avg ? '-half' : '') ?>"
                                   style="color:#c9a96e; font-size:.85rem;"></i>
                            <?php endfor; ?>
                            <span class="text-muted ms-1" style="font-size:.8rem;">
                                <?= $avg > 0 ? number_format($avg, 1) : 'No ratings' ?>
                                <?= $rcnt > 0 ? "($rcnt)" : '' ?>
                            </span>
                        </div>

                        <!-- Description snippet -->
                        <p class="text-muted small mb-3 flex-grow-1"
                           style="display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden;">
                            <?= htmlspecialchars($room['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <!-- Capacity -->
                        <p class="small text-muted mb-3">
                            <i class="bi bi-people me-1"></i>
                            Up to <strong><?= (int)$room['capacity'] ?></strong> guest<?= $room['capacity'] > 1 ? 's' : '' ?>
                        </p>

                        <!-- Price + Buttons -->
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <div>
                                <span class="fw-bold fs-5" style="color:#1a1a2e;">
                                    $<?= number_format((float)$room['price_per_night'], 2) ?>
                                </span>
                                <span class="text-muted small"> / night</span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="<?= $detail_url ?>"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye me-1"></i>Details
                                </a>
                                <a href="<?= $book_url ?>"
                                   class="btn btn-sm fw-semibold"
                                   style="background:#c9a96e; color:#1a1a2e; border:none;">
                                    <i class="bi bi-calendar-plus me-1"></i>Book Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav class="mt-5" aria-label="Room pagination">
            <ul class="pagination justify-content-center flex-wrap">
                <!-- Previous -->
                <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= browse_page_url($current_page - 1) ?>" aria-label="Previous">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>

                <?php
                $start_p = max(1, $current_page - 2);
                $end_p   = min($total_pages, $current_page + 2);
                if ($start_p > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= browse_page_url(1) ?>">1</a>
                    </li>
                    <?php if ($start_p > 2): ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($p = $start_p; $p <= $end_p; $p++): ?>
                    <li class="page-item <?= $p === $current_page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= browse_page_url($p) ?>"
                           <?= $p === $current_page ? 'aria-current="page"' : '' ?>>
                            <?= $p ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <?php if ($end_p < $total_pages): ?>
                    <?php if ($end_p < $total_pages - 1): ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                    <?php endif; ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= browse_page_url($total_pages) ?>"><?= $total_pages ?></a>
                    </li>
                <?php endif; ?>

                <!-- Next -->
                <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= browse_page_url($current_page + 1) ?>" aria-label="Next">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

</div><!-- /.container-fluid -->

<script>
/* Keep check-out min date in sync with check-in selection */
(function () {
    var ci = document.getElementById('check_in');
    var co = document.getElementById('check_out');
    if (!ci || !co) return;

    function updateCoMin() {
        if (ci.value) {
            var next = new Date(ci.value);
            next.setDate(next.getDate() + 1);
            var y = next.getFullYear();
            var m = String(next.getMonth() + 1).padStart(2, '0');
            var d = String(next.getDate()).padStart(2, '0');
            co.min = y + '-' + m + '-' + d;
            if (co.value && co.value <= ci.value) {
                co.value = co.min;
            }
        }
    }
    ci.addEventListener('change', updateCoMin);
    updateCoMin();
})();
</script>

<style>
.page-item.active .page-link {
    background-color: #c9a96e;
    border-color:     #c9a96e;
    color: #1a1a2e;
}
.page-link {
    color: #1a1a2e;
}
.page-link:hover {
    color: #c9a96e;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

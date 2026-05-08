<?php
require_once __DIR__ . '/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$page_title = 'LuxStay — Luxury Hotel & Resort';
$extra_head  = '<meta name="base-url" content="/luxstay">';

// ── Fetch featured hotels (one per country) ───────────────────────────────────
$pdo = get_pdo();

$featured_hotels = [];
try {
    $stmt = $pdo->query(
        "SELECT h.*,
                COUNT(DISTINCT r.id)         AS room_count,
                MIN(r.price_per_night)       AS price_from,
                COALESCE(AVG(rev.rating), 0) AS avg_rating
         FROM hotels h
         LEFT JOIN rooms   r   ON r.hotel_id = h.id AND r.status = 'available'
         LEFT JOIN reviews rev ON rev.room_id = r.id
         WHERE h.status = 'active'
         GROUP BY h.id
         ORDER BY h.country
         LIMIT 6"
    );
    $featured_hotels = $stmt->fetchAll();
} catch (PDOException $e) {
    $featured_hotels = [];
}

// ── Countries for quick-search ────────────────────────────────────────────────
$countries = [];
try {
    $countries = $pdo->query("SELECT DISTINCT country FROM hotels WHERE status='active' ORDER BY country")
                     ->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {}

// ── Stats ─────────────────────────────────────────────────────────────────────
$total_rooms   = 0;
$happy_guests  = 0;
$total_hotels  = 0;
try {
    $total_rooms  = (int) $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    $happy_guests = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'guest'")->fetchColumn();
    $total_hotels = (int) $pdo->query("SELECT COUNT(*) FROM hotels WHERE status='active'")->fetchColumn();
} catch (PDOException $e) {}

$book_url = isset($_SESSION['user_id']) ? '/luxstay/guest/hotels.php' : '/luxstay/auth/login.php';

include __DIR__ . '/includes/header.php';
?>

<!-- ═══════════════════════════════════════════════════════════════════════════
     HERO SECTION
════════════════════════════════════════════════════════════════════════════ -->
<section class="hero-section">
    <div class="container hero-content">
        <h1 class="display-3 fw-bold mb-3 text-white">
            Experience <span style="color:#c9a96e">Luxury</span> Like Never Before
        </h1>
        <p class="lead mb-4 fs-5 text-white">
            Premium rooms, world-class service, unforgettable memories.
        </p>
        <a href="/luxstay/guest/browse.php"
           class="btn btn-lg me-3 px-4 py-2"
           style="background:#c9a96e; color:#fff; border:none;">
            <i class="bi bi-search me-2"></i>Explore Rooms
        </a>
        <a href="<?= htmlspecialchars($book_url) ?>"
           class="btn btn-lg btn-outline-light px-4 py-2 text-white">
            <i class="bi bi-calendar-check me-2"></i>Book Now
        </a>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════════
     QUICK SEARCH BY COUNTRY
════════════════════════════════════════════════════════════════════════════ -->
<section class="py-5" style="background:#f8f5f0;">
    <div class="container">
        <div class="card border-0 shadow-sm mx-auto"
             style="max-width:900px; border:2px solid #c9a96e !important; border-radius:14px;">
            <div class="card-body p-4">
                <h5 class="card-title text-center mb-4 fw-semibold" style="color:#c9a96e;">
                    <i class="bi bi-globe2 me-2"></i>Find Your Perfect Hotel
                </h5>
                <form action="/luxstay/guest/hotels.php" method="GET">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Country</label>
                            <select name="country" class="form-select">
                                <option value="">All Countries</option>
                                <?php
                                $flags_home = ['United States'=>'🇺🇸','France'=>'🇫🇷','UAE'=>'🇦🇪','Japan'=>'🇯🇵','United Kingdom'=>'🇬🇧'];
                                foreach ($countries as $c):
                                    $f = $flags_home[$c] ?? '🏨';
                                ?>
                                    <option value="<?= htmlspecialchars($c, ENT_QUOTES) ?>">
                                        <?= $f ?> <?= htmlspecialchars($c, ENT_QUOTES) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Check-In</label>
                            <input type="date" name="check_in" class="form-control"
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Check-Out</label>
                            <input type="date" name="check_out" class="form-control"
                                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn w-100 py-2 fw-semibold"
                                    style="background:#c9a96e; color:#fff; border:none;">
                                <i class="bi bi-search me-2"></i>Search Hotels
                            </button>
                        </div>
                    </div>
                </form>
                <!-- Country quick buttons -->
                <div class="d-flex flex-wrap gap-2 mt-3 justify-content-center">
                    <?php foreach ($countries as $c):
                        $f = $flags_home[$c] ?? '🏨';
                    ?>
                        <a href="/luxstay/guest/hotels.php?country=<?= urlencode($c) ?>"
                           class="btn btn-sm btn-outline-secondary rounded-pill" style="font-size:.8rem;">
                            <?= $f ?> <?= htmlspecialchars($c, ENT_QUOTES) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════════
     FEATURED HOTELS
════════════════════════════════════════════════════════════════════════════ -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Our <span style="color:#c9a96e">Properties</span></h2>
            <p class="text-muted">World-class luxury hotels across five countries</p>
        </div>

        <?php if (empty($featured_hotels)): ?>
            <div class="alert alert-info text-center">No hotels available at the moment.</div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($featured_hotels as $h):
                $flag    = $flags_home[$h['country']] ?? '🏨';
                $avg     = round((float)$h['avg_rating'], 1);
                $img_src = uploaded_image_url($h['image'] ?? null, 'hotel');
            ?>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm room-card"
                     style="border-radius:14px; overflow:hidden; position:relative;">
                    <?php if ($img_src): ?>
                        <img src="<?= $img_src ?>" class="hotel-img" alt="<?= htmlspecialchars($h['name'],ENT_QUOTES) ?>">
                    <?php else: ?>
                        <div class="hotel-img-placeholder d-flex align-items-center justify-content-center">
                            <i class="bi bi-building" style="font-size:4rem;color:#c9a96e;opacity:.8;"></i>
                        </div>
                    <?php endif; ?>
                    <span class="badge position-absolute"
                          style="top:12px;left:12px;background:rgba(26,26,46,.82);color:#c9a96e;font-size:.75rem;z-index:1;padding:.4em .8em;">
                        <?= $flag ?> <?= htmlspecialchars($h['city'],ENT_QUOTES) ?>
                    </span>
                    <div class="card-body d-flex flex-column">
                        <div class="mb-1" style="color:#c9a96e;font-size:.8rem;">
                            <?php for ($s = 1; $s <= (int)$h['star_rating']; $s++): ?>
                                <i class="bi bi-star-fill"></i>
                            <?php endfor; ?>
                        </div>
                        <h5 class="fw-bold mb-1" style="color:#1a1a2e;">
                            <?= htmlspecialchars($h['name'],ENT_QUOTES) ?>
                        </h5>
                        <p class="text-muted small flex-grow-1 mb-3">
                            <?= htmlspecialchars(mb_strimwidth($h['description']??'',0,100,'…'),ENT_QUOTES) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <div>
                                <?php if ($h['price_from']): ?>
                                    <span class="fw-bold fs-6" style="color:#c9a96e;">
                                        From $<?= number_format((float)$h['price_from'],0) ?>
                                    </span>
                                    <small class="text-muted"> / night</small>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size:.78rem;">
                                    <i class="bi bi-door-open me-1"></i><?= (int)$h['room_count'] ?> rooms
                                </div>
                            </div>
                            <a href="/luxstay/guest/hotel-detail.php?id=<?= (int)$h['id'] ?>"
                               class="btn btn-sm fw-semibold px-3"
                               style="background:#1a1a2e;color:#c9a96e;border:none;border-radius:8px;">
                                <i class="bi bi-eye me-1"></i>View Hotel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="/luxstay/guest/hotels.php" class="btn btn-outline-secondary px-4">
                View All Hotels <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════════
     WHY CHOOSE US
════════════════════════════════════════════════════════════════════════════ -->
<section class="py-5" style="background:#1a1a2e; color:#fff;">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Why Choose <span style="color:#c9a96e">LuxStay</span>?</h2>
            <p style="color:#aaa;">What sets us apart from the rest</p>
        </div>
        <div class="row g-4 text-center">

            <div class="col-lg-4">
                <div class="p-4 h-100" style="border:1px solid rgba(201,169,110,.3); border-radius:12px;">
                    <div class="mb-3">
                        <i class="bi bi-moon-stars-fill" style="font-size:3rem; color:#c9a96e;"></i>
                    </div>
                    <h5 class="fw-semibold mb-2">Luxury Rooms</h5>
                    <p style="color:#bbb;">
                        Every room is meticulously designed with premium furnishings, high-thread-count
                        linens, and modern amenities to ensure the utmost comfort during your stay.
                    </p>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="p-4 h-100" style="border:1px solid rgba(201,169,110,.3); border-radius:12px;">
                    <div class="mb-3">
                        <i class="bi bi-bell-fill" style="font-size:3rem; color:#c9a96e;"></i>
                    </div>
                    <h5 class="fw-semibold mb-2">24/7 Service</h5>
                    <p style="color:#bbb;">
                        Our dedicated staff is available around the clock to fulfil any request —
                        from room service to concierge assistance — ensuring nothing is ever out
                        of reach.
                    </p>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="p-4 h-100" style="border:1px solid rgba(201,169,110,.3); border-radius:12px;">
                    <div class="mb-3">
                        <i class="bi bi-tag-fill" style="font-size:3rem; color:#c9a96e;"></i>
                    </div>
                    <h5 class="fw-semibold mb-2">Best Price Guarantee</h5>
                    <p style="color:#bbb;">
                        Book directly with us and we guarantee the best available rate. Found a
                        lower price elsewhere? We'll match it — no questions asked.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════════
     STATS BAR
════════════════════════════════════════════════════════════════════════════ -->
<section class="py-5" style="background:#c9a96e; color:#fff;">
    <div class="container">
        <div class="row g-4 text-center">

            <div class="col-6 col-md-3">
                <div class="py-2">
                    <div class="display-5 fw-bold"><?= $total_rooms ?>+</div>
                    <div class="mt-1 text-uppercase" style="letter-spacing:.1em; font-size:.85rem;">
                        Total Rooms
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="py-2">
                    <div class="display-5 fw-bold"><?= $happy_guests ?>+</div>
                    <div class="mt-1 text-uppercase" style="letter-spacing:.1em; font-size:.85rem;">
                        Happy Guests
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="py-2">
                    <div class="display-5 fw-bold">Since 2010</div>
                    <div class="mt-1 text-uppercase" style="letter-spacing:.1em; font-size:.85rem;">
                        Years of Service
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="py-2">
                    <div class="display-5 fw-bold">25+</div>
                    <div class="mt-1 text-uppercase" style="letter-spacing:.1em; font-size:.85rem;">
                        Awards Won
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Hover lift effect for room cards -->
<style>
    .room-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 28px rgba(0,0,0,.15) !important;
    }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>

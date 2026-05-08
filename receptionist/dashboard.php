<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role(['receptionist', 'admin']);

$pdo = get_pdo();

// ── Today's Overview metrics ──────────────────────────────────────────────────

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings
     WHERE check_in = CURDATE() AND status IN ('confirmed','pending')"
);
$metric_arrivals = (int) $stmt->fetchColumn();

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings
     WHERE check_out = CURDATE() AND status = 'checked_in'"
);
$metric_departures = (int) $stmt->fetchColumn();

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'checked_in'"
);
$metric_checked_in = (int) $stmt->fetchColumn();

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings WHERE status = 'pending'"
);
$metric_pending = (int) $stmt->fetchColumn();

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings
     WHERE check_in < CURDATE() AND check_out > CURDATE()
       AND status = 'checked_in'"
);
$metric_stayovers = (int) $stmt->fetchColumn();

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM bookings
     WHERE check_in = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
       AND status IN ('confirmed', 'pending')"
);
$metric_tomorrow_arrivals = (int) $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'");
$metric_room_inventory = (int) $stmt->fetchColumn();
$metric_occupancy_tonight = $metric_room_inventory > 0
    ? round(($metric_checked_in / $metric_room_inventory) * 100, 1)
    : 0.0;

// ── Today's Arrivals ─────────────────────────────────────────────────────────

$arrivals = $pdo->query(
    "SELECT b.*, u.name AS guest_name, u.phone, r.room_number, r.type
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN rooms  r ON b.room_id  = r.id
     WHERE b.check_in = CURDATE()
       AND b.status IN ('confirmed','pending')
     ORDER BY b.created_at"
)->fetchAll();

// ── Today's Departures ───────────────────────────────────────────────────────

$departures = $pdo->query(
    "SELECT b.*, u.name AS guest_name, r.room_number
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN rooms  r ON b.room_id  = r.id
     WHERE b.check_out = CURDATE()
       AND b.status = 'checked_in'
     ORDER BY b.created_at"
)->fetchAll();

// ── Status badge helper ───────────────────────────────────────────────────────

function status_badge(string $status): string {
    $map = [
        'pending'    => 'warning',
        'confirmed'  => 'info',
        'checked_in' => 'primary',
        'completed'  => 'success',
        'cancelled'  => 'danger',
    ];
    $color = $map[$status] ?? 'secondary';
    $label = ucfirst(str_replace('_', ' ', $status));
    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}

$page_title = 'Receptionist Dashboard — LuxStay';
$csrf = csrf_token();
$return_here = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/receptionist/dashboard.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-4 py-4">

    <!-- Page heading -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0" style="color:#1a1a2e;">
                <i class="bi bi-speedometer2 me-2" style="color:#c9a96e;"></i>Receptionist Dashboard
            </h2>
            <small class="text-muted">
                <?= date('l, d F Y') ?> &mdash; logged in as
                <strong><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            </small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/receptionist/bookings.php" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-journal-text me-1"></i>All Bookings
            </a>
            <a href="<?= BASE_URL ?>/receptionist/calendar.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-calendar3 me-1"></i>Calendar
            </a>
        </div>
    </div>

    <!-- ── Metric Cards ──────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">

        <!-- Arrivals -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #0d6efd !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#e8f0fe;">
                        <i class="bi bi-box-arrow-in-right fs-4" style="color:#0d6efd;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= $metric_arrivals ?></div>
                        <div class="text-muted small">Today's Arrivals</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Departures -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #198754 !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#e8f5e9;">
                        <i class="bi bi-box-arrow-right fs-4" style="color:#198754;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= $metric_departures ?></div>
                        <div class="text-muted small">Today's Departures</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Currently Checked In -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #c9a96e !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#fdf6ec;">
                        <i class="bi bi-house-door-fill fs-4" style="color:#c9a96e;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= $metric_checked_in ?></div>
                        <div class="text-muted small">Currently Checked In</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Confirmations -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #ffc107 !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#fffbea;">
                        <i class="bi bi-hourglass-split fs-4" style="color:#ffc107;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= $metric_pending ?></div>
                        <div class="text-muted small">Pending Confirmations</div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /row metrics -->

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #6f42c1 !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#f3e8ff;">
                        <i class="bi bi-moon-stars fs-4" style="color:#6f42c1;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= $metric_stayovers ?></div>
                        <div class="text-muted small">Stayovers Tonight</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #20c997 !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#e8fff8;">
                        <i class="bi bi-calendar-event fs-4" style="color:#20c997;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= $metric_tomorrow_arrivals ?></div>
                        <div class="text-muted small">Tomorrow's Arrivals</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #0dcaf0 !important;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:52px;height:52px;background:#e8f8fc;">
                        <i class="bi bi-bar-chart fs-4" style="color:#0dcaf0;"></i>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold lh-1" style="color:#1a1a2e;"><?= number_format($metric_occupancy_tonight, 1) ?>%</div>
                        <div class="text-muted small">Occupied Right Now</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Today's Arrivals Table ────────────────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header text-white fw-semibold py-3" style="background:#1a1a2e;">
            <i class="bi bi-box-arrow-in-right me-2" style="color:#c9a96e;"></i>
            Today's Arrivals
            <span class="badge bg-primary ms-2"><?= count($arrivals) ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($arrivals)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-calendar-x d-block mb-2 fs-2"></i>
                    No arrivals scheduled for today.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Guest Name</th>
                                <th>Phone</th>
                                <th>Room #</th>
                                <th>Type</th>
                                <th class="text-center">Guests</th>
                                <th class="text-end">Total Price</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($arrivals as $row): ?>
                                <tr>
                                    <td>
                                        <i class="bi bi-person-circle me-1 text-muted"></i>
                                        <?= htmlspecialchars($row['guest_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($row['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td class="text-capitalize"><?= htmlspecialchars($row['type'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center"><?= (int) $row['guests'] ?></td>
                                    <td class="text-end fw-semibold">$<?= number_format($row['total_price'], 2) ?></td>
                                    <td class="text-center"><?= status_badge($row['status']) ?></td>
                                    <td class="text-center">
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <form method="post" action="<?= BASE_URL ?>/receptionist/update-status.php" class="d-inline">
                                                <input type="hidden" name="csrf_token"  value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="booking_id"  value="<?= (int) $row['id'] ?>">
                                                <input type="hidden" name="new_status"  value="confirmed">
                                                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($return_here, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-check-circle me-1"></i>Confirm
                                                </button>
                                            </form>
                                        <?php elseif ($row['status'] === 'confirmed'): ?>
                                            <form method="post" action="<?= BASE_URL ?>/receptionist/update-status.php" class="d-inline">
                                                <input type="hidden" name="csrf_token"  value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="booking_id"  value="<?= (int) $row['id'] ?>">
                                                <input type="hidden" name="new_status"  value="checked_in">
                                                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($return_here, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-door-open me-1"></i>Check In
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Today's Departures Table ──────────────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header text-white fw-semibold py-3" style="background:#1a1a2e;">
            <i class="bi bi-box-arrow-right me-2" style="color:#c9a96e;"></i>
            Today's Departures
            <span class="badge bg-success ms-2"><?= count($departures) ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($departures)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-calendar-check d-block mb-2 fs-2"></i>
                    No check-outs scheduled for today.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Guest Name</th>
                                <th>Room #</th>
                                <th>Check-in Date</th>
                                <th class="text-end">Total Price</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departures as $row): ?>
                                <tr>
                                    <td>
                                        <i class="bi bi-person-circle me-1 text-muted"></i>
                                        <?= htmlspecialchars($row['guest_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($row['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($row['check_in'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-end fw-semibold">$<?= number_format($row['total_price'], 2) ?></td>
                                    <td class="text-center">
                                        <form method="post" action="<?= BASE_URL ?>/receptionist/update-status.php" class="d-inline">
                                            <input type="hidden" name="csrf_token"  value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="booking_id"  value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="new_status"  value="completed">
                                            <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($return_here, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check2-all me-1"></i>Check Out
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /container-fluid -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

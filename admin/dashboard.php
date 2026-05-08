<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo = get_pdo();
$today = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');

// ── Metric 1: Total Bookings ──────────────────────────────────────────────────
$stmt = $pdo->query('SELECT COUNT(*) FROM bookings');
$total_bookings = (int)$stmt->fetchColumn();

// ── Metric 2: Revenue This Month ─────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_price),0) FROM bookings
    WHERE check_in BETWEEN ? AND ?
    AND status != 'cancelled'");
$stmt->execute([$month_start, $month_end]);
$revenue_month = (float)$stmt->fetchColumn();

// ── Metric 3: Rooms Occupied Today ───────────────────────────────────────────
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT room_id) FROM bookings
    WHERE check_in <= ? AND check_out > ?
    AND status IN ('confirmed','checked_in')");
$stmt->execute([$today, $today]);
$rooms_occupied = (int)$stmt->fetchColumn();

// ── Metric 4: Total Guests ────────────────────────────────────────────────────
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'guest'");
$total_users = (int)$stmt->fetchColumn();

// ── Additional operational metrics ────────────────────────────────────────────
$stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
$pending_bookings = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings
    WHERE check_in BETWEEN ? AND ?
    AND status = 'cancelled'");
$stmt->execute([$month_start, $month_end]);
$cancelled_month = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(AVG(total_price),0) FROM bookings
    WHERE check_in BETWEEN ? AND ?
    AND status != 'cancelled'");
$stmt->execute([$month_start, $month_end]);
$avg_booking_value = (float)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'");
$total_rooms = (int)$stmt->fetchColumn();
$occupancy_rate = $total_rooms > 0 ? round(($rooms_occupied / $total_rooms) * 100, 1) : 0.0;

// ── Monthly Revenue: last 6 months ───────────────────────────────────────────
$chart_labels = [];
$chart_values = [];
$latest_booking_month = $pdo->query("SELECT MAX(check_in) FROM bookings")->fetchColumn();
$chart_anchor = $latest_booking_month ? strtotime((string)$latest_booking_month) : time();
$rev_stmt = $pdo->prepare("SELECT COALESCE(SUM(total_price),0) FROM bookings
    WHERE check_in BETWEEN ? AND ? AND status != 'cancelled'");

for ($i = 5; $i >= 0; $i--) {
    $ts    = strtotime("-{$i} months", $chart_anchor);
    $label = date('M Y', $ts);
    $rev_stmt->execute([date('Y-m-01', $ts), date('Y-m-t', $ts)]);
    $val = (float)$rev_stmt->fetchColumn();
    $chart_labels[] = $label;
    $chart_values[] = $val;
}

// ── Recent Bookings (last 10) ─────────────────────────────────────────────────
$recent_stmt = $pdo->query(
    "SELECT b.*, u.name AS guest_name, r.room_number, r.type
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN rooms  r ON b.room_id  = r.id
     ORDER BY b.created_at DESC
     LIMIT 10"
);
$recent_bookings = $recent_stmt->fetchAll();

// ── Status badge helper ───────────────────────────────────────────────────────
function booking_badge(string $status): string {
    $map = [
        'pending'    => 'warning text-dark',
        'confirmed'  => 'info text-dark',
        'checked_in' => 'primary',
        'completed'  => 'success',
        'cancelled'  => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . ' badge-status">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

$page_title   = 'Admin Dashboard — LuxStay';
$admin_layout = true;
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Sidebar overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="d-flex">
    <!-- ═══════════════════ SIDEBAR ═══════════════════ -->
    <nav class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?= BASE_URL ?>/" class="text-decoration-none">
                <span class="sidebar-brand-text"><i class="bi bi-building me-2"></i>LuxStay</span>
            </a>
            <small class="text-white-50 d-block mt-1" style="font-size:.7rem;">Admin Panel</small>
        </div>

        <span class="sidebar-section-label">Main</span>
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/dashboard.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/hotels.php">
            <i class="bi bi-globe2"></i> Hotels
        </a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/rooms.php">
            <i class="bi bi-door-open"></i> Rooms
        </a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/users.php">
            <i class="bi bi-people"></i> Users
        </a>

        <span class="sidebar-section-label">Operations</span>
        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/dashboard.php">
            <i class="bi bi-journal-text"></i> Receptionist View
        </a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/calendar.php">
            <i class="bi bi-calendar3"></i> Booking Calendar
        </a>

        <div class="sidebar-footer">
            <a class="nav-link text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </nav>

    <!-- ═══════════════════ MAIN CONTENT ═══════════════════ -->
    <main class="admin-content flex-grow-1">

        <!-- Topbar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary" id="sidebar-toggle" aria-label="Toggle sidebar">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="admin-page-title">
                    <i class="bi bi-speedometer2 me-2" style="color:var(--accent);"></i>Dashboard
                </h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/admin/calendar.php" class="btn btn-sm btn-gold">
                    <i class="bi bi-calendar3 me-1"></i>Booking Calendar
                </a>
                <div class="text-muted small">
                    <i class="bi bi-calendar3 me-1"></i><?= date('l, F j, Y') ?>
                </div>
            </div>
        </div>

        <!-- ── Metric Cards ── -->
        <div class="row g-4 mb-4">
            <!-- Total Bookings -->
            <div class="col-lg-3 col-md-6">
                <div class="metric-card metric-primary h-100">
                    <div class="metric-icon" style="background:rgba(26,26,46,.1);color:#1a1a2e;">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="metric-value" style="color:#1a1a2e;">
                        <?= number_format($total_bookings) ?>
                    </div>
                    <div class="metric-label">Total Bookings</div>
                </div>
            </div>

            <!-- Revenue This Month -->
            <div class="col-lg-3 col-md-6">
                <div class="metric-card metric-accent h-100">
                    <div class="metric-icon">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div class="metric-value">
                        $<?= number_format($revenue_month, 2) ?>
                    </div>
                    <div class="metric-label">Revenue This Month</div>
                </div>
            </div>

            <!-- Rooms Occupied -->
            <div class="col-lg-3 col-md-6">
                <div class="metric-card metric-info h-100">
                    <div class="metric-icon" style="background:rgba(13,202,240,.1);color:#0dcaf0;">
                        <i class="bi bi-door-open-fill"></i>
                    </div>
                    <div class="metric-value" style="color:#0a8fa3;">
                        <?= number_format($rooms_occupied) ?>
                    </div>
                    <div class="metric-label">Rooms Occupied Today</div>
                </div>
            </div>

            <!-- Total Guests -->
            <div class="col-lg-3 col-md-6">
                <div class="metric-card metric-success h-100">
                    <div class="metric-icon" style="background:rgba(25,135,84,.1);color:#198754;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="metric-value" style="color:#198754;">
                        <?= number_format($total_users) ?>
                    </div>
                    <div class="metric-label">Total Guests</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(255,193,7,.12);color:#b78103;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div class="metric-value" style="color:#1a1a2e;"><?= number_format($pending_bookings) ?></div>
                    <div class="metric-label">Pending Bookings</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(13,202,240,.12);color:#0a8fa3;">
                        <i class="bi bi-percent"></i>
                    </div>
                    <div class="metric-value" style="color:#0a8fa3;"><?= number_format($occupancy_rate, 1) ?>%</div>
                    <div class="metric-label">Occupancy Today</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(220,53,69,.12);color:#b02a37;">
                        <i class="bi bi-x-octagon"></i>
                    </div>
                    <div class="metric-value" style="color:#b02a37;"><?= number_format($cancelled_month) ?></div>
                    <div class="metric-label">Cancelled This Month</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(201,169,110,.12);color:#c9a96e;">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div class="metric-value" style="color:#c9a96e;">$<?= number_format($avg_booking_value, 2) ?></div>
                    <div class="metric-label">Avg Booking Value</div>
                </div>
            </div>
        </div>


        <!-- ── Revenue Chart ── -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="bi bi-bar-chart-line me-2" style="color:var(--accent);"></i>
                        Monthly Revenue — Latest Booking Months
                    </div>
                    <canvas id="revenue-chart"
                            height="100"
                            data-labels="<?= htmlspecialchars(json_encode($chart_labels), ENT_QUOTES) ?>"
                            data-values="<?= htmlspecialchars(json_encode($chart_values), ENT_QUOTES) ?>">
                    </canvas>
                </div>
            </div>
        </div>

        <!-- ── Recent Bookings ── -->
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color:var(--primary);">
                    <i class="bi bi-clock-history me-2" style="color:var(--accent);"></i>Recent Bookings
                </h5>
                <a href="<?= BASE_URL ?>/receptionist/bookings.php" class="btn btn-sm btn-gold">
                    View All <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive-wrapper">
                <table class="luxstay-table w-100">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Type</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_bookings)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox d-block mb-2" style="font-size:2rem;opacity:.35;"></i>
                                    No bookings found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_bookings as $b): ?>
                                <tr>
                                    <td><span class="fw-semibold text-muted">#<?= (int)$b['id'] ?></span></td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($b['guest_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($b['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td>
                                        <span class="room-type-badge type-<?= htmlspecialchars($b['type'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(ucfirst($b['type']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars(date('M j, Y', strtotime($b['check_in'])), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(date('M j, Y', strtotime($b['check_out'])), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="fw-semibold" style="color:var(--accent);">
                                        $<?= number_format((float)$b['total_price'], 2) ?>
                                    </td>
                                    <td><?= booking_badge($b['status']) ?></td>
                                    <td class="actions-cell">
                                        <a href="<?= BASE_URL ?>/receptionist/bookings.php?id=<?= (int)$b['id'] ?>"
                                           class="btn btn-sm btn-outline-secondary btn-action"
                                           title="Manage booking">
                                            <i class="bi bi-pencil-square"></i><span class="btn-label"> Manage</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>

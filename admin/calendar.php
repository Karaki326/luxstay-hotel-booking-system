<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('admin');

$pdo = get_pdo();

$month_param = trim($_GET['month'] ?? date('Y-m'));
$month_start = DateTime::createFromFormat('!Y-m-d', $month_param . '-01') ?: new DateTime('first day of this month');
$month_end = (clone $month_start)->modify('last day of this month');
$grid_start = (clone $month_start)->modify('Sunday this week');
$grid_end = (clone $month_end)->modify('Saturday this week');
$next_month = (clone $month_start)->modify('+1 month')->format('Y-m');
$prev_month = (clone $month_start)->modify('-1 month')->format('Y-m');

$stmt = $pdo->prepare(
    "SELECT b.id, b.check_in, b.check_out, b.status, b.guests, b.total_price,
            u.name AS guest_name,
            r.room_number,
            h.name AS hotel_name
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN rooms r ON r.id = b.room_id
     JOIN hotels h ON h.id = r.hotel_id
     WHERE b.check_in <= :range_end
       AND b.check_out >= :range_start
       AND b.status != 'cancelled'
     ORDER BY b.check_in, r.room_number"
);
$stmt->execute([
    ':range_start' => $grid_start->format('Y-m-d'),
    ':range_end' => $grid_end->format('Y-m-d'),
]);
$bookings = $stmt->fetchAll();

$days = [];
$cursor = clone $grid_start;
while ($cursor <= $grid_end) {
    $iso = $cursor->format('Y-m-d');
    $days[$iso] = [
        'date' => clone $cursor,
        'arrivals' => [],
        'departures' => [],
        'in_house' => [],
    ];
    $cursor->modify('+1 day');
}

foreach ($bookings as $booking) {
    $arrive = $booking['check_in'];
    $depart = $booking['check_out'];

    if (isset($days[$arrive])) {
        $days[$arrive]['arrivals'][] = $booking;
    }
    if (isset($days[$depart])) {
        $days[$depart]['departures'][] = $booking;
    }

    $stay_cursor = new DateTime(max($booking['check_in'], $grid_start->format('Y-m-d')));
    $stay_end = new DateTime(min($booking['check_out'], $grid_end->format('Y-m-d')));
    while ($stay_cursor < $stay_end) {
        $iso = $stay_cursor->format('Y-m-d');
        if (isset($days[$iso])) {
            $days[$iso]['in_house'][] = $booking;
        }
        $stay_cursor->modify('+1 day');
    }
}

$month_arrivals = 0;
$month_departures = 0;
$peak_occupancy = 0;
$occupied_room_nights = 0;
foreach ($days as $iso => $day) {
    $in_selected_month = $day['date']->format('Y-m') === $month_start->format('Y-m');
    if (!$in_selected_month) {
        continue;
    }

    $month_arrivals += count($day['arrivals']);
    $month_departures += count($day['departures']);
    $occupancy = count($day['in_house']);
    $peak_occupancy = max($peak_occupancy, $occupancy);
    $occupied_room_nights += $occupancy;
}

$room_count = (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn();
$days_in_month = (int) $month_end->format('j');
$occupancy_rate = ($room_count > 0 && $days_in_month > 0)
    ? round(($occupied_room_nights / ($room_count * $days_in_month)) * 100, 1)
    : 0.0;

function admin_calendar_badge(string $status): string
{
    $map = [
        'pending' => 'warning text-dark',
        'confirmed' => 'info text-dark',
        'checked_in' => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $status)), ENT_QUOTES, 'UTF-8') . '</span>';
}

$page_title = 'Booking Calendar - Admin';
$admin_layout = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="d-flex">
    <nav class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?= BASE_URL ?>/" class="text-decoration-none">
                <span class="sidebar-brand-text"><i class="bi bi-building me-2"></i>LuxStay</span>
            </a>
            <small class="text-white-50 d-block mt-1" style="font-size:.7rem;">Admin Panel</small>
        </div>

        <span class="sidebar-section-label">Main</span>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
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
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/calendar.php">
            <i class="bi bi-calendar3"></i> Booking Calendar
        </a>

        <div class="sidebar-footer">
            <a class="nav-link text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </nav>

    <main class="admin-content flex-grow-1">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary" id="sidebar-toggle" aria-label="Toggle sidebar">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="admin-page-title">
                    <i class="bi bi-calendar3 me-2" style="color:var(--accent);"></i>Booking Calendar
                </h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/admin/calendar.php?month=<?= htmlspecialchars($prev_month, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn btn-sm btn-outline-secondary" title="Previous month">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <div class="px-3 py-2 rounded-3 border bg-white fw-semibold">
                    <?= htmlspecialchars($month_start->format('F Y'), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <a href="<?= BASE_URL ?>/admin/calendar.php?month=<?= htmlspecialchars($next_month, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn btn-sm btn-outline-secondary" title="Next month">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(25,135,84,.12);color:#198754;">
                        <i class="bi bi-box-arrow-in-right"></i>
                    </div>
                    <div class="metric-value" style="color:#1a1a2e;"><?= number_format($month_arrivals) ?></div>
                    <div class="metric-label">Arrivals This Month</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(220,53,69,.12);color:#b02a37;">
                        <i class="bi bi-box-arrow-right"></i>
                    </div>
                    <div class="metric-value" style="color:#1a1a2e;"><?= number_format($month_departures) ?></div>
                    <div class="metric-label">Departures This Month</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(13,202,240,.12);color:#0a8fa3;">
                        <i class="bi bi-door-open-fill"></i>
                    </div>
                    <div class="metric-value" style="color:#1a1a2e;"><?= number_format($peak_occupancy) ?></div>
                    <div class="metric-label">Peak Rooms Occupied</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-icon" style="background:rgba(201,169,110,.12);color:#c9a96e;">
                        <i class="bi bi-percent"></i>
                    </div>
                    <div class="metric-value" style="color:#1a1a2e;"><?= number_format($occupancy_rate, 1) ?>%</div>
                    <div class="metric-label">Occupancy Rate</div>
                </div>
            </div>
        </div>

        <div class="staff-calendar-weekdays text-center small text-muted fw-semibold mb-2">
            <div>Sunday</div><div>Monday</div><div>Tuesday</div><div>Wednesday</div><div>Thursday</div><div>Friday</div><div>Saturday</div>
        </div>

        <div class="staff-calendar-grid">
            <?php foreach ($days as $day): ?>
                <?php
                $iso = $day['date']->format('Y-m-d');
                $is_other_month = $day['date']->format('Y-m') !== $month_start->format('Y-m');
                $is_today = $iso === date('Y-m-d');
                $visible_movements = array_slice(array_merge($day['arrivals'], $day['departures']), 0, 3);
                ?>
                <div class="staff-calendar-cell">
                    <div class="card border-0 shadow-sm h-100 <?= $is_today ? 'border border-warning' : '' ?>"
                         style="min-height:220px; background:<?= $is_other_month ? '#f8f9fa' : '#fff' ?>;">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="fw-bold" style="color:#1a1a2e;"><?= $day['date']->format('j') ?></div>
                                <?php if ($is_today): ?>
                                    <span class="badge bg-warning text-dark">Today</span>
                                <?php endif; ?>
                            </div>

                            <div class="small mb-2">
                                <div class="text-success fw-semibold">Arrivals: <?= count($day['arrivals']) ?></div>
                                <div class="text-primary fw-semibold">In House: <?= count($day['in_house']) ?></div>
                                <div class="text-danger fw-semibold">Departures: <?= count($day['departures']) ?></div>
                            </div>

                            <?php foreach ($visible_movements as $booking): ?>
                                <?php $is_arrival = $booking['check_in'] === $iso; ?>
                                <a href="<?= BASE_URL ?>/receptionist/bookings.php?id=<?= (int) $booking['id'] ?>"
                                   class="d-block small rounded-2 px-2 py-1 mb-1 text-decoration-none"
                                   style="background:<?= $is_arrival ? '#e8f5e9' : '#f8d7da' ?>; color:<?= $is_arrival ? '#0f5132' : '#842029' ?>;">
                                    <?= $is_arrival ? 'Arrive' : 'Depart' ?>:
                                    <?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?>
                                    <span class="d-block text-muted">
                                        Room <?= htmlspecialchars($booking['room_number'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= htmlspecialchars($booking['hotel_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?= admin_calendar_badge($booking['status']) ?>
                                </a>
                            <?php endforeach; ?>

                            <?php if (count($day['arrivals']) + count($day['departures']) > 3): ?>
                                <div class="small text-muted mt-1">
                                    +<?= (count($day['arrivals']) + count($day['departures'])) - 3 ?> more movements
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

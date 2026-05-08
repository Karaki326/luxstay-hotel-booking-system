<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role(['receptionist', 'admin']);

$pdo = get_pdo();

$month_param = trim($_GET['month'] ?? date('Y-m'));
$month_start = DateTime::createFromFormat('Y-m-d', $month_param . '-01') ?: new DateTime('first day of this month');
$month_start->setTime(0, 0, 0);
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
     WHERE b.check_in <= :month_end
       AND b.check_out >= :month_start
       AND b.status NOT IN ('cancelled')
     ORDER BY b.check_in, r.room_number"
);
$stmt->execute([
    ':month_start' => $grid_start->format('Y-m-d'),
    ':month_end' => $grid_end->format('Y-m-d'),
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
foreach ($days as $day) {
    if ($day['date']->format('Y-m') !== $month_start->format('Y-m')) {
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

$page_title = 'Booking Calendar - LuxStay';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="color:#1a1a2e;">
                <i class="bi bi-calendar3 me-2" style="color:#c9a96e;"></i>Booking Calendar
            </h2>
            <div class="text-muted small">Operational view for arrivals, departures, and in-house guests.</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= BASE_URL ?>/receptionist/calendar.php?month=<?= htmlspecialchars($prev_month, ENT_QUOTES, 'UTF-8') ?>"
               class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-chevron-left"></i>
            </a>
            <div class="px-3 py-2 rounded-3 border bg-white fw-semibold">
                <?= htmlspecialchars($month_start->format('F Y'), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <a href="<?= BASE_URL ?>/receptionist/calendar.php?month=<?= htmlspecialchars($next_month, ENT_QUOTES, 'UTF-8') ?>"
               class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Arrivals This Month</div>
                    <div class="fs-3 fw-bold" style="color:#1a1a2e;"><?= number_format($month_arrivals) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Departures This Month</div>
                    <div class="fs-3 fw-bold" style="color:#1a1a2e;"><?= number_format($month_departures) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Peak Rooms Occupied</div>
                    <div class="fs-3 fw-bold" style="color:#1a1a2e;"><?= number_format($peak_occupancy) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Occupancy Rate</div>
                    <div class="fs-3 fw-bold" style="color:#1a1a2e;"><?= number_format($occupancy_rate, 1) ?>%</div>
                </div>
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
            $is_other_month = $day['date']->format('m') !== $month_start->format('m');
            $is_today = $iso === date('Y-m-d');
            ?>
            <div class="staff-calendar-cell">
                <div class="card border-0 shadow-sm h-100 <?= $is_today ? 'border border-warning' : '' ?>"
                     style="min-height:210px; background:<?= $is_other_month ? '#f8f9fa' : '#fff' ?>;">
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

                        <?php foreach (array_slice($day['arrivals'], 0, 2) as $booking): ?>
                            <div class="small rounded-2 px-2 py-1 mb-1" style="background:#e8f5e9; color:#0f5132;">
                                Arrive: <?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="d-block text-muted">Room <?= htmlspecialchars($booking['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>

                        <?php foreach (array_slice($day['departures'], 0, 2) as $booking): ?>
                            <div class="small rounded-2 px-2 py-1 mb-1" style="background:#f8d7da; color:#842029;">
                                Depart: <?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="d-block text-muted">Room <?= htmlspecialchars($booking['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        <?php endforeach; ?>

                        <?php if (count($day['arrivals']) + count($day['departures']) > 4): ?>
                            <div class="small text-muted mt-1">
                                +<?= (count($day['arrivals']) + count($day['departures'])) - 4 ?> more movements
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

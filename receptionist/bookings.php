<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role(['receptionist', 'admin']);

$pdo = get_pdo();

// ── Pagination & filter inputs ────────────────────────────────────────────────

$per_page   = 12;
$page       = max(1, (int) ($_GET['page'] ?? 1));
$offset     = ($page - 1) * $per_page;

$search     = trim($_GET['search']   ?? '');
$filter_status = $_GET['status']     ?? '';
$date_from  = $_GET['date_from']     ?? '';
$date_to    = $_GET['date_to']       ?? '';

$valid_statuses = ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled'];

// ── Build dynamic WHERE clauses ───────────────────────────────────────────────

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]           = "(u.name LIKE :search OR r.room_number LIKE :search2)";
    $params[':search']  = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
}

if ($filter_status !== '' && in_array($filter_status, $valid_statuses, true)) {
    $where[]           = 'b.status = :status';
    $params[':status'] = $filter_status;
}

if ($date_from !== '') {
    $where[]              = 'b.check_in >= :date_from';
    $params[':date_from'] = $date_from;
}

if ($date_to !== '') {
    $where[]            = 'b.check_out <= :date_to';
    $params[':date_to'] = $date_to;
}

$where_sql = implode(' AND ', $where);

// ── Count total for pagination ────────────────────────────────────────────────

$count_sql  = "SELECT COUNT(*)
               FROM bookings b
               JOIN users u ON b.user_id = u.id
               JOIN rooms  r ON b.room_id  = r.id
               WHERE {$where_sql}";

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_rows  = (int) $count_stmt->fetchColumn();
$total_pages = (int) ceil($total_rows / $per_page);
$page        = min($page, max(1, $total_pages));

// ── Fetch bookings ────────────────────────────────────────────────────────────

$data_sql = "SELECT b.*, u.name AS guest_name, u.email,
                    r.room_number, r.type
             FROM bookings b
             JOIN users u ON b.user_id = u.id
             JOIN rooms  r ON b.room_id  = r.id
             WHERE {$where_sql}
             ORDER BY b.created_at DESC
             LIMIT :limit OFFSET :offset";

$data_stmt = $pdo->prepare($data_sql);
foreach ($params as $key => $val) {
    $data_stmt->bindValue($key, $val);
}
$data_stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
$data_stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
$data_stmt->execute();
$bookings = $data_stmt->fetchAll();

// ── Helpers ───────────────────────────────────────────────────────────────────

function status_badge_b(string $status): string {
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

function nights_between(string $check_in, string $check_out): int {
    $d1 = new DateTime($check_in);
    $d2 = new DateTime($check_out);
    return max(0, (int) $d1->diff($d2)->days);
}

// Build query-string helper for pagination links (preserves filters)
function paginate_qs(array $overrides = []): string {
    $base = array_filter([
        'search'    => $_GET['search']    ?? '',
        'status'    => $_GET['status']    ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to'   => $_GET['date_to']   ?? '',
        'page'      => $_GET['page']      ?? 1,
    ], fn($v) => $v !== '');
    return http_build_query(array_merge($base, $overrides));
}

$csrf        = csrf_token();
$return_here = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/receptionist/bookings.php');
$page_title  = 'All Bookings — LuxStay';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-4 py-4">

    <!-- Page heading -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0" style="color:#1a1a2e;">
                <i class="bi bi-journal-text me-2" style="color:#c9a96e;"></i>All Bookings
            </h2>
            <span class="text-muted small">
                <?= number_format($total_rows) ?> booking<?= $total_rows !== 1 ? 's' : '' ?> found
            </span>
        </div>
        <a href="<?= BASE_URL ?>/receptionist/calendar.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-calendar3 me-1"></i>Open Calendar
        </a>
    </div>

    <!-- ── Filter Bar ──────────────────────────────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="get" action="" class="row g-2 align-items-end">

                <!-- Search -->
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold mb-1">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Guest name or room number"
                               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <!-- Status filter -->
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <?php foreach ($valid_statuses as $s): ?>
                            <option value="<?= $s ?>"
                                <?= $filter_status === $s ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $s)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date From -->
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Check-in From</label>
                    <input type="date"
                           name="date_from"
                           class="form-control form-control-sm"
                           value="<?= htmlspecialchars($date_from, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- Date To -->
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Check-out To</label>
                    <input type="date"
                           name="date_to"
                           class="form-control form-control-sm"
                           value="<?= htmlspecialchars($date_to, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <!-- Buttons -->
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="<?= BASE_URL ?>/receptionist/bookings.php"
                       class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>

            </form>
        </div>
    </div>

    <!-- ── Bookings Table ──────────────────────────────────────────────────── -->
    <div class="card border-0 shadow-sm">
        <div class="card-header py-3 fw-semibold text-white" style="background:#1a1a2e;">
            <i class="bi bi-table me-2" style="color:#c9a96e;"></i>Booking Records
        </div>
        <div class="card-body p-0">
            <?php if (empty($bookings)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox d-block mb-2 fs-1"></i>
                    No bookings match your filters.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size:.875rem;">
                        <thead class="table-light">
                            <tr>
                                <th>#ID</th>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th class="text-center">Nights</th>
                                <th class="text-center">Guests</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Status</th>
                                <th>Updated</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <?php
                                $nights  = nights_between($b['check_in'], $b['check_out']);
                                $updated = $b['created_at']; // bookings table has no updated_at; use created_at
                                ?>
                                <tr>
                                    <!-- ID -->
                                    <td class="text-muted">#<?= (int) $b['id'] ?></td>

                                    <!-- Guest -->
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($b['guest_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-muted" style="font-size:.78rem;">
                                            <?= htmlspecialchars($b['email'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>

                                    <!-- Room -->
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($b['room_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="text-muted text-capitalize" style="font-size:.78rem;"><?= htmlspecialchars($b['type'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>

                                    <!-- Check-in -->
                                    <td><?= htmlspecialchars($b['check_in'], ENT_QUOTES, 'UTF-8') ?></td>

                                    <!-- Check-out -->
                                    <td><?= htmlspecialchars($b['check_out'], ENT_QUOTES, 'UTF-8') ?></td>

                                    <!-- Nights -->
                                    <td class="text-center"><?= $nights ?></td>

                                    <!-- Guests -->
                                    <td class="text-center"><?= (int) $b['guests'] ?></td>

                                    <!-- Total -->
                                    <td class="text-end fw-semibold">$<?= number_format($b['total_price'], 2) ?></td>

                                    <!-- Status -->
                                    <td class="text-center"><?= status_badge_b($b['status']) ?></td>

                                    <!-- Updated/Created -->
                                    <td class="text-muted" style="font-size:.78rem;">
                                        <?= htmlspecialchars($updated, ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Actions dropdown -->
                                    <td class="text-center">
                                        <?php
                                        $show_confirm   = $b['status'] === 'pending';
                                        $show_checkin   = $b['status'] === 'confirmed';
                                        $show_checkout  = $b['status'] === 'checked_in';
                                        $has_action     = $show_confirm || $show_checkin || $show_checkout;
                                        ?>
                                        <?php if ($has_action): ?>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                                        type="button"
                                                        data-bs-toggle="dropdown"
                                                        aria-expanded="false">
                                                    Action
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">

                                                    <?php if ($show_confirm): ?>
                                                        <li>
                                                            <form method="post"
                                                                  action="<?= BASE_URL ?>/receptionist/update-status.php">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                                <input type="hidden" name="new_status" value="confirmed">
                                                                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($return_here, ENT_QUOTES, 'UTF-8') ?>">
                                                                <button type="submit" class="dropdown-item text-info">
                                                                    <i class="bi bi-check-circle me-2"></i>Confirm Booking
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>

                                                    <?php if ($show_checkin): ?>
                                                        <li>
                                                            <form method="post"
                                                                  action="<?= BASE_URL ?>/receptionist/update-status.php">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                                <input type="hidden" name="new_status" value="checked_in">
                                                                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($return_here, ENT_QUOTES, 'UTF-8') ?>">
                                                                <button type="submit" class="dropdown-item text-primary">
                                                                    <i class="bi bi-door-open me-2"></i>Mark Check-in
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>

                                                    <?php if ($show_checkout): ?>
                                                        <li>
                                                            <form method="post"
                                                                  action="<?= BASE_URL ?>/receptionist/update-status.php">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                                                <input type="hidden" name="new_status" value="completed">
                                                                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($return_here, ENT_QUOTES, 'UTF-8') ?>">
                                                                <button type="submit" class="dropdown-item text-success">
                                                                    <i class="bi bi-check2-all me-2"></i>Mark Check-out
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>

                                                </ul>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Pagination ─────────────────────────────────────────────────── -->
        <?php if ($total_pages > 1): ?>
            <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center py-3 px-4">
                <small class="text-muted">
                    Page <?= $page ?> of <?= $total_pages ?>
                    &mdash; <?= number_format($total_rows) ?> record<?= $total_rows !== 1 ? 's' : '' ?>
                </small>
                <nav aria-label="Bookings pagination">
                    <ul class="pagination pagination-sm mb-0">

                        <!-- Previous -->
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link"
                               href="?<?= paginate_qs(['page' => $page - 1]) ?>"
                               aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>

                        <!-- Page numbers (window of 5) -->
                        <?php
                        $start = max(1, $page - 2);
                        $end   = min($total_pages, $page + 2);
                        if ($start > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= paginate_qs(['page' => 1]) ?>">1</a>
                            </li>
                            <?php if ($start > 2): ?>
                                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= paginate_qs(['page' => $i]) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($end < $total_pages): ?>
                            <?php if ($end < $total_pages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= paginate_qs(['page' => $total_pages]) ?>">
                                    <?= $total_pages ?>
                                </a>
                            </li>
                        <?php endif; ?>

                        <!-- Next -->
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link"
                               href="?<?= paginate_qs(['page' => $page + 1]) ?>"
                               aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>

                    </ul>
                </nav>
            </div>
        <?php endif; ?>

    </div><!-- /card -->

</div><!-- /container-fluid -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

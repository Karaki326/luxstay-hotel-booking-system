<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo = get_pdo();

// ── Pagination ────────────────────────────────────────────────────────────────
$per_page    = 12;
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset       = ($current_page - 1) * $per_page;

// Total count
$count_stmt = $pdo->query("SELECT COUNT(*) FROM rooms");
$total_rooms = (int)$count_stmt->fetchColumn();
$total_pages = (int)ceil($total_rooms / $per_page);

// ── Room list with hotel, ratings + active bookings ───────────────────────────
$stmt = $pdo->prepare(
    "SELECT r.*,
            h.name                       AS hotel_name,
            COALESCE(AVG(rev.rating), 0) AS avg_rating,
            COUNT(DISTINCT rev.id)       AS review_count,
            COUNT(DISTINCT b.id)         AS active_bookings
     FROM rooms r
     LEFT JOIN hotels   h   ON h.id      = r.hotel_id
     LEFT JOIN reviews  rev ON rev.room_id = r.id
     LEFT JOIN bookings b   ON b.room_id   = r.id
                            AND b.status NOT IN ('cancelled','completed')
     GROUP BY r.id
     ORDER BY h.name, r.room_number
     LIMIT :limit OFFSET :offset"
);
$stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
$stmt->execute();
$rooms = $stmt->fetchAll();

// ── Helpers ───────────────────────────────────────────────────────────────────
function stars_html(float $rating): string {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="bi bi-star' . ($i <= $rating ? '-fill' : '') . '" style="color:' . ($i <= $rating ? '#c9a96e' : '#d0c5b0') . ';font-size:.75rem;"></i>';
    }
    return $html;
}

$page_title = 'Manage Rooms — LuxStay Admin';
$admin_layout = true;
require_once __DIR__ . '/../includes/header.php';
?>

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
        <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/hotels.php">
            <i class="bi bi-globe2"></i> Hotels
        </a>
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/rooms.php">
            <i class="bi bi-door-open"></i> Rooms
        </a>
        <a class="nav-link" href="<?= BASE_URL ?>/admin/users.php">
            <i class="bi bi-people"></i> Users
        </a>

        <span class="sidebar-section-label">Operations</span>
        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/dashboard.php">
            <i class="bi bi-journal-text"></i> Receptionist View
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
                <button class="btn btn-sm btn-outline-secondary" id="sidebar-toggle">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="admin-page-title">
                    <i class="bi bi-door-open me-2" style="color:var(--accent);"></i>Rooms
                </h1>
            </div>
            <a href="<?= BASE_URL ?>/admin/room-form.php" class="btn btn-gold">
                <i class="bi bi-plus-lg me-1"></i> Add New Room
            </a>
        </div>

        <!-- Stats bar -->
        <div class="row g-3 mb-4">
            <div class="col-auto">
                <span class="badge bg-secondary fs-6 px-3 py-2">
                    <?= $total_rooms ?> total room<?= $total_rooms !== 1 ? 's' : '' ?>
                </span>
            </div>
        </div>

        <!-- ── Rooms Table ── -->
        <div class="content-card p-0">
            <div class="table-responsive-wrapper">
                <table class="luxstay-table w-100">
                    <thead>
                        <tr>
                            <th class="col-img">Image</th>
                            <th>Room #</th>
                            <th>Hotel</th>
                            <th>Type</th>
                            <th>Price/Night</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th>Rating</th>
                            <th>Active Bookings</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rooms)): ?>
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <div class="empty-icon"><i class="bi bi-door-closed"></i></div>
                                        <p>No rooms found. <a href="<?= BASE_URL ?>/admin/room-form.php">Add one now.</a></p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rooms as $room): ?>
                                <?php
                                $img_src = uploaded_image_url($room['image'] ?? null, 'room');
                                ?>
                                <tr>
                                    <!-- Image thumbnail -->
                                    <td class="col-img" style="width:70px;">
                                        <?php if ($img_src): ?>
                                        <img src="<?= $img_src ?>"
                                             alt="Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>"
                                             style="width:60px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--border-color);"
                                             onerror="this.onerror=null;this.style.display='none'">
                                        <?php else: ?>
                                        <div style="width:60px;height:44px;background:#1a1a2e;border-radius:6px;
                                                    display:flex;align-items:center;justify-content:center;">
                                            <i class="bi bi-door-open" style="color:#c9a96e;font-size:1.2rem;"></i>
                                        </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Room # -->
                                    <td>
                                        <span class="fw-bold" style="color:var(--primary);">
                                            <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <!-- Hotel -->
                                    <td class="text-muted small">
                                        <?= htmlspecialchars($room['hotel_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <!-- Type -->
                                    <td>
                                        <span class="room-type-badge type-<?= htmlspecialchars($room['type'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(ucfirst($room['type']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <!-- Price -->
                                    <td class="fw-semibold" style="color:var(--accent);">
                                        $<?= number_format((float)$room['price_per_night'], 2) ?>
                                    </td>

                                    <!-- Capacity -->
                                    <td>
                                        <i class="bi bi-person me-1 text-muted"></i><?= (int)$room['capacity'] ?>
                                    </td>

                                    <!-- Status -->
                                    <td>
                                        <?php if ($room['status'] === 'available'): ?>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span class="rounded-circle d-inline-block bg-success"
                                                      style="width:9px;height:9px;"></span>
                                                <span class="small text-success fw-semibold">Available</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span class="rounded-circle d-inline-block bg-warning"
                                                      style="width:9px;height:9px;"></span>
                                                <span class="small text-warning fw-semibold">Maintenance</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Rating -->
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <?= stars_html((float)$room['avg_rating']) ?>
                                            <small class="text-muted ms-1">
                                                (<?= (int)$room['review_count'] ?>)
                                            </small>
                                        </div>
                                    </td>

                                    <!-- Active Bookings -->
                                    <td>
                                        <?php $ab = (int)$room['active_bookings']; ?>
                                        <span class="badge <?= $ab > 0 ? 'bg-primary' : 'bg-light text-muted border' ?>">
                                            <?= $ab ?>
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td class="actions-cell">
                                        <a href="<?= BASE_URL ?>/admin/room-form.php?id=<?= (int)$room['id'] ?>"
                                           class="btn btn-sm btn-outline-primary btn-action me-1"
                                           title="Edit room">
                                            <i class="bi bi-pencil-fill"></i><span class="btn-label"> Edit</span>
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/delete-room.php?id=<?= (int)$room['id'] ?>"
                                           class="btn btn-sm btn-outline-danger btn-action"
                                           title="Delete room"
                                           data-confirm="Are you sure you want to delete Room <?= htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8') ?>?">
                                            <i class="bi bi-trash3-fill"></i><span class="btn-label"> Delete</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Pagination ── -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-4 d-flex justify-content-center" aria-label="Rooms pagination">
                <ul class="pagination mb-0">
                    <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $current_page - 1 ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?= $p === $current_page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $current_page + 1 ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo = get_pdo();

$hotels = $pdo->query(
    "SELECT h.*,
            COUNT(DISTINCT r.id)  AS room_count,
            COUNT(DISTINCT b.id)  AS active_bookings
     FROM hotels h
     LEFT JOIN rooms r    ON r.hotel_id = h.id
     LEFT JOIN bookings b ON b.room_id = r.id AND b.status NOT IN ('cancelled','completed')
     GROUP BY h.id
     ORDER BY h.country, h.name"
)->fetchAll();

$flags = [
    'United States'  => '🇺🇸',
    'France'         => '🇫🇷',
    'UAE'            => '🇦🇪',
    'Japan'          => '🇯🇵',
    'United Kingdom' => '🇬🇧',
];

$page_title   = 'Manage Hotels — LuxStay Admin';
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
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/hotels.php">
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
                    <i class="bi bi-globe2 me-2" style="color:var(--accent);"></i>Hotels
                </h1>
            </div>
            <a href="<?= BASE_URL ?>/admin/hotel-form.php" class="btn btn-gold">
                <i class="bi bi-plus-lg me-1"></i> Add New Hotel
            </a>
        </div>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-auto">
                <span class="badge bg-secondary fs-6 px-3 py-2">
                    <?= count($hotels) ?> hotel<?= count($hotels) !== 1 ? 's' : '' ?>
                </span>
            </div>
        </div>

        <!-- Hotels Table -->
        <div class="content-card p-0">
            <div class="table-responsive-wrapper">
                <table class="luxstay-table w-100">
                    <thead>
                        <tr>
                            <th class="col-img">Image</th>
                            <th>Hotel</th>
                            <th>Location</th>
                            <th>Stars</th>
                            <th>Rooms</th>
                            <th>Active Bookings</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hotels)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div class="empty-icon"><i class="bi bi-building-slash"></i></div>
                                        <p>No hotels found. <a href="<?= BASE_URL ?>/admin/hotel-form.php">Add one now.</a></p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($hotels as $h):
                                $flag    = $flags[$h['country']] ?? '🏨';
                                $img_src = uploaded_image_url($h['image'] ?? null, 'hotel');
                            ?>
                            <tr>
                                <!-- Image -->
                                <td class="col-img" style="width:80px;">
                                    <?php if ($img_src): ?>
                                        <img src="<?= $img_src ?>"
                                             alt="<?= htmlspecialchars($h['name'], ENT_QUOTES) ?>"
                                             style="width:64px;height:48px;object-fit:cover;border-radius:6px;border:1px solid var(--border-color);">
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center rounded"
                                             style="width:64px;height:48px;background:#1a1a2e;">
                                            <i class="bi bi-building" style="color:#c9a96e;font-size:1.4rem;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Name -->
                                <td>
                                    <span class="fw-bold" style="color:var(--primary);">
                                        <?= htmlspecialchars($h['name'], ENT_QUOTES) ?>
                                    </span>
                                </td>

                                <!-- Location -->
                                <td>
                                    <span class="me-1"><?= $flag ?></span>
                                    <?= htmlspecialchars($h['city'], ENT_QUOTES) ?>,
                                    <?= htmlspecialchars($h['country'], ENT_QUOTES) ?>
                                </td>

                                <!-- Stars -->
                                <td>
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="bi bi-star<?= $s <= (int)$h['star_rating'] ? '-fill' : '' ?>"
                                           style="color:#c9a96e;font-size:.75rem;"></i>
                                    <?php endfor; ?>
                                </td>

                                <!-- Rooms -->
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= (int)$h['room_count'] ?> room<?= $h['room_count'] != 1 ? 's' : '' ?>
                                    </span>
                                </td>

                                <!-- Active Bookings -->
                                <td>
                                    <?php $ab = (int)$h['active_bookings']; ?>
                                    <span class="badge <?= $ab > 0 ? 'bg-primary' : 'bg-light text-muted border' ?>">
                                        <?= $ab ?>
                                    </span>
                                </td>

                                <!-- Status -->
                                <td>
                                    <?php if ($h['status'] === 'active'): ?>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span class="rounded-circle d-inline-block bg-success" style="width:9px;height:9px;"></span>
                                            <span class="small text-success fw-semibold">Active</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span class="rounded-circle d-inline-block bg-secondary" style="width:9px;height:9px;"></span>
                                            <span class="small text-muted fw-semibold">Inactive</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td class="actions-cell">
                                    <a href="<?= BASE_URL ?>/admin/hotel-form.php?id=<?= (int)$h['id'] ?>"
                                       class="btn btn-sm btn-outline-primary btn-action me-1" title="Edit">
                                        <i class="bi bi-pencil-fill"></i><span class="btn-label"> Edit</span>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/delete-hotel.php?id=<?= (int)$h['id'] ?>"
                                       class="btn btn-sm btn-outline-danger btn-action"
                                       data-confirm="Delete hotel '<?= htmlspecialchars($h['name'], ENT_QUOTES) ?>'? This will also delete all its rooms."
                                       title="Delete">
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

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

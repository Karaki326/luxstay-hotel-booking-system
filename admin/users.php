<?php
require_once __DIR__ . '/../config/db.php';
$page_title = 'Manage Users — LuxStay';
require_once __DIR__ . '/../includes/auth-guard.php';
require_role('admin');

$pdo      = get_pdo();
$per_page = 12;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

// Filters
$search      = trim(htmlspecialchars($_GET['search'] ?? ''));
$role_filter = trim($_GET['role'] ?? '');
$valid_roles = ['guest', 'receptionist', 'admin'];

$where_parts  = ['1=1'];
$bind_params  = [];

if ($search !== '') {
    $where_parts[] = "(u.name LIKE ? OR u.email LIKE ?)";
    $bind_params[]  = "%{$search}%";
    $bind_params[]  = "%{$search}%";
}
if ($role_filter !== '' && in_array($role_filter, $valid_roles, true)) {
    $where_parts[] = "u.role = ?";
    $bind_params[]  = $role_filter;
}

$where = implode(' AND ', $where_parts);

// Handle role-change POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    verify_csrf();
    $target_id   = filter_input(INPUT_POST, 'target_user_id', FILTER_VALIDATE_INT);
    $new_role    = trim($_POST['new_role'] ?? '');

    if ($target_id && in_array($new_role, $valid_roles, true)) {
        if ($target_id === $_SESSION['user_id']) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'You cannot change your own role.'];
        } else {
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$new_role, $target_id]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'User role updated.'];
        }
    }
    header('Location: ' . BASE_URL . '/admin/users.php?' . http_build_query(['page' => $page, 'search' => $search, 'role' => $role_filter]));
    exit;
}

// Count
$count_sql = "SELECT COUNT(*) FROM users u WHERE {$where}";
$cnt = $pdo->prepare($count_sql);
$cnt->execute($bind_params);
$total       = (int)$cnt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);

// Fetch users
$sql = "SELECT u.*,
               COUNT(DISTINCT b.id)           AS total_bookings,
               COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.total_price ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN bookings b ON b.user_id = u.id
        WHERE {$where}
        GROUP BY u.id
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge($bind_params, [$per_page, $offset]));
$users = $stmt->fetchAll();

$admin_layout = true;
require_once __DIR__ . '/../includes/header.php';
?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="d-flex">
    <!-- Sidebar -->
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
        <a class="nav-link active" href="<?= BASE_URL ?>/admin/users.php">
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

    <!-- Content -->
    <main class="admin-content flex-grow-1">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary" id="sidebar-toggle">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="admin-page-title">
                    <i class="bi bi-people me-2" style="color:var(--accent);"></i>Users
                    <span class="badge bg-secondary fs-6 ms-2"><?= $total ?></span>
                </h1>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-5">
                <input type="text" class="form-control" name="search"
                       placeholder="Search by name or email..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="role">
                    <option value="">All Roles</option>
                    <?php foreach ($valid_roles as $r): ?>
                        <option value="<?= $r ?>" <?= $role_filter === $r ? 'selected' : '' ?>>
                            <?= ucfirst($r) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-gold w-100">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
            </div>
            <?php if ($search || $role_filter): ?>
            <div class="col-md-2">
                <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
            <?php endif; ?>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table luxstay-table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Bookings</th>
                        <th>Total Spent</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($u['name']) ?></strong>
                            <?php if ($u['id'] === $_SESSION['user_id']): ?>
                                <span class="badge bg-secondary ms-1">You</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <?php
                            $role_colors = ['admin'=>'danger','receptionist'=>'primary','guest'=>'success'];
                            $rc = $role_colors[$u['role']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $rc ?>"><?= ucfirst($u['role']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                        <td><?= (int)$u['total_bookings'] ?></td>
                        <td style="color:var(--accent);">$<?= number_format($u['total_spent'], 2) ?></td>
                        <td class="text-muted small"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap align-items-center">
                                <!-- Inline role change -->
                                <?php if ($u['id'] !== $_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                                <form method="POST" class="d-flex gap-1 align-items-center">
                                    <input type="hidden" name="csrf_token"      value="<?= csrf_token() ?>">
                                    <input type="hidden" name="change_role"     value="1">
                                    <input type="hidden" name="target_user_id"  value="<?= $u['id'] ?>">
                                    <select name="new_role" class="form-select form-select-sm" style="width:130px;">
                                        <?php foreach ($valid_roles as $r): ?>
                                            <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>>
                                                <?= ucfirst($r) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Save Role">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                                <?php endif; ?>

                                <!-- Delete -->
                                <?php if ($u['id'] !== $_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                                <a href="<?= BASE_URL ?>/admin/delete-user.php?id=<?= $u['id'] ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   data-confirm="Delete user <?= htmlspecialchars($u['name']) ?>?"
                                   title="Delete User">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php else: ?>
                                <span class="text-muted small" title="Protected account">
                                    <i class="bi bi-shield-lock"></i>
                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="User pagination">
            <ul class="pagination justify-content-center mt-4">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <p class="text-center text-muted small">Page <?= $page ?> of <?= $total_pages ?> (<?= $total ?> users)</p>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

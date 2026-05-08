<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/auth-guard.php';
require_once __DIR__ . '/notifications.php';
$_notif_count = is_logged_in() ? get_unread_count(get_pdo(), $_SESSION['user_id']) : 0;
$_notif_list  = is_logged_in() ? get_recent_notifications(get_pdo(), $_SESSION['user_id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($page_title ?? 'LuxStay Hotel', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
<?php

/**
 * Convert a datetime string into a human-readable "time ago" string.
 *
 * @param string $datetime  MySQL/ISO datetime string
 * @return string           e.g. "2 hours ago", "3 days ago"
 */
function time_ago(string $datetime): string
{
    $now  = new \DateTime();
    $past = new \DateTime($datetime);
    $diff = $now->getTimestamp() - $past->getTimestamp();

    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = (int) floor($diff / 60);
        return $mins . ' minute' . ($mins !== 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hrs = (int) floor($diff / 3600);
        return $hrs . ' hour' . ($hrs !== 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = (int) floor($diff / 86400);
        return $days . ' day' . ($days !== 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $weeks = (int) floor($diff / 604800);
        return $weeks . ' week' . ($weeks !== 1 ? 's' : '') . ' ago';
    } elseif ($diff < 31536000) {
        $months = (int) floor($diff / 2592000);
        return $months . ' month' . ($months !== 1 ? 's' : '') . ' ago';
    } else {
        $years = (int) floor($diff / 31536000);
        return $years . ' year' . ($years !== 1 ? 's' : '') . ' ago';
    }
}

// Role badge colour map
$_role_colours = [
    'admin'        => 'danger',
    'receptionist' => 'warning',
    'guest'        => 'success',
];
$_role         = $_SESSION['user_role'] ?? '';
$_badge_colour = $_role_colours[$_role] ?? 'secondary';
?>

<!-- ===================== NAVBAR ===================== -->
<?php if (!isset($admin_layout) || !$admin_layout): ?>
<nav class="navbar navbar-expand-lg navbar-dark"
     style="background:#1a1a2e; border-bottom:2px solid #c9a96e;">
    <div class="container-fluid px-4">

        <!-- Brand -->
        <a class="navbar-brand fw-bold"
           href="<?= BASE_URL ?>/"
           style="color:#c9a96e; font-size:1.5rem; letter-spacing:.05em;">
            <i class="bi bi-building me-2"></i>LuxStay
        </a>

        <!-- Mobile toggle -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <!-- Left links — role-based -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if (!is_logged_in()): ?>
                    <!-- Not logged in -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/guest/hotels.php">
                            <i class="bi bi-globe2 me-1"></i>Browse Hotels
                        </a>
                    </li>

                <?php elseif ($_role === 'guest'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/guest/hotels.php">
                            <i class="bi bi-globe2 me-1"></i>Browse Hotels
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/guest/my-bookings.php">
                            <i class="bi bi-calendar-check me-1"></i>My Bookings
                        </a>
                    </li>

                <?php elseif ($_role === 'receptionist'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/bookings.php">
                            <i class="bi bi-journal-text me-1"></i>Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/receptionist/calendar.php">
                            <i class="bi bi-calendar3 me-1"></i>Calendar
                        </a>
                    </li>

                <?php elseif ($_role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/admin/hotels.php">
                            <i class="bi bi-globe2 me-1"></i>Hotels
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/admin/rooms.php">
                            <i class="bi bi-door-open me-1"></i>Rooms
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/admin/users.php">
                            <i class="bi bi-people me-1"></i>Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/admin/calendar.php">
                            <i class="bi bi-calendar3 me-1"></i>Calendar
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Right section -->
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-2">

                <?php if (is_logged_in()): ?>

                    <!-- Notification bell dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative"
                           href="#"
                           id="notif-dropdown-toggle"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false"
                           style="font-size:1.2rem;">
                            <i class="bi bi-bell-fill" style="color:#c9a96e;"></i>
                            <?php if ($_notif_count > 0): ?>
                                <span id="notif-badge"
                                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                      style="font-size:.65rem;">
                                    <?= $_notif_count > 99 ? '99+' : $_notif_count ?>
                                    <span class="visually-hidden">unread notifications</span>
                                </span>
                            <?php endif; ?>
                        </a>

                        <div class="dropdown-menu dropdown-menu-end shadow"
                             aria-labelledby="notif-dropdown-toggle"
                             style="min-width:320px; max-width:360px;">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                <h6 class="mb-0 fw-bold" style="color:#1a1a2e;">Notifications</h6>
                                <?php if ($_notif_count > 0): ?>
                                    <span class="badge bg-danger"><?= $_notif_count ?> new</span>
                                <?php endif; ?>
                            </div>

                            <?php if (empty($_notif_list)): ?>
                                <div class="px-3 py-3 text-center text-muted" style="font-size:.875rem;">
                                    <i class="bi bi-bell-slash d-block mb-1" style="font-size:1.5rem;"></i>
                                    No notifications yet
                                </div>
                            <?php else: ?>
                                <?php foreach ($_notif_list as $_n): ?>
                                    <div class="dropdown-item px-3 py-2 border-bottom d-flex gap-2 align-items-start <?= !$_n['is_read'] ? 'bg-light unread' : '' ?>"
                                         data-notif-id="<?= (int) $_n['id'] ?>"
                                         data-unread="<?= $_n['is_read'] ? '0' : '1' ?>">
                                        <div class="flex-shrink-0 mt-1">
                                            <i class="bi bi-bell<?= !$_n['is_read'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="fw-semibold text-truncate" style="font-size:.85rem; color:#1a1a2e;">
                                                <?= htmlspecialchars($_n['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size:.78rem;">
                                                <?= htmlspecialchars($_n['message'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <div style="font-size:.72rem; color:#c9a96e;">
                                                <?= time_ago($_n['created_at']) ?>
                                            </div>
                                        </div>
                                        <?php if (!$_n['is_read']): ?>
                                            <div class="flex-shrink-0 mt-2">
                                                <span class="notif-unread-dot rounded-circle bg-primary d-inline-block"
                                                      style="width:8px;height:8px;"></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <div class="px-3 py-2 text-center border-top">
                                <a href="<?= BASE_URL ?>/includes/notifications-page.php"
                                   class="text-decoration-none"
                                   style="font-size:.82rem; color:#c9a96e;">
                                    View all notifications
                                </a>
                            </div>
                        </div>
                    </li>

                    <!-- User dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2"
                           href="#"
                           id="userDropdown"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            <i class="bi bi-person-circle" style="font-size:1.3rem; color:#c9a96e;"></i>
                            <span class="d-none d-lg-inline" style="color:#e0e0e0;">
                                <?= htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="badge bg-<?= htmlspecialchars($_badge_colour, ENT_QUOTES, 'UTF-8') ?> text-uppercase"
                                  style="font-size:.65rem; letter-spacing:.04em;">
                                <?= htmlspecialchars($_role, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown">
                            <li>
                                <?php
                                $profile_url = BASE_URL . '/guest/profile.php';
                                if (($_SESSION['user_role'] ?? '') === 'admin') {
                                    $profile_url = BASE_URL . '/admin/profile.php';
                                } elseif (($_SESSION['user_role'] ?? '') === 'receptionist') {
                                    $profile_url = BASE_URL . '/receptionist/profile.php';
                                }
                                ?>
                                <a class="dropdown-item" href="<?= $profile_url ?>">
                                    <i class="bi bi-person me-2"></i>My Profile
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>

                <?php else: ?>
                    <!-- Guest: show Login & Register -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-sm fw-semibold ms-2"
                           href="<?= BASE_URL ?>/auth/register.php"
                           style="background:#c9a96e; color:#1a1a2e; border:none;">
                            Register
                        </a>
                    </li>
                <?php endif; ?>

            </ul>
        </div><!-- /.collapse -->
    </div><!-- /.container-fluid -->
</nav>
<?php endif; ?>
<!-- =================== END NAVBAR =================== -->

<!-- =================== FLASH MESSAGE ================ -->
<?php if (!empty($_SESSION['flash'])): ?>
    <?php
    $_flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $_flash_type = htmlspecialchars($_flash['type'] ?? 'info', ENT_QUOTES, 'UTF-8');
    $_flash_msg  = htmlspecialchars($_flash['message'] ?? '', ENT_QUOTES, 'UTF-8');
    // Map to Bootstrap alert type
    $_alert_map  = [
        'success' => 'success',
        'error'   => 'danger',
        'warning' => 'warning',
        'info'    => 'info',
    ];
    $_alert_type = $_alert_map[$_flash['type'] ?? 'info'] ?? 'info';
    $_icon_map   = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-x-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    $_alert_icon = $_icon_map[$_alert_type] ?? 'bi-info-circle-fill';
    ?>
    <div class="container-fluid px-4 mt-3" id="flash-container">
        <div class="alert alert-<?= $_alert_type ?> alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm"
             role="alert"
             data-auto-dismiss="4000">
            <i class="bi <?= $_alert_icon ?> flex-shrink-0"></i>
            <div><?= $_flash_msg ?></div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>

    <script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            var alerts = document.querySelectorAll('[data-auto-dismiss]');
            alerts.forEach(function (el) {
                var delay = parseInt(el.getAttribute('data-auto-dismiss'), 10) || 4000;
                setTimeout(function () {
                    var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
                    bsAlert.close();
                }, delay);
            });
        });
    })();
    </script>
<?php endif; ?>
<!-- ================ END FLASH MESSAGE =============== -->

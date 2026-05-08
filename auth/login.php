<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('BASE_URL',  '/luxstay');

// SESSION_TIMEOUT must be defined before auth-guard is loaded
if (!defined('SESSION_TIMEOUT')) {
    define('SESSION_TIMEOUT', 1800); // 30 minutes
}

require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/includes/auth-guard.php';

// Already logged in — redirect to appropriate dashboard
if (is_logged_in()) {
    $role = $_SESSION['user_role'] ?? 'guest';
    $redirect = match($role) {
        'admin'        => BASE_URL . '/admin/dashboard.php',
        'receptionist' => BASE_URL . '/receptionist/dashboard.php',
        default        => BASE_URL . '/guest/browse.php',
    };
    header('Location: ' . $redirect);
    exit;
}

$errors   = [];
$email_val = '';

// ── POST handler ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim(filter_input(INPUT_POST, 'email',    FILTER_SANITIZE_EMAIL) ?? '');
    $password = trim($_POST['password'] ?? '');
    $email_val = $email;

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (empty($password)) {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password, role FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session to prevent fixation
            session_regenerate_id(true);

            $_SESSION['user_id']       = (int) $user['id'];
            $_SESSION['user_name']     = $user['name'];
            $_SESSION['user_role']     = $user['role'];
            $_SESSION['last_activity'] = time();

            // Role-based redirect
            $redirect = match($user['role']) {
                'admin'        => BASE_URL . '/admin/dashboard.php',
                'receptionist' => BASE_URL . '/receptionist/dashboard.php',
                default        => BASE_URL . '/guest/browse.php',
            };

            $_SESSION['flash'] = [
                'type'    => 'success',
                'message' => 'Welcome back, ' . htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') . '!',
            ];

            header('Location: ' . $redirect);
            exit;
        } else {
            $errors[] = 'Invalid email or password. Please try again.';
        }
    }
}

$page_title = 'Login — LuxStay';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 60%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,.5);
            overflow: hidden;
        }
        .login-card .card-header {
            background: #1a1a2e;
            padding: 2rem 2rem 1.5rem;
            border-bottom: 2px solid #c9a96e;
            text-align: center;
        }
        .login-card .card-body {
            padding: 2rem;
        }
        .brand-title {
            color: #c9a96e;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: .06em;
        }
        .btn-gold {
            background: #c9a96e;
            color: #1a1a2e;
            border: none;
            font-weight: 700;
            letter-spacing: .04em;
            padding: .65rem 1.5rem;
        }
        .btn-gold:hover {
            background: #b8944f;
            color: #1a1a2e;
        }
        .form-control:focus {
            border-color: #c9a96e;
            box-shadow: 0 0 0 .2rem rgba(201,169,110,.25);
        }
        .timeout-alert {
            border-radius: 8px;
        }
    </style>
</head>
<body>

<div class="container px-3">
    <div class="login-card card mx-auto">

        <!-- Header -->
        <div class="card-header">
            <div class="brand-title">
                <i class="bi bi-building me-2"></i>LuxStay
            </div>
            <p class="text-muted mb-0 mt-1" style="font-size:.9rem;">Sign in to your account</p>
        </div>

        <!-- Body -->
        <div class="card-body">

            <!-- Session timeout notice -->
            <?php if (isset($_GET['timeout']) && $_GET['timeout'] === '1'): ?>
                <div class="alert alert-warning timeout-alert d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-clock-history flex-shrink-0"></i>
                    <div>Your session expired. Please log in again.</div>
                </div>
            <?php endif; ?>

            <!-- Validation errors -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                    <i class="bi bi-x-circle-fill flex-shrink-0 mt-1"></i>
                    <ul class="mb-0 ps-2">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Login form -->
            <form method="POST" action="" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email address</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-envelope" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="email"
                            class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($email_val, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="you@example.com"
                            required
                            autocomplete="email"
                            autofocus>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="password"
                            class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password">
                        <button class="btn btn-outline-secondary"
                                type="button"
                                id="togglePassword"
                                tabindex="-1"
                                title="Show/hide password">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit -->
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-gold btn-lg">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>
                </div>

                <!-- Register link -->
                <p class="text-center mb-0" style="font-size:.9rem; color:#666;">
                    Don&apos;t have an account?
                    <a href="<?= BASE_URL ?>/auth/register.php"
                       style="color:#c9a96e; font-weight:600; text-decoration:none;">
                        Register here
                    </a>
                </p>
            </form>

        </div><!-- /.card-body -->
    </div><!-- /.login-card -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    // Toggle password visibility
    var btn  = document.getElementById('togglePassword');
    var pwd  = document.getElementById('password');
    var icon = document.getElementById('toggleIcon');
    if (btn && pwd && icon) {
        btn.addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
})();
</script>
</body>
</html>

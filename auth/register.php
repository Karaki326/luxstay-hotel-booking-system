<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('BASE_URL',  '/luxstay');

if (!defined('SESSION_TIMEOUT')) {
    define('SESSION_TIMEOUT', 1800);
}

require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/includes/auth-guard.php';
require_once BASE_PATH . '/includes/notifications.php';

// Already logged in — redirect away
if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/guest/browse.php');
    exit;
}

$errors   = [];
$form     = ['name' => '', 'email' => '', 'phone' => ''];

// ── POST handler ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Sanitize / collect
    $name             = trim(filter_input(INPUT_POST, 'name',             FILTER_SANITIZE_SPECIAL_CHARS) ?? '');
    $email            = trim(filter_input(INPUT_POST, 'email',            FILTER_SANITIZE_EMAIL)         ?? '');
    $phone            = trim(filter_input(INPUT_POST, 'phone',            FILTER_SANITIZE_NUMBER_INT)    ?? '');
    $password         = $_POST['password']         ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Preserve form values for re-population
    $form = ['name' => $name, 'email' => $email, 'phone' => $phone];

    // ── Validation ────────────────────────────────────────────────────────────
    if (empty($name)) {
        $errors['name'] = 'Full name is required.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Name must be between 2 and 100 characters.';
    }

    if (empty($email)) {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($phone)) {
        $errors['phone'] = 'Phone number is required.';
    } elseif (!ctype_digit(ltrim($phone, '+'))) {
        $errors['phone'] = 'Phone number must contain digits only (optionally starting with +).';
    } elseif (mb_strlen($phone) < 7 || mb_strlen($phone) > 20) {
        $errors['phone'] = 'Phone number must be between 7 and 20 digits.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (mb_strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    if (empty($confirm_password)) {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Check email uniqueness only when other validations pass
    if (empty($errors['email'])) {
        $pdo       = get_pdo();
        $chkStmt   = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $chkStmt->execute([':email' => $email]);
        if ($chkStmt->fetch()) {
            $errors['email'] = 'An account with that email already exists.';
        }
    }

    // ── Insert ────────────────────────────────────────────────────────────────
    if (empty($errors)) {
        $pdo          = get_pdo();
        $hashed       = password_hash($password, PASSWORD_BCRYPT);

        $insStmt = $pdo->prepare(
            'INSERT INTO users (name, email, phone, password, role, created_at)
             VALUES (:name, :email, :phone, :password, :role, NOW())'
        );
        $insStmt->execute([
            ':name'     => $name,
            ':email'    => $email,
            ':phone'    => $phone,
            ':password' => $hashed,
            ':role'     => 'guest',
        ]);

        $new_user_id = (int) $pdo->lastInsertId();

        // Welcome notification (fail-safe)
        try {
            send_notification(
                $pdo,
                $new_user_id,
                'Welcome to LuxStay!',
                "Hi {$name},\n\nThank you for registering with LuxStay Hotel. "
                . "We are delighted to have you on board.\n\n"
                . "Browse our luxurious rooms and make your first booking today!"
            );
        } catch (\Throwable $e) {
            // Notification failure must not block registration
        }

        $_SESSION['flash'] = [
            'type'    => 'success',
            'message' => 'Registration successful! Please log in with your new account.',
        ];

        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

$page_title = 'Register — LuxStay';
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
            padding: 2rem 0;
        }
        .register-card {
            width: 100%;
            max-width: 520px;
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,.5);
            overflow: hidden;
        }
        .register-card .card-header {
            background: #1a1a2e;
            padding: 2rem 2rem 1.5rem;
            border-bottom: 2px solid #c9a96e;
            text-align: center;
        }
        .register-card .card-body {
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
        .form-control:focus,
        .form-select:focus {
            border-color: #c9a96e;
            box-shadow: 0 0 0 .2rem rgba(201,169,110,.25);
        }
        .password-strength {
            height: 4px;
            border-radius: 2px;
            transition: width .3s, background-color .3s;
        }
    </style>
</head>
<body>

<div class="container px-3">
    <div class="register-card card mx-auto">

        <!-- Header -->
        <div class="card-header">
            <div class="brand-title">
                <i class="bi bi-building me-2"></i>LuxStay
            </div>
            <p class="text-muted mb-0 mt-1" style="font-size:.9rem;">Create your account</p>
        </div>

        <!-- Body -->
        <div class="card-body">

            <!-- General errors banner -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                    <i class="bi bi-x-circle-fill flex-shrink-0 mt-1"></i>
                    <div>Please correct the errors below and try again.</div>
                </div>
            <?php endif; ?>

            <form method="POST"
                  action=""
                  class="needs-validation"
                  novalidate
                  id="registerForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                <!-- Full Name -->
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">Full Name</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-person" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="text"
                            class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                            id="name"
                            name="name"
                            value="<?= htmlspecialchars($form['name'], ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="John Doe"
                            required
                            minlength="2"
                            maxlength="100"
                            autocomplete="name"
                            autofocus>
                        <div class="invalid-feedback">
                            <?= htmlspecialchars($errors['name'] ?? 'Please enter your full name.', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Address</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-envelope" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="email"
                            class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                            id="email"
                            name="email"
                            value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="you@example.com"
                            required
                            autocomplete="email">
                        <div class="invalid-feedback">
                            <?= htmlspecialchars($errors['email'] ?? 'Please enter a valid email address.', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>

                <!-- Phone -->
                <div class="mb-3">
                    <label for="phone" class="form-label fw-semibold">Phone Number</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-telephone" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="tel"
                            class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                            id="phone"
                            name="phone"
                            value="<?= htmlspecialchars($form['phone'], ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="+1234567890"
                            required
                            pattern="[+]?[0-9]{7,20}"
                            autocomplete="tel">
                        <div class="invalid-feedback">
                            <?= htmlspecialchars($errors['phone'] ?? 'Please enter a valid phone number.', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-1">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-lock" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="password"
                            class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                            id="password"
                            name="password"
                            placeholder="Min. 8 characters"
                            required
                            minlength="8"
                            autocomplete="new-password">
                        <button class="btn btn-outline-secondary"
                                type="button"
                                id="togglePwd"
                                tabindex="-1"
                                title="Show/hide password">
                            <i class="bi bi-eye" id="togglePwdIcon"></i>
                        </button>
                        <div class="invalid-feedback">
                            <?= htmlspecialchars($errors['password'] ?? 'Password must be at least 8 characters.', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>
                <!-- Strength bar -->
                <div class="mb-3 px-1">
                    <div class="progress" style="height:4px;">
                        <div class="progress-bar password-strength" id="strengthBar" role="progressbar"
                             style="width:0%; background:#dc3545;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <small id="strengthText" class="text-muted" style="font-size:.75rem;"></small>
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-lock-fill" style="color:#c9a96e;"></i>
                        </span>
                        <input
                            type="password"
                            class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Repeat your password"
                            required
                            autocomplete="new-password">
                        <button class="btn btn-outline-secondary"
                                type="button"
                                id="toggleConfirm"
                                tabindex="-1"
                                title="Show/hide password">
                            <i class="bi bi-eye" id="toggleConfirmIcon"></i>
                        </button>
                        <div class="invalid-feedback">
                            <?= htmlspecialchars($errors['confirm_password'] ?? 'Please confirm your password.', ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-gold btn-lg">
                        <i class="bi bi-person-plus-fill me-2"></i>Create Account
                    </button>
                </div>

                <!-- Login link -->
                <p class="text-center mb-0" style="font-size:.9rem; color:#666;">
                    Already have an account?
                    <a href="<?= BASE_URL ?>/auth/login.php"
                       style="color:#c9a96e; font-weight:600; text-decoration:none;">
                        Sign in here
                    </a>
                </p>
            </form>

        </div><!-- /.card-body -->
    </div><!-- /.register-card -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    'use strict';

    // ── Bootstrap HTML5 validation ──────────────────────────────────────────
    var form = document.getElementById('registerForm');
    form.addEventListener('submit', function (e) {
        // Extra client-side: passwords must match
        var pwd     = document.getElementById('password');
        var confirm = document.getElementById('confirm_password');
        if (pwd.value !== confirm.value) {
            confirm.setCustomValidity('Passwords do not match.');
        } else {
            confirm.setCustomValidity('');
        }

        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add('was-validated');
    });

    // ── Real-time confirm password check ────────────────────────────────────
    document.getElementById('confirm_password').addEventListener('input', function () {
        var pwd = document.getElementById('password').value;
        if (this.value && this.value !== pwd) {
            this.setCustomValidity('Passwords do not match.');
        } else {
            this.setCustomValidity('');
        }
    });

    // ── Password strength indicator ─────────────────────────────────────────
    var pwdInput    = document.getElementById('password');
    var strengthBar = document.getElementById('strengthBar');
    var strengthTxt = document.getElementById('strengthText');

    pwdInput.addEventListener('input', function () {
        var val    = this.value;
        var score  = 0;
        var status = '';
        var colour = '#dc3545';

        if (val.length >= 8)                      score++;
        if (val.length >= 12)                     score++;
        if (/[A-Z]/.test(val))                    score++;
        if (/[0-9]/.test(val))                    score++;
        if (/[^A-Za-z0-9]/.test(val))             score++;

        if (val.length === 0) {
            strengthBar.style.width = '0%';
            strengthTxt.textContent = '';
            return;
        }

        var pct = Math.min(score * 20, 100);

        if (score <= 1)      { status = 'Very weak';  colour = '#dc3545'; }
        else if (score === 2){ status = 'Weak';        colour = '#fd7e14'; }
        else if (score === 3){ status = 'Fair';        colour = '#ffc107'; }
        else if (score === 4){ status = 'Strong';      colour = '#198754'; }
        else                 { status = 'Very strong'; colour = '#20c997'; }

        strengthBar.style.width           = pct + '%';
        strengthBar.style.backgroundColor = colour;
        strengthTxt.textContent           = status;
        strengthTxt.style.color           = colour;
    });

    // ── Toggle password visibility ───────────────────────────────────────────
    function makeToggle(btnId, iconId, inputId) {
        var btn  = document.getElementById(btnId);
        var icon = document.getElementById(iconId);
        var inp  = document.getElementById(inputId);
        if (btn && icon && inp) {
            btn.addEventListener('click', function () {
                var show = inp.type === 'password';
                inp.type      = show ? 'text' : 'password';
                icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        }
    }
    makeToggle('togglePwd',     'togglePwdIcon',     'password');
    makeToggle('toggleConfirm', 'toggleConfirmIcon', 'confirm_password');
})();
</script>
</body>
</html>

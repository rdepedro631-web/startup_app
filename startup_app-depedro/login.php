<?php
// 1. Force Error Visibility
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Load Auth Config
require_once __DIR__ . '/config/auth.php';

// 3. If already logged in, redirect to Dashboard
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errorMessage = '';

// 4. Handle Login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = attemptLogin($username, $password);

    if ($result['success']) {
        header('Location: index.php');
        exit;
    } else {
        $errorMessage = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PhoneVault System Admin Login — Authenticate to access inventory management.">
    <title>PhoneVault — System Admin Login</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        .pv-login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top center, rgba(108, 99, 255, 0.15) 0%, rgba(13, 15, 20, 0.95) 70%), var(--pv-bg);
            padding: 24px 16px;
        }

        .pv-login-card {
            width: 100%;
            max-width: 440px;
            background: var(--pv-surface) !important;
            border: 1px solid var(--pv-border) !important;
            border-radius: var(--pv-radius) !important;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6), 0 0 30px rgba(108, 99, 255, 0.1);
            overflow: hidden;
            backdrop-filter: blur(16px);
        }

        .pv-login-header {
            background: var(--pv-surface-2);
            border-bottom: 1px solid var(--pv-border);
            padding: 28px 24px 22px;
            text-align: center;
        }

        .pv-login-logo {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--pv-accent), #a855f7);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.4rem;
            box-shadow: 0 0 24px var(--pv-accent-glow);
            margin-bottom: 12px;
        }

        .pv-login-body {
            padding: 28px 24px;
        }

        .pv-toggle-pwd {
            background: var(--pv-surface-2) !important;
            border: 1px solid var(--pv-border) !important;
            border-left: none !important;
            color: var(--pv-muted) !important;
            cursor: pointer;
        }
        
        .pv-toggle-pwd:hover {
            color: var(--pv-text) !important;
        }
    </style>
</head>
<body>

<div class="pv-login-wrapper">
    <div class="pv-login-card animate-fade-in">
        
        <!-- Header -->
        <div class="pv-login-header">
            <div class="pv-login-logo">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h1 class="pv-page-title mb-1" style="font-size: 1.35rem;">System Admin Portal</h1>
            <p class="pv-card-sub mb-0">Sign in to manage the PhoneVault inventory catalog.</p>
        </div>

        <!-- Body -->
        <div class="pv-login-body">

            <!-- Alerts -->
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-4" role="alert" style="font-size: 0.82rem; border-radius: var(--pv-radius-sm);">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div><?= htmlspecialchars($errorMessage) ?></div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" id="adminLoginForm" novalidate>

                <!-- Username -->
                <div class="mb-3">
                    <label for="usernameInput" class="form-label pv-form-label">
                        <i class="bi bi-person-badge me-1"></i> Admin Username
                    </label>
                    <div class="input-group">
                        <span class="input-group-text pv-input-addon">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" id="usernameInput" name="username" required
                               class="form-control pv-input" 
                               placeholder="e.g., admin"
                               autocomplete="username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        <div class="invalid-feedback">Please enter your admin username.</div>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label for="passwordInput" class="form-label pv-form-label">
                        <i class="bi bi-lock me-1"></i> Admin Password
                    </label>
                    <div class="input-group">
                        <span class="input-group-text pv-input-addon">
                            <i class="bi bi-shield-lock"></i>
                        </span>
                        <input type="password" id="passwordInput" name="password" required
                               class="form-control pv-input border-end-0" 
                               placeholder="••••••••"
                               autocomplete="current-password">
                        <button type="button" class="input-group-text pv-toggle-pwd" id="togglePasswordBtn" onclick="togglePasswordVisibility()">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="d-grid mb-3">
                    <button type="submit" name="login_submit" class="btn btn-primary pv-btn-submit py-2">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Authenticate & Enter Dashboard
                    </button>
                </div>

            </form>

            <div class="text-center pt-2">
                <span class="badge pv-badge-online">
                    <span class="pv-status-dot"></span> System Online & Secure
                </span>
            </div>

        </div>

        <!-- Footer -->
        <div class="pv-panel-footer text-center" style="font-size: 0.72rem; color: var(--pv-muted);">
            PhoneVault Enterprise &copy; <?= date('Y') ?> &bull; System Administration
        </div>

    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Toggle Password Visibility
    function togglePasswordVisibility() {
        const input = document.getElementById('passwordInput');
        const icon = document.getElementById('togglePasswordIcon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }

    // Form validation
    (() => {
        const form = document.getElementById('adminLoginForm');
        form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    })();
</script>

</body>
</html>

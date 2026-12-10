<?php
/**
 * Administrator Login
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/authentication.php';

$woredaOfficeLogin = ($_GET['portal'] ?? '') === 'woreda' || ($_POST['portal'] ?? '') === 'woreda';

// Redirect if already logged in
if (isLoggedIn()) {
    if ($woredaOfficeLogin) {
        if (hasRole('woreda_office') && !hasRole('super_admin', 'office_admin')) {
            header('Location: woreda-office-portal.php');
            exit;
        }

        logoutUser(false);
        header('Location: login.php?portal=woreda');
        exit;
    }

    if (hasRole('woreda_office')) {
        logoutUser(false);
        header('Location: login.php');
        exit;
    }

    $landingPage = getPostLoginPage();
    header('Location: ' . $landingPage);
    exit;
}

$loginError = null;
if (($_GET['account'] ?? '') === 'inactive') {
    $loginError = 'This account is no longer active. Contact an administrator.';
} elseif (($_GET['account'] ?? '') === 'wrong_portal' && $woredaOfficeLogin) {
    $loginError = 'This account is not assigned to a Woreda office. Please use the regular staff login.';
} elseif (($_GET['account'] ?? '') === 'woreda_portal' && !$woredaOfficeLogin) {
    $loginError = 'Woreda office accounts must sign in through the Woreda Office login page.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!is_string($username) || !is_string($password) || trim($username) === '' || $password === '') {
        $loginError = 'Please enter both username/email and password.';
    } else {
        $res = attemptLogin(trim($username), $password);
        if ($res['success']) {
            if (
                !$woredaOfficeLogin
                && hasRole('woreda_office')
                && !hasRole('super_admin', 'office_admin')
            ) {
                logoutUser(false);
                header('Location: login.php?account=woreda_portal');
                exit;
            } elseif ($woredaOfficeLogin && !hasRole('woreda_office')) {
                logoutUser(false);
                header('Location: login.php?portal=woreda&account=wrong_portal');
                exit;
            } else {
                $landingPage = $woredaOfficeLogin
                    ? 'woreda-office-portal.php'
                    : getPostLoginPage();
                header('Location: ' . $landingPage);
                exit;
            }
        } else {
            $loginError = $woredaOfficeLogin && $res['message'] === 'Invalid username/email or inactive account.'
                ? 'No active account matches those details. Use the generated office username or registered email address, and ask an administrator to confirm the account is active.'
                : $res['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $woredaOfficeLogin ? 'Woreda Office Login' : 'Administrator Login' ?> | <?= htmlspecialchars(APP_SHORT_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #07162c 0%, #0d2f5d 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            max-width: 440px;
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            background: #ffffff;
            overflow: hidden;
        }
        .admin-site-footer {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0.4rem;
            margin: 0;
            padding: 1rem;
            border-top: 3px solid #fbbf24;
            border-radius: 0 0 20px 20px;
            background: linear-gradient(110deg, #0a1f44 0%, #123f73 100%);
            color: rgba(255, 255, 255, 0.78);
            font-size: 0.95rem;
            line-height: 1.5;
            text-align: center;
        }
        .admin-site-footer p {
            margin: 0;
        }
        .admin-site-footer__meta {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.4rem;
        }
        .admin-site-footer__copyright {
            color: #fff;
            font-weight: 600;
        }
        .admin-site-footer__icon {
            margin-right: 0.35rem;
            color: #fbbf24;
        }
        .admin-site-footer__credit strong {
            color: #fbbf24;
        }
        @media print {
            .admin-site-footer {
                display: none;
            }
        }
    </style>
</head>
<body class="p-3">
    <div class="login-card">
        <div class="bg-primary text-white p-4 text-center">
            <div class="rounded-circle bg-white text-primary d-inline-flex align-items-center justify-content-center p-3 mb-2 shadow-sm" style="width: 56px; height: 56px;">
                <i class="bi bi-shield-lock-fill fs-3 text-warning"></i>
            </div>
            <h5 class="fw-bold mb-0"><?= $woredaOfficeLogin ? 'Woreda Office Login' : 'Staff Administration Portal' ?></h5>
            <small class="text-white-50"><?= $woredaOfficeLogin ? 'Sign in with the office username and password provided by your administrator.' : 'Konso Zone Innovation Technology Office' ?></small>
        </div>

        <div class="p-4 p-md-5">
            <?php renderFlash(); ?>

            <?php if ($loginError): ?>
                <div class="alert alert-danger small py-2 d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div><?= htmlspecialchars($loginError) ?></div>
                </div>
            <?php endif; ?>

            <form action="login.php<?= $woredaOfficeLogin ? '?portal=woreda' : '' ?>" method="POST">
                <?= getCSRFInput() ?>
                <?php if ($woredaOfficeLogin): ?><input type="hidden" name="portal" value="woreda"><?php endif; ?>

                <div class="mb-3">
                    <label for="adminUsername" class="form-label small fw-bold text-dark"><?= $woredaOfficeLogin ? 'Office Username' : 'Username or Official Email' ?></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                        <input type="text" id="adminUsername" name="username" class="form-control bg-light border-start-0" required placeholder="<?= $woredaOfficeLogin ? 'Enter the username provided by your administrator' : 'Enter your username or email' ?>" autofocus autocomplete="username">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="adminPassword" class="form-label small fw-bold text-dark">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-muted"></i></span>
                        <input type="password" id="adminPassword" name="password" class="form-control bg-light border-start-0" required placeholder="Enter your password" autocomplete="current-password">
                        <button class="btn btn-light border" type="button" id="togglePasswordVisibility" aria-label="Show password" aria-pressed="false" aria-controls="adminPassword">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold rounded-pill shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-1"></i> <?= $woredaOfficeLogin ? 'Sign In to Woreda Office' : 'Sign In to Dashboard' ?>
                </button>
            </form>

            <div class="mt-4 pt-3 border-top text-center">
                <div class="mt-3">
                    <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-muted small text-decoration-none">
                        &larr; Visit Public Portal
                    </a>
                </div>
            </div>
        </div>
        <?php $adminFooterVariant = 'login'; require __DIR__ . '/admin-footer.php'; ?>
    </div>
    <script src="<?= BASE_URL ?>assets/js/password-visibility.js" defer></script>
</body>
</html>

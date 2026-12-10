<?php
/**
 * Authentication and RBAC Control
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['logged_in']);
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role_name'] ?? 'guest',
        'role_display' => $_SESSION['role_display'] ?? 'Guest',
        'directorate_id' => isset($_SESSION['directorate_id']) ? (int) $_SESSION['directorate_id'] : null
    ];
}

function hasRole(string ...$roles): bool {
    if (!isLoggedIn()) return false;

    static $roleCache = [];
    $userId = (int) $_SESSION['user_id'];
    if (!array_key_exists($userId, $roleCache)) {
        $rolesStatement = getDB()->prepare(
            'SELECT r.role_name
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = :user_id'
        );
        $rolesStatement->execute([':user_id' => $userId]);
        $roleCache[$userId] = $rolesStatement->fetchAll(PDO::FETCH_COLUMN);
    }

    return (bool) array_intersect($roles, $roleCache[$userId]);
}

function getPostLoginPage(): string {
    if (hasRole('super_admin', 'office_admin')) {
        return 'dashboard.php';
    }
    if (hasRole('directorate_officer')) {
        return 'directorate-requests.php';
    }
    if (hasRole('expert_contributor')) {
        ensureExpertAccountSchema();
        $expertStatement = getDB()->prepare(
            "SELECT COUNT(*)
             FROM expert_account_position_assignments eapa
             WHERE eapa.user_id = :id AND eapa.ended_at IS NULL"
        );
        $expertStatement->execute([':id' => (int) $_SESSION['user_id']]);
        return (int) $expertStatement->fetchColumn() > 0 ? 'expert-requests.php' : 'expert-accounts.php';
    }
    if (hasRole('woreda_office')) {
        return 'woreda-office-portal.php';
    }
    return 'dashboard.php';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in to access the administration panel.');
        header('Location: ' . BASE_URL . 'admin/login.php');
        exit;
    }

    $accountStatement = getDB()->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
    $accountStatement->execute([':id' => (int) $_SESSION['user_id']]);
    if ($accountStatement->fetchColumn() !== 'active') {
        logoutUser(false);
        header('Location: ' . BASE_URL . 'admin/login.php?account=inactive');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!hasRole(...$roles)) {
        http_response_code(403);
        $landingPage = getPostLoginPage();
        $landingLabel = hasRole('directorate_officer') ? 'Return to your service requests' : 'Return to Dashboard';
        $roleGuidance = hasRole('woreda_office')
            ? '<p>This Woreda Office account is limited to the Woreda workspace. To manage the website, switch to an administrator account.</p>
               <a href="' . BASE_URL . 'admin/login.php" style="color: #2980b9;">Switch to Administrator Login</a><br><br>'
            : '';
        die('
            <div style="font-family: sans-serif; padding: 40px; text-align: center;">
                <h2 style="color: #c0392b;">403 - Unauthorized Access</h2>
                <p>Your current user role does not possess the permissions required to view or modify this administrative module.</p>
                ' . $roleGuidance . '
                <a href="' . BASE_URL . 'admin/' . $landingPage . '" style="color: #2980b9;">' . $landingLabel . '</a>
            </div>
        ');
    }
}

function attemptLogin(string $usernameOrEmail, string $password): array {
    $db = getDB();
    
    $stmt = $db->prepare("
        SELECT u.*, r.role_name, r.display_name as role_display,
               (u.login_lockout_until > NOW()) AS login_is_locked
        FROM users u
        INNER JOIN user_roles ur ON u.id = ur.user_id
        INNER JOIN roles r ON ur.role_id = r.id
        WHERE (LOWER(u.username) = LOWER(:username) OR LOWER(u.email) = LOWER(:email))
          AND u.status = 'active'
        ORDER BY CASE r.role_name
            WHEN 'super_admin' THEN 1
            WHEN 'office_admin' THEN 2
            WHEN 'directorate_officer' THEN 3
            WHEN 'expert_contributor' THEN 4
            WHEN 'woreda_office' THEN 5
            ELSE 6
        END
        LIMIT 1
    ");
    $stmt->execute([
        ':username' => $usernameOrEmail,
        ':email' => $usernameOrEmail
    ]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Invalid username/email or inactive account.'];
    }

    $failedLoginAttempts = (int) ($user['failed_login_attempts'] ?? 0);
    if ($failedLoginAttempts >= 5) {
        if (!empty($user['login_is_locked'])) {
            return ['success' => false, 'message' => 'Account temporarily locked due to multiple failed login attempts. Try again after 15 minutes.'];
        }

        $clearLockout = $db->prepare(
            'UPDATE users
             SET failed_login_attempts = 0, login_lockout_until = NULL
             WHERE id = :id'
        );
        $clearLockout->execute([':id' => $user['id']]);
    }

    if (!password_verify($password, $user['password_hash'])) {
        $updateStmt = $db->prepare(
            'UPDATE users
             SET login_lockout_until = CASE
                     WHEN failed_login_attempts >= 4 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                     ELSE login_lockout_until
                 END,
                 failed_login_attempts = failed_login_attempts + 1
             WHERE id = :id'
        );
        $updateStmt->execute([':id' => $user['id']]);
        return ['success' => false, 'message' => 'Incorrect password entered.'];
    }

    $rolesStatement = $db->prepare(
        "SELECT r.role_name, r.display_name AS role_display
         FROM user_roles ur
         JOIN roles r ON r.id = ur.role_id
         WHERE ur.user_id = :user_id
         ORDER BY CASE r.role_name
             WHEN 'super_admin' THEN 1
             WHEN 'office_admin' THEN 2
             WHEN 'directorate_officer' THEN 3
             WHEN 'expert_contributor' THEN 4
             WHEN 'woreda_office' THEN 5
             ELSE 6
         END"
    );
    $rolesStatement->execute([':user_id' => (int) $user['id']]);
    $userRoles = $rolesStatement->fetchAll();
    if (!$userRoles) {
        return ['success' => false, 'message' => 'This account has no assigned administrative role. Contact an administrator.'];
    }

    // Reset failed attempts & set last login
    $resetStmt = $db->prepare(
        'UPDATE users
         SET failed_login_attempts = 0, login_lockout_until = NULL, last_login = NOW()
         WHERE id = :id'
    );
    $resetStmt->execute([':id' => $user['id']]);

    // Regenerate session id to protect against session fixation
    session_regenerate_id(true);

    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_names'] = array_column($userRoles, 'role_name');
    $_SESSION['role_name'] = $userRoles[0]['role_name'];
    $_SESSION['role_display'] = $userRoles[0]['role_display'];
    $_SESSION['directorate_id'] = isset($user['directorate_id']) ? (int) $user['directorate_id'] : null;

    logAudit('User Login', 'users', $user['id'], 'Successful administrative login.');

    return ['success' => true];
}

function logoutUser(bool $recordAudit = true): void {
    if ($recordAudit && isLoggedIn()) {
        logAudit('User Logout', 'users', $_SESSION['user_id'], 'User logged out.');
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

<?php
/**
 * Logout script
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the sign-out button to end your session.');
}

$returnToWoredaLogin = hasRole('woreda_office')
    && !hasRole('super_admin', 'office_admin');
$loginUrl = $returnToWoredaLogin ? 'login.php?portal=woreda' : 'login.php';
$csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!validateCSRFToken($csrfToken)) {
    logoutUser(false);
    header('Location: ' . $loginUrl);
    exit;
}

logoutUser();
header('Location: ' . $loginUrl);
exit;

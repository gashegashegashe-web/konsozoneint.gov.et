<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireLogin();

$requestId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($requestId === false) {
    http_response_code(404);
    exit('File not found.');
}

$db = getDB();
$requestStatement = $db->prepare(
    'SELECT id, directorate_id, assigned_expert_account_id, assigned_expert_id, supporting_document_path
     FROM service_requests
     WHERE id = :id
     LIMIT 1'
);
$requestStatement->execute([':id' => (int) $requestId]);
$request = $requestStatement->fetch();
if (!$request || !is_string($request['supporting_document_path'] ?? null)) {
    http_response_code(404);
    exit('File not found.');
}

$currentUser = getCurrentUser();
$hasAccess = hasRole('super_admin', 'office_admin');
$userId = (int) ($currentUser['id'] ?? 0);
$requestDirectorateId = (int) $request['directorate_id'];

if (!$hasAccess && hasRole('expert_contributor')) {
    $expertAccessStatement = $db->prepare(
        'SELECT EXISTS (
            SELECT 1
            FROM expert_account_position_assignments eapa
            JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
            WHERE eapa.user_id = :position_user_id
              AND eapa.ended_at IS NULL
              AND epa.directorate_id = :request_directorate_id
        ) OR :assigned_account_id = :current_user_id'
    );
    $expertAccessStatement->execute([
        ':position_user_id' => $userId,
        ':request_directorate_id' => $requestDirectorateId,
        ':assigned_account_id' => (int) ($request['assigned_expert_account_id'] ?? 0),
        ':current_user_id' => $userId,
    ]);
    $hasAccess = (bool) $expertAccessStatement->fetchColumn();
}

if (!$hasAccess && hasRole('directorate_officer')) {
    $directorateIds = getUserActiveLeadershipDirectorateIds(
        $db,
        $userId,
        isset($currentUser['directorate_id']) ? (int) $currentUser['directorate_id'] : null
    );
    if ($directorateIds) {
        $directorateList = implode(',', array_map('intval', $directorateIds));
        $hasAccess = in_array($requestDirectorateId, $directorateIds, true);
        if (!$hasAccess && !empty($request['assigned_expert_account_id'])) {
            $accountAccessStatement = $db->prepare(
                'SELECT EXISTS (
                    SELECT 1
                    FROM expert_account_position_assignments eapa
                    JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
                    WHERE eapa.user_id = :assigned_expert_account_id
                      AND eapa.ended_at IS NULL
                      AND epa.directorate_id IN (' . $directorateList . ')
                )'
            );
            $accountAccessStatement->execute([
                ':assigned_expert_account_id' => (int) $request['assigned_expert_account_id'],
            ]);
            $hasAccess = (bool) $accountAccessStatement->fetchColumn();
        }
        if (!$hasAccess && !empty($request['assigned_expert_id'])) {
            $legacyExpertAccessStatement = $db->prepare(
                'SELECT EXISTS (
                    SELECT 1
                    FROM expert_position_assignments epa
                    WHERE epa.expert_id = :assigned_expert_id
                      AND epa.directorate_id IN (' . $directorateList . ')
                )'
            );
            $legacyExpertAccessStatement->execute([
                ':assigned_expert_id' => (int) $request['assigned_expert_id'],
            ]);
            $hasAccess = (bool) $legacyExpertAccessStatement->fetchColumn();
        }
    }
}

if (!$hasAccess) {
    http_response_code(403);
    exit('You are not authorized to access this file.');
}

$storedPath = str_replace('\\', '/', $request['supporting_document_path']);
$allowedPrefixes = [
    'uploads/service_requests/' => 'service_requests',
    'uploads/documents/' => 'documents',
];
$uploadSubfolder = null;
$fileName = '';
foreach ($allowedPrefixes as $prefix => $subfolder) {
    if (strpos($storedPath, $prefix) === 0) {
        $uploadSubfolder = $subfolder;
        $fileName = substr($storedPath, strlen($prefix));
        break;
    }
}
if ($uploadSubfolder === null || $fileName === '' || basename($fileName) !== $fileName) {
    http_response_code(404);
    exit('File not found.');
}

$filePath = UPLOADS_PATH . $uploadSubfolder . DIRECTORY_SEPARATOR . $fileName;
$fileSize = is_file($filePath) && is_readable($filePath) ? filesize($filePath) : false;
if ($fileSize === false) {
    http_response_code(404);
    exit('File not found.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . rawurlencode($fileName) . '"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
readfile($filePath);

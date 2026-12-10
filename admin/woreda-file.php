<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';

requireRole('super_admin', 'office_admin', 'woreda_office');

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$recordId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!in_array($type, ['submission', 'message'], true) || $recordId === false) {
    http_response_code(404);
    exit('File not found.');
}

$table = $type === 'submission' ? 'woreda_submissions' : 'woreda_messages';
$db = getDB();
$fileStatement = $db->prepare(
    'SELECT office_id, attachment_path FROM ' . $table . ' WHERE id = :id LIMIT 1'
);
$fileStatement->execute([':id' => (int) $recordId]);
$record = $fileStatement->fetch();
if (!$record || !is_string($record['attachment_path'] ?? null)) {
    http_response_code(404);
    exit('File not found.');
}

if (!hasRole('super_admin', 'office_admin')) {
    $officeStatement = $db->prepare(
        'SELECT office_id FROM woreda_office_users WHERE user_id = :user_id LIMIT 1'
    );
    $officeStatement->execute([':user_id' => (int) ($_SESSION['user_id'] ?? 0)]);
    if ((int) $officeStatement->fetchColumn() !== (int) $record['office_id']) {
        http_response_code(403);
        exit('You are not authorized to access this file.');
    }
}

$storedPath = str_replace('\\', '/', $record['attachment_path']);
$prefix = 'uploads/woreda-private/';
if (strpos($storedPath, $prefix) !== 0) {
    http_response_code(404);
    exit('File not found.');
}
$fileName = substr($storedPath, strlen($prefix));
if ($fileName === '' || basename($fileName) !== $fileName) {
    http_response_code(404);
    exit('File not found.');
}

$privateDirectory = realpath(UPLOADS_PATH . 'woreda-private');
$filePath = realpath(UPLOADS_PATH . 'woreda-private' . DIRECTORY_SEPARATOR . $fileName);
if (
    $privateDirectory === false
    || $filePath === false
    || strpos($filePath, $privateDirectory . DIRECTORY_SEPARATOR) !== 0
    || !is_file($filePath)
    || !is_readable($filePath)
) {
    http_response_code(404);
    exit('File not found.');
}

$fileSize = filesize($filePath);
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

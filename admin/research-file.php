<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';

requireRole('super_admin', 'office_admin');

$tables = [
    'proposal' => 'rd_proposals',
    'paper' => 'rd_papers',
    'innovation' => 'rd_innovations',
];
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!isset($tables[$type]) || $id === false) {
    http_response_code(404);
    exit('File not found.');
}

$statement = getDB()->prepare('SELECT file_name FROM ' . $tables[$type] . ' WHERE id = :id LIMIT 1');
$statement->execute([':id' => $id]);
$storedPath = $statement->fetchColumn();
$relativePrefix = 'uploads/research/';

if (!is_string($storedPath) || !str_starts_with($storedPath, $relativePrefix) || basename($storedPath) !== substr($storedPath, strlen($relativePrefix))) {
    http_response_code(404);
    exit('File not found.');
}

$filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'research' . DIRECTORY_SEPARATOR . basename($storedPath);
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('File not found.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . rawurlencode(basename($storedPath)) . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);

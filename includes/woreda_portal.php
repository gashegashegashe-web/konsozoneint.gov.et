<?php

function generateWoredaTemporaryPassword(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
    $lastIndex = strlen($alphabet) - 1;
    $password = '';
    for ($index = 0; $index < 8; $index++) {
        $password .= $alphabet[random_int(0, $lastIndex)];
    }

    return $password;
}

function generateWoredaUsername(PDO $db): string
{
    $findUsername = $db->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
    $prefix = 'kzwInT';
    $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $lastIndex = strlen($alphabet) - 1;
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $username = $prefix;
        for ($index = 0; $index < 4; $index++) {
            $username .= $alphabet[random_int(0, $lastIndex)];
        }
        $findUsername->execute([':username' => $username]);
        if ($findUsername->fetchColumn() === false) {
            return $username;
        }
    }

    throw new RuntimeException('Could not generate a unique Woreda account username.');
}

function isValidWoredaPortalUrl(string $url): bool
{
    if ($url === '' || strlen($url) > 255 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $parts = parse_url($url);
    return is_array($parts)
        && isset($parts['host'])
        && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true);
}

function removeWoredaPortalUpload(?string $storedPath): bool
{
    if ($storedPath === null) {
        return true;
    }

    $normalizedPath = str_replace('\\', '/', $storedPath);
    if (strpos($normalizedPath, 'uploads/woreda-private/') !== 0) {
        error_log('Woreda portal attachment cleanup rejected an unexpected path.');
        return false;
    }

    $fileName = basename($normalizedPath);
    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
        error_log('Woreda portal attachment cleanup rejected an invalid filename.');
        return false;
    }

    $filePath = UPLOADS_PATH . 'woreda-private' . DIRECTORY_SEPARATOR . $fileName;
    if (!is_file($filePath)) {
        return true;
    }

    if (unlink($filePath)) {
        return true;
    }

    error_log('Woreda portal attachment cleanup failed: ' . $filePath);
    return false;
}

function uploadWoredaPortalAttachment(?array $file): ?string
{
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    return handleSecureUpload(
        $file,
        'woreda-private',
        ['pdf', 'doc', 'docx', 'xlsx', 'zip', 'jpg', 'jpeg', 'png']
    );
}

function woredaPortalStatusLabel(string $status): string
{
    $labels = [
        'submitted' => 'Submitted',
        'under_review' => 'Under review',
        'revision_requested' => 'Changes requested',
        'accepted' => 'Accepted',
    ];

    return $labels[$status] ?? 'Submitted';
}

function woredaPortalSubmissionTypeLabel(string $type): string
{
    $labels = [
        'report' => 'Report',
        'plan' => 'Plan',
        'letter' => 'Letter',
        'checklist' => 'Checklist',
        'resource' => 'Other resource',
    ];

    return $labels[$type] ?? $type;
}

function woredaPortalHelpRequestStatusLabel(string $status): string
{
    $labels = [
        'submitted' => 'Sent',
        'under_review' => 'Under review',
        'responded' => 'Response sent',
        'closed' => 'Closed',
    ];

    return $labels[$status] ?? 'Sent';
}

function woredaPortalFileLink(string $type, int $id): string
{
    return 'woreda-file.php?type=' . rawurlencode($type) . '&id=' . $id;
}

function woredaPortalMessageTypeLabel(string $type): string
{
    $labels = [
        'checklist' => 'Checklist',
        'official_letter' => 'Official letter',
        'plan' => 'Plan',
        'feedback' => 'Feedback',
    ];

    return $labels[$type] ?? $type;
}

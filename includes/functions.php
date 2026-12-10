<?php
/**
 * Helper Functions
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function sanitize(string $data): string {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function neutralizeCsvFormula(mixed $value): string {
    $cell = is_scalar($value) ? (string) $value : '';
    if (preg_match('/^[\x00-\x20]*[=+\-@]/', $cell) === 1) {
        return "'" . $cell;
    }

    return $cell;
}

function generateTrackingCode(): string {
    return 'KZIT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(8)));
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'text' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

function renderFlash(): void {
    $msg = getFlash();
    if ($msg) {
        echo '<div class="alert alert-' . htmlspecialchars($msg['type']) . ' alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($msg['text']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }
}

/**
 * Securely handle file upload with randomized filename and extension verification
 */
function handleSecureUpload(
    array $file,
    string $subfolder = 'documents',
    array $allowedExtensions = ALLOWED_DOC_EXT,
    ?int $maxFileSize = null
): string {
    if (!isset($file['error'], $file['tmp_name']) || is_array($file['error']) || !is_string($file['tmp_name'])) {
        throw new InvalidArgumentException('The uploaded file could not be processed.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The file upload failed. Please try again.');
    }

    $maxFileSize = $maxFileSize ?? MAX_UPLOAD_SIZE;
    $fileSize = filter_var($file['size'] ?? null, FILTER_VALIDATE_INT);
    if ($fileSize === false || $fileSize < 0) {
        throw new InvalidArgumentException('The uploaded file size could not be verified.');
    }
    if ($fileSize > $maxFileSize) {
        $maxFileSizeMb = $maxFileSize / (1024 * 1024);
        $sizeLabel = floor($maxFileSizeMb) === $maxFileSizeMb
            ? (string) (int) $maxFileSizeMb
            : rtrim(rtrim(number_format($maxFileSizeMb, 2), '0'), '.');
        throw new InvalidArgumentException('The uploaded file exceeds the ' . $sizeLabel . ' MB limit.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('The supporting document upload is invalid.');
    }

    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedExtensions, true)) {
        throw new InvalidArgumentException('This file type is not allowed.');
    }

    $allowedMimeTypes = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/zip', 'application/x-zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'zip' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed'],
        'xlsx' => ['application/zip', 'application/x-zip', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'mp4' => ['video/mp4', 'application/mp4'],
        'webm' => ['video/webm']
    ];
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowedMimeTypes[$fileExt] ?? [], true)) {
        throw new InvalidArgumentException('The uploaded file content does not match an allowed document type.');
    }

    $targetDir = UPLOADS_PATH . trim($subfolder, '/') . '/';
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('The upload directory could not be created.');
        }
    }

    // Generate non-guessable secure random filename
    $newFileName = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $fileExt;
    $destination = $targetDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'uploads/' . trim($subfolder, '/') . '/' . $newFileName;
    }

    throw new RuntimeException('The uploaded document could not be saved.');
}

/**
 * Log administrative audit trails
 */
function logAudit(string $action, ?string $table = null, ?int $recordId = null, ?string $details = null): void {
    try {
        $db = getDB();
        $userId = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id, details, ip_address) 
                              VALUES (:user_id, :action, :table, :record_id, :details, :ip)");
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':table' => $table,
            ':record_id' => $recordId,
            ':details' => $details,
            ':ip' => $ip
        ]);
    } catch (Exception $e) {
        error_log("Audit log failed: " . $e->getMessage());
    }
}

function expertDisplayName(array $expert, ?string $language = null): string
{
    $language = $language ?? siteLanguage();
    if ($language === 'am') {
        return trim((string) ($expert['full_name_am'] ?? ''));
    }
    return trim((string) ($expert['full_name'] ?? ''));
}

function getOrgProfile(): array {
    static $profile = null;
    if ($profile !== null) return $profile;

    try {
        $db = getDB();
        $stmt = $db->query("SELECT * FROM organization_profile LIMIT 1");
        $res = $stmt->fetch();
        if ($res) {
            $profile = $res;
            return $profile;
        }
    } catch (PDOException $exception) {
        error_log('Organization profile lookup failed: ' . $exception->getMessage());
    }

    return [
        'org_name_en' => APP_NAME_EN,
        'org_name_am' => APP_NAME_AM,
        'woreda' => 'Konso Zone',
        'zone' => 'Konso Zone',
        'region' => 'South Ethiopia Regional State',
        'head_name' => 'Ato Basha Banchalo',
        'head_title' => 'Head, Innovation and Technology Office',
        'address' => 'Karat Town, Konso Zone, South Ethiopia Regional State',
        'phone_primary' => '+251998596248',
        'email_official' => 'konsozoneinnovationtechnology@gmail.com',
        'address' => 'Karat Town, Konso Zone, South Ethiopia Regional State'
    ];
}

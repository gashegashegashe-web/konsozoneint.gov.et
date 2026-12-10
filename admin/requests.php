<?php
/**
 * Admin Service Requests Management & Expert Assignment
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
ensureExpertAccountSchema();
$directorates = getServiceRequestDirectorates();
$requestExpertAccounts = $db->query(
    "SELECT u.id, u.full_name, u.directorate_id,
            GROUP_CONCAT(DISTINCT epa.position_name ORDER BY epa.position_name SEPARATOR ', ') AS positions
     FROM users u
     JOIN user_roles ur ON ur.user_id = u.id
     JOIN roles r ON r.id = ur.role_id
     JOIN expert_account_position_assignments eapa ON eapa.user_id = u.id
     JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
     WHERE r.role_name = 'expert_contributor' AND u.status = 'active' AND eapa.ended_at IS NULL
     GROUP BY u.id, u.full_name, u.directorate_id
     ORDER BY u.full_name ASC"
)->fetchAll();
$requestExpertAccountsById = [];
foreach ($requestExpertAccounts as $expertAccount) {
    $requestExpertAccountsById[(int) $expertAccount['id']] = $expertAccount;
}

$rawDirectorateFilter = $_GET['directorate'] ?? 'all';
$directorateFilterId = is_scalar($rawDirectorateFilter) && ctype_digit((string) $rawDirectorateFilter)
    ? (int) $rawDirectorateFilter
    : null;
if ($directorateFilterId !== null && !isset($directorates[$directorateFilterId])) {
    $directorateFilterId = null;
}
$rawExpertFilter = $_GET['expert'] ?? 'all';
$expertFilterId = is_scalar($rawExpertFilter) && ctype_digit((string) $rawExpertFilter)
    ? (int) $rawExpertFilter
    : null;
if ($expertFilterId !== null && !isset($requestExpertAccountsById[$expertFilterId])) {
    $expertFilterId = null;
}

$requestFilterParams = [];
if ($directorateFilterId !== null) {
    $requestFilterParams['directorate'] = $directorateFilterId;
}
if ($expertFilterId !== null) {
    $requestFilterParams['expert'] = $expertFilterId;
}
$returnUrl = 'requests.php' . ($requestFilterParams ? '?' . http_build_query($requestFilterParams) : '');
$detailReturnUrl = static function (int $requestId) use ($requestFilterParams): string {
    return 'requests.php?' . http_build_query(['id' => $requestId] + $requestFilterParams);
};

function removeServiceRequestDocument(?string $documentPath): bool
{
    if ($documentPath === null || $documentPath === '') {
        return true;
    }

    $normalizedPath = str_replace('\\', '/', $documentPath);
    $allowedPrefixes = [
        'uploads/service_requests/' => 'service_requests',
        'uploads/documents/' => 'documents',
    ];
    $uploadSubfolder = null;
    $fileName = '';
    foreach ($allowedPrefixes as $prefix => $subfolder) {
        if (strpos($normalizedPath, $prefix) === 0) {
            $uploadSubfolder = $subfolder;
            $fileName = substr($normalizedPath, strlen($prefix));
            break;
        }
    }
    if ($uploadSubfolder === null) {
        error_log('Service request document cleanup skipped because its stored path is invalid.');
        return false;
    }

    if ($fileName === '' || basename($fileName) !== $fileName) {
        error_log('Service request document cleanup skipped because its stored filename is invalid.');
        return false;
    }

    $storedFile = UPLOADS_PATH . $uploadSubfolder . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($storedFile) && !unlink($storedFile)) {
        error_log('Service request document cleanup failed.');
        return false;
    }

    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_request') {
    verifyCSRFOrDie();

    $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($requestId === false) {
        setFlash('danger', 'Select a valid service request to delete.');
        header('Location: ' . $returnUrl);
        exit;
    }

    $findRequest = $db->prepare(
        'SELECT tracking_code, supporting_document_path
         FROM service_requests
         WHERE id = :id'
    );
    $findRequest->execute([':id' => (int) $requestId]);
    $requestToDelete = $findRequest->fetch();
    if (!$requestToDelete) {
        setFlash('warning', 'That service request could not be found.');
        header('Location: ' . $returnUrl);
        exit;
    }

    $deleteRequest = $db->prepare('DELETE FROM service_requests WHERE id = :id');
    $deleteRequest->execute([':id' => (int) $requestId]);
    if ($deleteRequest->rowCount() === 0) {
        setFlash('warning', 'That service request was already deleted or could not be found.');
        header('Location: ' . $returnUrl);
        exit;
    }

    logAudit(
        'Deleted Service Request',
        'service_requests',
        (int) $requestId,
        'Deleted request with tracking code ' . $requestToDelete['tracking_code']
    );
    $documentRemoved = removeServiceRequestDocument(
        is_string($requestToDelete['supporting_document_path'] ?? null)
            ? $requestToDelete['supporting_document_path']
            : null
    );
    setFlash(
        $documentRemoved ? 'success' : 'warning',
        $documentRemoved
            ? 'Service request and any supporting document deleted.'
            : 'Service request deleted, but its supporting document could not be removed. Check the server error log.'
    );
    header('Location: ' . $returnUrl);
    exit;
}

// Handle status and assignment updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_request') {
    verifyCSRFOrDie();

    $requestId = (int)$_POST['request_id'];
    $newStatus = sanitize($_POST['status'] ?? 'Submitted');
    $assignedExpertAccountId = !empty($_POST['assigned_expert_account_id']) ? (int) $_POST['assigned_expert_account_id'] : null;
    $adminFeedback = sanitize($_POST['admin_feedback'] ?? '');
    $priority = sanitize($_POST['priority'] ?? 'Normal');
    $rawDirectorateId = $_POST['directorate_id'] ?? '';
    $directorateId = is_scalar($rawDirectorateId) && ctype_digit((string) $rawDirectorateId)
        ? (int) $rawDirectorateId
        : 0;

    if (!isset($directorates[$directorateId])) {
        setFlash('danger', 'Please select a valid directorate for this request.');
        header('Location: ' . $detailReturnUrl($requestId));
        exit;
    }

    if ($assignedExpertAccountId !== null) {
        $validExpertAccount = $db->prepare(
            "SELECT COUNT(*)
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             JOIN expert_account_position_assignments eapa ON eapa.user_id = u.id
             JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
             WHERE u.id = :user_id
               AND u.status = 'active'
               AND r.role_name = 'expert_contributor'
               AND eapa.ended_at IS NULL
               AND epa.directorate_id = :directorate_id"
        );
        $validExpertAccount->execute([
            ':user_id' => $assignedExpertAccountId,
            ':directorate_id' => $directorateId,
        ]);
        if ((int) $validExpertAccount->fetchColumn() < 1) {
            setFlash('danger', 'Choose an active expert account with a position in the selected directorate.');
            header('Location: ' . $detailReturnUrl($requestId));
            exit;
        }
    }

    $stmt = $db->prepare("
        UPDATE service_requests 
        SET status = :status, directorate_id = :directorate_id,
            assigned_expert_account_id = :expert_account_id, assigned_expert_id = NULL,
            admin_feedback = :feedback, priority = :priority, updated_at = NOW()
        WHERE id = :id
    ");
    $stmt->execute([
        ':status' => $newStatus,
        ':directorate_id' => $directorateId,
        ':expert_account_id' => $assignedExpertAccountId,
        ':feedback' => $adminFeedback,
        ':priority' => $priority,
        ':id' => $requestId
    ]);

    logAudit(
        'Updated Service Request',
        'service_requests',
        $requestId,
        "Status changed to $newStatus, assigned to {$directorates[$directorateId]}, assigned to expert account $assignedExpertAccountId"
    );
    setFlash('success', 'Service request record updated successfully.');
    header('Location: ' . $detailReturnUrl($requestId));
    exit;
}

$requestConditions = [];
$requestParameters = [];
if ($directorateFilterId !== null) {
    $requestConditions[] = 'sr.directorate_id = :directorate_id';
    $requestParameters[':directorate_id'] = $directorateFilterId;
}
if ($expertFilterId !== null) {
    $requestConditions[] = 'sr.assigned_expert_account_id = :expert_account_id';
    $requestParameters[':expert_account_id'] = $expertFilterId;
}
$requestFilterSql = $requestConditions ? 'WHERE ' . implode(' AND ', $requestConditions) : '';
$requestStatement = $db->prepare("
    SELECT sr.*, s.title as service_title, s.slug as service_slug,
           COALESCE(account.full_name, e.full_name) as expert_name
    FROM service_requests sr 
    LEFT JOIN services s ON sr.service_id = s.id 
    LEFT JOIN users account ON sr.assigned_expert_account_id = account.id
    LEFT JOIN experts e ON sr.assigned_expert_id = e.id 
    $requestFilterSql
    ORDER BY sr.created_at DESC
");
$requestStatement->execute($requestParameters);
$requests = $requestStatement->fetchAll();

$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$activeRecord = null;
if ($selectedId > 0) {
    foreach ($requests as $r) {
        if ((int)$r['id'] === $selectedId) {
            $activeRecord = $r;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Request Management | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }</style>
</head>
<body class="p-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<div class="container-fluid">
    <?php renderFlash(); ?>

    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <form method="GET" action="requests.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-auto">
                <label for="directorate-filter" class="form-label fw-bold mb-0">View requests by directorate</label>
            </div>
            <div class="col-12 col-md-5 col-lg-4">
                <select id="directorate-filter" name="directorate" class="form-select">
                    <option value="all" <?= $directorateFilterId === null ? 'selected' : '' ?>>All Directorates</option>
                    <?php foreach ($directorates as $directorateId => $directorateName): ?>
                        <option value="<?= (int) $directorateId ?>" <?= $directorateFilterId === $directorateId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($directorateName, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-auto">
                <label for="expert-filter" class="form-label fw-bold mb-0">View requests by expert account</label>
            </div>
            <div class="col-12 col-md-5 col-lg-4">
                <select id="expert-filter" name="expert" class="form-select">
                    <option value="all" <?= $expertFilterId === null ? 'selected' : '' ?>>All Expert Accounts</option>
                    <?php foreach ($requestExpertAccounts as $expertAccount): ?>
                        <option value="<?= (int) $expertAccount['id'] ?>" <?= $expertFilterId === (int) $expertAccount['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($expertAccount['full_name'] . ' — ' . ($directorates[(int) $expertAccount['directorate_id']] ?? 'Directorate not set'), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
            <?php if ($requestFilterParams): ?>
                <div class="col-auto">
                    <a href="requests.php" class="btn btn-outline-secondary">Show all</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!$requests): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary" aria-hidden="true"></i>
            <h5 class="fw-bold text-dark"><?= $requestFilterParams ? 'No requests match these filters' : 'No service requests yet' ?></h5>
            <p class="mb-0"><?= $requestFilterParams ? 'Choose another directorate or expert, or show all requests to continue.' : 'Submitted requests will appear here when they arrive.' ?></p>
        </div>
    <?php else: ?>
    <div class="row g-4">
        <!-- Request List Table -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-3">
                    <?php if ($directorateFilterId === null && $expertFilterId === null): ?>
                        All Submitted Requests
                    <?php else: ?>
                        Requests
                        <?= $directorateFilterId !== null ? ' — ' . htmlspecialchars($directorates[$directorateFilterId], ENT_QUOTES, 'UTF-8') : '' ?>
                        <?= $expertFilterId !== null ? ' — ' . htmlspecialchars($requestExpertAccountsById[$expertFilterId]['full_name'], ENT_QUOTES, 'UTF-8') : '' ?>
                    <?php endif; ?>
                    (<?= count($requests) ?>)
                </h5>
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-hover align-middle small">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Tracking Code</th>
                                <th>Applicant</th>
                                <th>Service</th>
                                <th>Directorate</th>
                                <th>Status</th>
                                <th>Assigned Expert</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                                <tr class="<?= ($activeRecord && $activeRecord['id'] == $req['id']) ? 'table-primary' : '' ?>">
                                    <td><span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($req['tracking_code']) ?></span></td>
                                    <td>
                                        <strong><?= htmlspecialchars($req['full_name']) ?></strong><br>
                                        <span class="text-muted"><?= htmlspecialchars($req['phone']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($req['service_title'] ?? 'General') ?></td>
                                    <td><?= htmlspecialchars($directorates[(int) $req['directorate_id']] ?? $directorates[4], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge bg-<?= ($req['status'] === 'Completed') ? 'success' : (($req['status'] === 'In Progress') ? 'primary' : 'warning text-dark') ?>">
                                            <?= htmlspecialchars($req['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($req['expert_name'] ?? 'Unassigned') ?></td>
                                    <td class="text-nowrap">
                                        <a href="requests.php?<?= htmlspecialchars(http_build_query(['id' => (int) $req['id']] + $requestFilterParams), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-primary">Review</a>
                                        <form method="POST" action="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>" class="d-inline" onsubmit="return confirm('Permanently delete this service request and its supporting document, if any? This cannot be undone.');">
                                            <?= getCSRFInput() ?>
                                            <input type="hidden" name="action" value="delete_request">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete request <?= htmlspecialchars($req['tracking_code'], ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Detail & Status Update Drawer -->
        <?php if ($activeRecord): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-pencil-square text-primary me-2"></i> Manage Ticket: <?= htmlspecialchars($activeRecord['tracking_code']) ?></h5>
                    
                    <div class="bg-light p-3 rounded-3 small mb-3">
                        <div class="mb-1"><strong>Applicant:</strong> <?= htmlspecialchars($activeRecord['full_name']) ?> (<?= htmlspecialchars($activeRecord['institution_name'] ?? 'Individual') ?>)</div>
                        <div class="mb-1"><strong>Phone / Email:</strong> <?= htmlspecialchars($activeRecord['phone']) ?> | <?= htmlspecialchars($activeRecord['email']) ?></div>
                        <div class="mb-1"><strong>Kebele / Location:</strong> <?= htmlspecialchars($activeRecord['woreda_kebele'] ?? 'Not specified') ?></div>
                        <div class="mb-1"><strong>Submission Date:</strong> <?= htmlspecialchars($activeRecord['created_at']) ?></div>
                        <div class="mb-1"><strong>Assigned Directorate:</strong> <?= htmlspecialchars($directorates[(int) $activeRecord['directorate_id']] ?? $directorates[4], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="mt-2 text-secondary">
                            <strong><?= ($activeRecord['service_slug'] ?? '') === 'student-apprenticeship-industrial-training' ? 'Student Application Details:' : 'Problem Statement:' ?></strong><br>
                            <?= nl2br(htmlspecialchars($activeRecord['problem_description'])) ?>
                        </div>
                        <?php if (!empty($activeRecord['supporting_document_path'])): ?>
                            <div class="mt-3">
                                <strong>Supporting Document:</strong>
                                <a href="<?= htmlspecialchars(BASE_URL . 'admin/request-document.php?id=' . (int) $activeRecord['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    View or download attachment
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form action="requests.php" method="POST">
                        <?= getCSRFInput() ?>
                        <input type="hidden" name="action" value="update_request">
                        <input type="hidden" name="request_id" value="<?= $activeRecord['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Assign to Directorate</label>
                            <select name="directorate_id" class="form-select" required>
                                <?php foreach ($directorates as $directorateId => $directorateName): ?>
                                    <option value="<?= (int) $directorateId ?>" <?= (int) $activeRecord['directorate_id'] === $directorateId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($directorateName, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Update Request Status</label>
                            <select name="status" class="form-select">
                                <?php 
                                    $statuses = ['Submitted', 'Under Review', 'Accepted', 'In Progress', 'Completed', 'Rejected'];
                                    foreach ($statuses as $st):
                                ?>
                                    <option value="<?= $st ?>" <?= ($activeRecord['status'] === $st) ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Priority Level</label>
                            <select name="priority" class="form-select">
                                <option value="Low" <?= ($activeRecord['priority'] === 'Low') ? 'selected' : '' ?>>Low</option>
                                <option value="Normal" <?= ($activeRecord['priority'] === 'Normal') ? 'selected' : '' ?>>Normal</option>
                                <option value="Urgent" <?= ($activeRecord['priority'] === 'Urgent') ? 'selected' : '' ?>>Urgent</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Assign to Expert Account</label>
                            <select name="assigned_expert_account_id" class="form-select">
                                <option value="">-- No Expert Account Assigned --</option>
                                <?php foreach ($requestExpertAccounts as $expertAccount): ?>
                                    <option value="<?= (int) $expertAccount['id'] ?>" <?= (int) ($activeRecord['assigned_expert_account_id'] ?? 0) === (int) $expertAccount['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(
                                            $expertAccount['full_name']
                                                . ' — ' . ($expertAccount['positions'] ?: 'No position')
                                                . ' (' . ($directorates[(int) $expertAccount['directorate_id']] ?? 'Directorate not set') . ')',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Official Feedback / Closure Notes (Visible to Citizen)</label>
                            <textarea name="admin_feedback" class="form-control" rows="3" placeholder="Provide assignment updates, resolution details, or guidance..."><?= htmlspecialchars($activeRecord['admin_feedback'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold rounded-pill">
                            Save Changes & Update Tracking Record
                        </button>
                    </form>
                    <form method="POST" action="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>" class="mt-3" onsubmit="return confirm('Permanently delete this service request and its supporting document, if any? This cannot be undone.');">
                        <?= getCSRFInput() ?>
                        <input type="hidden" name="action" value="delete_request">
                        <input type="hidden" name="request_id" value="<?= (int) $activeRecord['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger w-100 fw-bold rounded-pill">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i> Delete Service Request
                        </button>
                    </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

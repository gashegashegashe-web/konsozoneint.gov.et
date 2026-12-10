<?php
/**
 * Expert-assigned service request viewer
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireRole('expert_contributor');

$db = getDB();
ensureExpertAccountSchema();
$currentUser = getCurrentUser();
$isDirectorateOfficer = hasRole('directorate_officer');
if ($isDirectorateOfficer) {
    $requestVisibilityCondition = "(EXISTS (
        SELECT 1
        FROM directorate_leadership_assignments dla
        WHERE dla.user_id = :leader_account_id
          AND dla.ended_at IS NULL
          AND dla.directorate_id = sr.directorate_id
    ))";
} else {
    $requestVisibilityCondition = "(sr.assigned_expert_account_id = :assigned_account_id
        OR EXISTS (
            SELECT 1
            FROM expert_account_position_assignments eapa
            JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
            WHERE eapa.user_id = :position_account_id
              AND eapa.ended_at IS NULL
              AND epa.directorate_id = sr.directorate_id
        ))";
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action !== 'update_expert_request') {
        http_response_code(400);
        exit('Invalid service request action.');
    }

    $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : '';
    $expertResponse = is_string($_POST['expert_response'] ?? null) ? trim($_POST['expert_response']) : null;
    $allowedStatuses = ['Under Review', 'Accepted', 'In Progress', 'Completed', 'Rejected'];
    if ($requestId === false || !in_array($newStatus, $allowedStatuses, true) || $expertResponse === null) {
        setFlash('danger', 'Select a valid request status and provide a valid response.');
        header('Location: expert-requests.php');
        exit;
    }

    try {
        $db->beginTransaction();
        $ownedRequestStatement = $db->prepare(
            'SELECT id, directorate_id, assigned_expert_account_id
             FROM service_requests
             WHERE id = :id
             FOR UPDATE'
        );
        $ownedRequestStatement->execute([':id' => (int) $requestId]);
        $ownedRequest = $ownedRequestStatement->fetch();
        $hasRequestAccess = $ownedRequest
            && (int) ($ownedRequest['assigned_expert_account_id'] ?? 0) === (int) $currentUser['id'];
        if ($isDirectorateOfficer) {
            $hasRequestAccess = false;
        }
        if ($ownedRequest && !$hasRequestAccess && $isDirectorateOfficer) {
            $leadershipAccessStatement = $db->prepare(
                'SELECT id
                 FROM directorate_leadership_assignments
                 WHERE user_id = :user_id
                   AND ended_at IS NULL
                   AND directorate_id = :directorate_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $leadershipAccessStatement->execute([
                ':user_id' => (int) $currentUser['id'],
                ':directorate_id' => (int) $ownedRequest['directorate_id'],
            ]);
            $hasRequestAccess = $leadershipAccessStatement->fetchColumn() !== false;
        }
        if ($ownedRequest && !$hasRequestAccess && !$isDirectorateOfficer) {
            $positionAccessStatement = $db->prepare(
                'SELECT eapa.id
                 FROM expert_account_position_assignments eapa
                 JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
                 WHERE eapa.user_id = :user_id
                   AND eapa.ended_at IS NULL
                   AND epa.directorate_id = :directorate_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $positionAccessStatement->execute([
                ':user_id' => (int) $currentUser['id'],
                ':directorate_id' => (int) $ownedRequest['directorate_id'],
            ]);
            $hasRequestAccess = $positionAccessStatement->fetchColumn() !== false;
        }
        if (!$hasRequestAccess) {
            $db->rollBack();
            setFlash(
                'danger',
                $isDirectorateOfficer
                    ? 'You can manage only requests from your active Group Leader directorate.'
                    : 'You can manage only requests assigned to your account or covered by your active positions.'
            );
            header('Location: expert-requests.php');
            exit;
        }

        $updateRequestStatement = $db->prepare(
            'UPDATE service_requests
             SET status = :status, admin_feedback = :feedback, updated_at = NOW()
             WHERE id = :id'
        );
        $updateRequestStatement->execute([
            ':status' => $newStatus,
            ':feedback' => $expertResponse,
            ':id' => (int) $requestId,
        ]);
        $db->commit();
        logAudit(
            'Expert Updated Directorate Service Request',
            'service_requests',
            (int) $requestId,
            'Expert account ' . (int) $currentUser['id'] . ' updated status to ' . $newStatus
        );
        setFlash('success', 'Request status and response updated.');
        header('Location: expert-requests.php?id=' . (int) $requestId);
        exit;
    } catch (PDOException $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

$accountStatement = $db->prepare(
    'SELECT u.expert_position AS home_position,
            u.directorate_id AS home_directorate_id,
            (SELECT COUNT(*)
             FROM expert_account_position_assignments eapa
             WHERE eapa.user_id = u.id AND eapa.ended_at IS NULL) AS assigned_position_count
     FROM users u
     WHERE u.id = :id
     LIMIT 1'
);
$accountStatement->execute([':id' => (int) $currentUser['id']]);
$account = $accountStatement->fetch();

if (!$account || (int) ($account['assigned_position_count'] ?? 0) < 1) {
    setFlash('warning', 'No positions are assigned to your expert account yet. Please contact the super administrator.');
    header('Location: expert-accounts.php');
    exit;
}
$directorates = getServiceRequestDirectorates();
$assignedPositionsStatement = $db->prepare(
    'SELECT eapa.id AS account_position_id, eapa.assignment_type, eapa.has_assignment_letter,
            eapa.created_at, eapa.ended_at, eapa.end_reason,
            epa.directorate_id, epa.position_name
     FROM expert_account_position_assignments eapa
     JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
     WHERE eapa.user_id = :user_id
     ORDER BY (eapa.ended_at IS NULL) DESC, epa.directorate_id ASC, epa.position_name ASC'
);
$assignedPositionsStatement->execute([':user_id' => (int) $currentUser['id']]);
$assignedPositions = $assignedPositionsStatement->fetchAll();

$requestStatement = $db->prepare(
    "SELECT sr.id, sr.tracking_code, sr.full_name, sr.phone, sr.status, sr.priority,
            sr.created_at, sr.directorate_id, s.title AS service_title,
            assigned.full_name AS assigned_expert_name
     FROM service_requests sr
     LEFT JOIN services s ON s.id = sr.service_id
     LEFT JOIN users assigned ON assigned.id = sr.assigned_expert_account_id
     WHERE $requestVisibilityCondition
     ORDER BY sr.created_at DESC, sr.id DESC"
);
$requestParameters = [':leader_account_id' => (int) $currentUser['id']];
if (!$isDirectorateOfficer) {
    $requestParameters[':assigned_account_id'] = (int) $currentUser['id'];
    $requestParameters[':position_account_id'] = (int) $currentUser['id'];
}
$requestStatement->execute($requestParameters);
$requests = $requestStatement->fetchAll();

$selectedId = isset($_GET['id']) && ctype_digit((string) $_GET['id'])
    ? (int) $_GET['id']
    : 0;
$selectedRequest = null;
if ($selectedId > 0) {
    $detailStatement = $db->prepare(
        "SELECT sr.id, sr.directorate_id, sr.assigned_expert_account_id,
                sr.tracking_code, sr.full_name, sr.institution_name, sr.phone,
                sr.email, sr.woreda_kebele, sr.problem_description, sr.preferred_date,
                sr.supporting_document_path, sr.status, sr.priority, sr.admin_feedback, sr.created_at,
                s.title AS service_title, assigned.full_name AS assigned_expert_name
         FROM service_requests sr
         LEFT JOIN services s ON s.id = sr.service_id
         LEFT JOIN users assigned ON assigned.id = sr.assigned_expert_account_id
         WHERE sr.id = :id
           AND $requestVisibilityCondition
         LIMIT 1"
    );
    $detailParameters = [
        ':id' => $selectedId,
        ':leader_account_id' => (int) $currentUser['id'],
    ];
    if (!$isDirectorateOfficer) {
        $detailParameters[':assigned_account_id'] = (int) $currentUser['id'];
        $detailParameters[':position_account_id'] = (int) $currentUser['id'];
    }
    $detailStatement->execute($detailParameters);
    $selectedRequest = $detailStatement->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Expert Account | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; }</style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php renderFlash(); ?>
    <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" aria-labelledby="expert-employed-position-heading">
        <h2 class="h5 fw-bold mb-2" id="expert-employed-position-heading">My Employed Position</h2>
        <p class="text-muted">This is the permanent home position and directorate selected by the administrator when your expert account was created.</p>
        <dl class="row mb-0">
            <dt class="col-sm-3">Position</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($account['home_position'] ?: 'Not recorded', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt class="col-sm-3">Directorate</dt>
            <dd class="col-sm-9 mb-0"><?= htmlspecialchars($directorates[(int) $account['home_directorate_id']] ?? 'Not recorded', ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
    </section>
    <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" aria-labelledby="expert-all-positions-heading">
        <h2 class="h5 fw-bold mb-2" id="expert-all-positions-heading">All Positions Assigned to Me</h2>
        <p class="text-muted">Your permanent position, any other official positions, and additional duties are listed here. Assignment letters are provided for additional duties.</p>
        <?php if (!$assignedPositions): ?>
            <p class="mb-0">No positions are currently assigned to your account.</p>
        <?php else: ?>
            <div class="d-grid gap-3">
                <?php foreach ($assignedPositions as $assignedPosition): ?>
                    <?php $effectiveDate = new DateTimeImmutable((string) $assignedPosition['created_at']); ?>
                    <article class="border rounded-3 p-3">
                        <h3 class="h6 fw-bold mb-2"><?= htmlspecialchars($assignedPosition['position_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="mb-1"><strong>Directorate:</strong> <?= htmlspecialchars($directorates[(int) $assignedPosition['directorate_id']] ?? 'Unknown directorate', ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mb-1"><strong>Assignment type:</strong> <?= $assignedPosition['assignment_type'] === 'primary'
                            ? 'Permanent employed position'
                            : ($assignedPosition['assignment_type'] === 'official' ? 'Official position' : 'Additional Duty Assignment (ውክልና/ተወካይ)') ?></p>
                        <p class="mb-<?= !empty($assignedPosition['has_assignment_letter']) ? '1' : '0' ?>"><strong>Effective date:</strong> <?= htmlspecialchars($effectiveDate->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if ($assignedPosition['ended_at'] !== null): ?>
                            <p class="mb-1"><strong>Ended:</strong> <?= htmlspecialchars((new DateTimeImmutable((string) $assignedPosition['ended_at']))->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($assignedPosition['end_reason'])): ?>
                                <p class="mb-1"><strong>Reason:</strong> <?= htmlspecialchars($assignedPosition['end_reason'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($assignedPosition['has_assignment_letter'])): ?>
                            <a class="btn btn-sm btn-primary" href="delegation-letter.php?id=<?= (int) $assignedPosition['account_position_id'] ?>">View / print Additional Duty Assignment letter</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section aria-labelledby="expert-service-requests-heading">
        <h2 class="h5 fw-bold mb-2" id="expert-service-requests-heading">Service Requests for My Team and Positions</h2>
        <p class="text-muted"><?= $isDirectorateOfficer
            ? 'Requests from your active Group Leader directorate appear here. You can update their status and response.'
            : 'Requests assigned to your account or covered by your active positions appear here. You can update their status and response.' ?></p>
    <?php if ($selectedId > 0 && !$selectedRequest): ?>
        <div class="alert alert-warning"><?= $isDirectorateOfficer
            ? 'This request is outside your active Group Leader directorate.'
            : 'This request is not assigned to your account or covered by your active positions.' ?></div>
    <?php elseif ($selectedRequest): ?>
        <p><a class="text-decoration-none" href="expert-requests.php"><i class="bi bi-arrow-left me-1"></i>Back to assigned requests</a></p>
        <section class="card border-0 shadow-sm rounded-4 p-4">
            <span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($selectedRequest['tracking_code'], ENT_QUOTES, 'UTF-8') ?></span>
            <h2 class="h4 fw-bold mt-2"><?= htmlspecialchars($selectedRequest['service_title'] ?? 'General Service Request', ENT_QUOTES, 'UTF-8') ?></h2>
            <dl class="row">
                <dt class="col-sm-3">Requester</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['full_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Directorate</dt><dd class="col-sm-9"><?= htmlspecialchars($directorates[(int) $selectedRequest['directorate_id']] ?? 'Unknown directorate', ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Assigned Expert</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['assigned_expert_name'] ?: 'Not assigned', ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Institution</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['institution_name'] ?: 'Individual', ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Phone</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['phone'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['email'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Location</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['woreda_kebele'] ?: 'Not specified', ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-3">Preferred date</dt><dd class="col-sm-9"><?= htmlspecialchars($selectedRequest['preferred_date'] ?: 'Not specified', ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
            <h3 class="h6 fw-bold">Support Needed</h3>
            <div class="bg-light rounded-3 p-3"><?= nl2br(htmlspecialchars($selectedRequest['problem_description'], ENT_QUOTES, 'UTF-8')) ?></div>
            <?php if (!empty($selectedRequest['supporting_document_path'])): ?>
                <p class="mt-3 mb-0"><strong>Supporting document:</strong> <a href="<?= htmlspecialchars(BASE_URL . 'admin/request-document.php?id=' . (int) $selectedRequest['id'], ENT_QUOTES, 'UTF-8') ?>">View or download</a></p>
            <?php endif; ?>
            <form method="POST" action="expert-requests.php?id=<?= (int) $selectedRequest['id'] ?>" class="mt-4 border-top pt-4">
                <?= getCSRFInput() ?>
                <input type="hidden" name="action" value="update_expert_request">
                <input type="hidden" name="request_id" value="<?= (int) $selectedRequest['id'] ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="expert-request-status">Update status</label>
                    <select class="form-select" id="expert-request-status" name="status" required>
                        <?php foreach (['Under Review', 'Accepted', 'In Progress', 'Completed', 'Rejected'] as $status): ?>
                            <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedRequest['status'] === $status ? 'selected' : '' ?>>
                                <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="expert-request-response">Response to requester</label>
                    <textarea class="form-control" id="expert-request-response" name="expert_response" rows="4" placeholder="Provide an update, guidance, or resolution details visible on the public tracking page."><?= htmlspecialchars($selectedRequest['admin_feedback'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Save Status and Response</button>
            </form>
        </section>
    <?php elseif (!$requests): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            <h2 class="h5 fw-bold text-dark">No requests assigned yet</h2>
            <p class="mb-0"><?= $isDirectorateOfficer
                ? 'Requests from your active Group Leader directorate will appear here.'
                : 'Requests assigned to your account or covered by your active positions will appear here.' ?></p>
        </div>
    <?php else: ?>
        <section class="card border-0 shadow-sm rounded-4 p-4">
            <h3 class="h6 fw-bold mb-3"><?= $isDirectorateOfficer
                ? 'Requests in your Group Leader directorate'
                : 'Requests available to your positions' ?> (<?= count($requests) ?>)</h3>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Tracking Code</th><th>Requester</th><th>Directorate</th><th>Service</th><th>Assigned Expert</th><th>Submitted</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($request['tracking_code'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><strong><?= htmlspecialchars($request['full_name'], ENT_QUOTES, 'UTF-8') ?></strong><br><small class="text-muted"><?= htmlspecialchars($request['phone'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                <td><?= htmlspecialchars($directorates[(int) $request['directorate_id']] ?? 'Unknown directorate', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['service_title'] ?? 'General Service Request', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['assigned_expert_name'] ?: 'Not assigned', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><a class="btn btn-sm btn-outline-primary" href="expert-requests.php?id=<?= (int) $request['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

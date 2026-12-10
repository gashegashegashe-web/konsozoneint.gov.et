<?php
/**
 * Directorate-scoped Service Request Viewer
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireRole('directorate_officer');

$currentUser = getCurrentUser();
$directorates = getServiceRequestDirectorates();
$db = getDB();
ensureExpertAccountSchema();
$directorateIds = getUserActiveLeadershipDirectorateIds(
    $db,
    (int) $currentUser['id'],
    isset($currentUser['directorate_id']) ? (int) $currentUser['directorate_id'] : null
);
if (!$directorateIds) {
    http_response_code(403);
    exit('This account is not assigned to a valid directorate Group Leader duty. Please contact an administrator.');
}
$directorateScopeParameters = [];
$createDirectoratePlaceholders = static function (string $prefix) use ($directorateIds, &$directorateScopeParameters): string {
    $placeholders = [];
    foreach ($directorateIds as $index => $id) {
        $placeholder = ':' . $prefix . $index;
        $placeholders[] = $placeholder;
        $directorateScopeParameters[$placeholder] = $id;
    }

    return implode(', ', $placeholders);
};
$requestDirectorates = $createDirectoratePlaceholders('request_directorate_');
$accountDirectorates = $createDirectoratePlaceholders('account_directorate_');
$legacyDirectorates = $createDirectoratePlaceholders('legacy_directorate_');

$requestStatement = $db->prepare(
    "SELECT sr.id, sr.directorate_id, sr.tracking_code, sr.full_name, sr.phone, sr.status, sr.created_at,
            s.title AS service_title, s.slug AS service_slug,
            COALESCE(account.full_name, e.full_name) AS expert_name
     FROM service_requests sr
     LEFT JOIN services s ON s.id = sr.service_id
     LEFT JOIN users account ON account.id = sr.assigned_expert_account_id
     LEFT JOIN experts e ON e.id = sr.assigned_expert_id
     WHERE (sr.directorate_id IN ($requestDirectorates)
            OR sr.assigned_expert_account_id IN (
                SELECT eapa.user_id
                FROM expert_account_position_assignments eapa
                JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
                WHERE epa.directorate_id IN ($accountDirectorates)
                  AND eapa.ended_at IS NULL
            )
            OR sr.assigned_expert_id IN (
                SELECT epa.expert_id
                FROM expert_position_assignments epa
                WHERE epa.directorate_id IN ($legacyDirectorates)
            ))
     ORDER BY sr.created_at DESC, sr.id DESC"
);
$requestStatement->execute($directorateScopeParameters);
$requests = $requestStatement->fetchAll();

$rawRequestId = $_GET['id'] ?? '';
$selectedId = is_scalar($rawRequestId) && ctype_digit((string) $rawRequestId)
    ? (int) $rawRequestId
    : 0;
$selectedRequest = null;
$requestNotFound = false;
if ($selectedId > 0) {
    $detailStatement = $db->prepare(
        "SELECT sr.id, sr.directorate_id, sr.tracking_code, sr.full_name, sr.institution_name, sr.phone, sr.email,
                sr.woreda_kebele, sr.problem_description, sr.preferred_date,
                sr.supporting_document_path, sr.status, sr.priority, sr.created_at,
                s.title AS service_title, s.slug AS service_slug,
                COALESCE(account.full_name, e.full_name) AS expert_name
         FROM service_requests sr
         LEFT JOIN services s ON s.id = sr.service_id
         LEFT JOIN users account ON account.id = sr.assigned_expert_account_id
         LEFT JOIN experts e ON e.id = sr.assigned_expert_id
         WHERE sr.id = :id
           AND (sr.directorate_id IN ($requestDirectorates)
                OR sr.assigned_expert_account_id IN (
                    SELECT eapa.user_id
                    FROM expert_account_position_assignments eapa
                    JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
                    WHERE epa.directorate_id IN ($accountDirectorates)
                      AND eapa.ended_at IS NULL
                )
                OR sr.assigned_expert_id IN (
                    SELECT epa.expert_id
                    FROM expert_position_assignments epa
                    WHERE epa.directorate_id IN ($legacyDirectorates)
                ))
         LIMIT 1"
    );
    $detailStatement->execute(array_merge([
        ':id' => $selectedId,
    ], $directorateScopeParameters));
    $selectedRequest = $detailStatement->fetch() ?: null;
    $requestNotFound = $selectedRequest === null;
    if ($requestNotFound) {
        http_response_code(404);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Directorate Requests | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }</style>
</head>
<body class="p-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php if ($requestNotFound): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="h5 fw-bold">Request not found</h2>
            <p class="text-muted">This request does not exist or is not assigned to a directorate under your Group Leader duties.</p>
            <a class="btn btn-outline-primary align-self-start" href="directorate-requests.php">Return to your requests</a>
        </div>
    <?php elseif ($selectedRequest): ?>
        <p><a href="directorate-requests.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to your requests</a></p>
        <section class="card border-0 shadow-sm rounded-4 p-4 bg-white" aria-labelledby="request-detail-heading">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($selectedRequest['tracking_code'], ENT_QUOTES, 'UTF-8') ?></span>
                    <h2 class="h4 fw-bold mt-2 mb-1" id="request-detail-heading"><?= htmlspecialchars($selectedRequest['service_title'] ?? 'General Service Request', ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="text-muted mb-0">Submitted <?= htmlspecialchars($selectedRequest['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="text-nowrap">
                    <span class="badge bg-<?= $selectedRequest['status'] === 'Completed' ? 'success' : (($selectedRequest['status'] === 'In Progress') ? 'primary' : 'warning text-dark') ?>">
                        <?= htmlspecialchars($selectedRequest['status'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="badge bg-secondary"><?= htmlspecialchars($selectedRequest['priority'], ENT_QUOTES, 'UTF-8') ?> priority</span>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-5">
                    <h3 class="h6 fw-bold">Requester</h3>
                    <dl class="row small">
                        <dt class="col-sm-4">Name</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['full_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4">Institution</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['institution_name'] ?: 'Individual', ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4">Phone</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['phone'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['email'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4">Location</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['woreda_kebele'] ?: 'Not specified', ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4">Preferred date</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['preferred_date'] ?: 'Not specified', ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-sm-4">Assigned expert</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($selectedRequest['expert_name'] ?: 'Unassigned', ENT_QUOTES, 'UTF-8') ?></dd>
                    </dl>
                </div>
                <div class="col-lg-7">
                    <h3 class="h6 fw-bold"><?= $selectedRequest['service_slug'] === 'student-apprenticeship-industrial-training' ? 'Application Details' : 'Support Needed' ?></h3>
                    <div class="bg-light rounded-3 p-3"><?= nl2br(htmlspecialchars($selectedRequest['problem_description'], ENT_QUOTES, 'UTF-8')) ?></div>
                    <?php if (!empty($selectedRequest['supporting_document_path'])): ?>
                        <p class="mt-3 mb-0">
                            <strong>Supporting document:</strong>
                            <a href="<?= htmlspecialchars(BASE_URL . 'admin/request-document.php?id=' . (int) $selectedRequest['id'], ENT_QUOTES, 'UTF-8') ?>">View or download attachment</a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php elseif (!$requests): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-dark">No requests assigned yet</h2>
            <p class="mb-0">Requests assigned to your directorates will appear here.</p>
        </div>
    <?php else: ?>
        <section class="card border-0 shadow-sm rounded-4 p-4 bg-white" aria-labelledby="request-list-heading">
            <h2 class="h5 fw-bold mb-3" id="request-list-heading">Requests (<?= count($requests) ?>)</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tracking Code</th>
                            <th>Requester</th>
                            <th>Directorate</th>
                            <th>Service</th>
                            <th>Assigned Expert</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($request['tracking_code'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars($request['full_name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($request['phone'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td><?= htmlspecialchars($directorates[(int) $request['directorate_id']] ?? 'Unassigned', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['service_title'] ?? 'General Service Request', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['expert_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge bg-<?= $request['status'] === 'Completed' ? 'success' : (($request['status'] === 'In Progress') ? 'primary' : 'warning text-dark') ?>">
                                        <?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td><a class="btn btn-sm btn-outline-primary" href="directorate-requests.php?id=<?= (int) $request['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

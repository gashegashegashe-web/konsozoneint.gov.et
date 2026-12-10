<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
$currentUser = getCurrentUser();
$statusOptions = ['New', 'Contacted', 'Resolved', 'Closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    if ($requestId === false || !in_array($status, $statusOptions, true)) {
        setFlash('danger', 'Choose a valid initiative request and status.');
    } else {
        $update = $db->prepare(
            'UPDATE initiative_help_requests
             SET status = :status, updated_by = :admin
             WHERE id = :id'
        );
        $update->execute([
            ':status' => $status,
            ':admin' => (int) $currentUser['id'],
            ':id' => (int) $requestId,
        ]);
        if ($update->rowCount() > 0) {
            logAudit('Updated Initiative Help Request', 'initiative_help_requests', (int) $requestId, 'Status: ' . $status);
            setFlash('success', 'Initiative help request updated.');
        } else {
            $exists = $db->prepare('SELECT id FROM initiative_help_requests WHERE id = :id');
            $exists->execute([':id' => (int) $requestId]);
            $requestExists = (bool) $exists->fetchColumn();
            setFlash($requestExists ? 'info' : 'warning', $requestExists ? 'Request status is unchanged.' : 'The selected request was not found.');
        }
    }

    header('Location: initiative-requests.php');
    exit;
}

$requests = $db->query(
    'SELECT id, initiative_slug, initiative_title, full_name, phone, email, message, status, created_at
     FROM initiative_help_requests
     ORDER BY created_at DESC, id DESC'
)->fetchAll();
$totalRequests = count($requests);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initiative Help Requests | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php renderFlash(); ?>

    <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Initiative</th>
                            <th>Registrant</th>
                            <th>Contact</th>
                            <th>Request</th>
                            <th>Received</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$requests): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">No initiative help requests have been submitted yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($requests as $request): ?>
                        <?php $dialNumber = preg_replace('/[^0-9+]/', '', (string) $request['phone']); ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($request['initiative_title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span class="d-block small text-muted"><?= htmlspecialchars($request['initiative_slug'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><?= htmlspecialchars($request['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small">
                                <?php if ($dialNumber !== ''): ?>
                                    <a class="d-block" href="tel:<?= htmlspecialchars($dialNumber, ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="bi bi-telephone me-1" aria-hidden="true"></i><?= htmlspecialchars($request['phone'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($request['email'])): ?>
                                    <a class="d-block" href="mailto:<?= htmlspecialchars($request['email'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="bi bi-envelope me-1" aria-hidden="true"></i><?= htmlspecialchars($request['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <details>
                                    <summary class="small fw-semibold text-primary">Read request</summary>
                                    <p class="small text-muted mt-2 mb-0"><?= nl2br(htmlspecialchars($request['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                                </details>
                            </td>
                            <td class="small text-nowrap"><?= htmlspecialchars(date('M j, Y H:i', strtotime($request['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <form id="request-<?= (int) $request['id'] ?>" action="initiative-requests.php" method="post">
                                    <?= getCSRFInput() ?>
                                    <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                                    <select class="form-select form-select-sm" name="status" aria-label="Status for <?= htmlspecialchars($request['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?php foreach ($statusOptions as $statusOption): ?>
                                            <option value="<?= htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8') ?>" <?= $request['status'] === $statusOption ? 'selected' : '' ?>><?= htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td><button class="btn btn-primary btn-sm" type="submit" form="request-<?= (int) $request['id'] ?>">Save</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

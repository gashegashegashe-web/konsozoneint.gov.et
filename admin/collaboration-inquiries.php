<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/authentication.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
$statusOptions = ['Unread', 'Replied', 'In Discussion', 'Archived'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $recordId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';

    if ($action !== 'update_contact' || $recordId === false || !in_array($status, $statusOptions, true)) {
        setFlash('danger', 'Choose a valid collaboration inquiry and status.');
        header('Location: collaboration-inquiries.php');
        exit;
    }

    try {
        $db->beginTransaction();
        $exists = $db->prepare('SELECT id FROM rd_contacts WHERE id = :id LIMIT 1 FOR UPDATE');
        $exists->execute([':id' => $recordId]);
        if (!$exists->fetchColumn()) {
            throw new InvalidArgumentException('The selected collaboration inquiry was not found.');
        }

        $update = $db->prepare('UPDATE rd_contacts SET status = :status WHERE id = :id');
        $update->execute([':status' => $status, ':id' => $recordId]);
        $db->commit();
        logAudit('Updated Collaboration Inquiry', 'rd_contacts', $recordId, 'Status changed to ' . $status);
        setFlash('success', 'Collaboration inquiry updated.');
    } catch (InvalidArgumentException $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlash('danger', $exception->getMessage());
    } catch (PDOException $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Collaboration inquiry update failed: ' . $exception->getMessage());
        setFlash('danger', 'The collaboration inquiry could not be updated. Please try again.');
    }

    header('Location: collaboration-inquiries.php#inquiry-' . $recordId);
    exit;
}

$contacts = $db->query('SELECT * FROM rd_contacts ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collaboration Inquiries | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; }
        .inquiries-page { min-width: 0; }
        .inquiry-table { min-width: 900px; }
        .inquiry-table td, .inquiry-table th { vertical-align: middle; }
        .inquiry-message { max-width: 320px; }
        .inquiry-message summary { color: #075985; cursor: pointer; font-weight: 600; }
        @media (max-width: 767.98px) {
            body { padding: 0.75rem !important; }
        }
    </style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid inquiries-page">
    <?php renderFlash(); ?>

    <?php if (!$contacts): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-dark">No collaboration inquiries yet</h2>
            <p class="mb-0">Public inquiries will appear here when submitted.</p>
        </div>
    <?php else: ?>
        <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4 bg-white" aria-labelledby="inquiries-list-heading">
            <h2 class="h5 fw-bold mb-3" id="inquiries-list-heading">Received Inquiries (<?= count($contacts) ?>)</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle small inquiry-table">
                    <thead class="table-light">
                        <tr>
                            <th>Reference</th>
                            <th>Subject</th>
                            <th>Contact</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $contact): ?>
                            <tr id="inquiry-<?= (int) $contact['id'] ?>">
                                <td>
                                    <strong class="font-monospace"><?= htmlspecialchars($contact['reference_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div class="text-muted"><?= htmlspecialchars($contact['created_at'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($contact['subject'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div class="text-muted"><?= htmlspecialchars($contact['inquiry_type'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($contact['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div><?= htmlspecialchars($contact['institution'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <a href="mailto:<?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php if (!empty($contact['phone'])): ?>
                                        <div><?= htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <details class="inquiry-message">
                                        <summary>Read message</summary>
                                        <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($contact['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                                    </details>
                                </td>
                                <td><span class="badge text-bg-light border"><?= htmlspecialchars($contact['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <form action="collaboration-inquiries.php#inquiry-<?= (int) $contact['id'] ?>" method="POST" class="d-grid gap-2">
                                        <?= getCSRFInput() ?>
                                        <input type="hidden" name="action" value="update_contact">
                                        <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                                        <select name="status" class="form-select form-select-sm" aria-label="Status for <?= htmlspecialchars($contact['reference_code'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?php foreach ($statusOptions as $statusOption): ?>
                                                <option value="<?= htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8') ?>" <?= $contact['status'] === $statusOption ? 'selected' : '' ?>><?= htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Save Status</button>
                                    </form>
                                </td>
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

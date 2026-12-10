<?php
/**
 * Printable expert delegation letter
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireRole('super_admin', 'office_admin', 'directorate_officer', 'expert_contributor');

$db = getDB();
ensureExpertAccountSchema();
$currentUser = getCurrentUser();
$isOfficeAdmin = hasRole('super_admin', 'office_admin');
$isDirectorateOfficer = hasRole('directorate_officer');
$rawAssignmentId = $_GET['id'] ?? null;
$assignmentId = is_scalar($rawAssignmentId)
    ? filter_var($rawAssignmentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

if ($assignmentId === false) {
    http_response_code(400);
    exit('Select a valid delegation assignment.');
}

$statement = $db->prepare(
    "SELECT eapa.id, eapa.user_id, eapa.created_at, epa.directorate_id,
            epa.position_name, u.full_name AS expert_name, u.directorate_id AS home_directorate_id,
            u.expert_position AS home_position
     FROM expert_account_position_assignments eapa
     JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
     JOIN users u ON u.id = eapa.user_id
     JOIN user_roles ur ON ur.user_id = u.id
     JOIN roles r ON r.id = ur.role_id
     WHERE eapa.id = :id
       AND eapa.has_assignment_letter = 1
       AND r.role_name = 'expert_contributor'
       AND (
           :is_admin = 1
           OR eapa.user_id = :user_id
           OR (
               :is_directorate_officer = 1
               AND EXISTS (
                   SELECT 1
                   FROM directorate_leadership_assignments dla
                   WHERE dla.user_id = :leader_user_id
                     AND dla.directorate_id = epa.directorate_id
                     AND dla.ended_at IS NULL
               )
           )
       )
     LIMIT 1"
);
$statement->execute([
    ':id' => (int) $assignmentId,
    ':is_admin' => $isOfficeAdmin ? 1 : 0,
    ':user_id' => (int) ($currentUser['id'] ?? 0),
    ':is_directorate_officer' => $isDirectorateOfficer ? 1 : 0,
    ':leader_user_id' => (int) ($currentUser['id'] ?? 0),
]);
$assignment = $statement->fetch();
if (!$assignment) {
    http_response_code(404);
    exit('This delegation letter is not available for your account.');
}

$directorates = getServiceRequestDirectorates();
$organization = getOrgProfile();
$assignedDate = new DateTimeImmutable((string) $assignment['created_at']);
$departmentName = $directorates[(int) $assignment['home_directorate_id']] ?? 'Unknown department';
$currentPosition = $assignment['home_position'] ?: 'Not recorded';
$authorizedName = trim((string) ($organization['head_name'] ?? '')) ?: 'Authorized Office Representative';
$authorizedTitle = trim((string) ($organization['head_title'] ?? '')) ?: 'Authorized Office Representative';
$returnUrl = hasRole('super_admin')
    ? 'expert-accounts.php?edit=' . (int) $assignment['user_id'] . '#edit-expert-account-heading'
    : (hasRole('office_admin', 'directorate_officer') ? 'expert-accounts.php' : 'expert-requests.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ውክልና ደብዳቤ | <?= htmlspecialchars(APP_SHORT_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; color: #17263c; font-family: Arial, sans-serif; }
        .letter { max-width: 850px; margin: 2rem auto; padding: 3rem; background: #fff; box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1); }
        .letter-rule { border-top: 2px solid #167a9d; }
        @media print {
            body { background: #fff; }
            .letter { max-width: none; margin: 0; padding: 1.5cm; box-shadow: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="container no-print py-3">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print ውክልና ደብዳቤ</button>
        <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">Return</a>
    </div>
    <main class="letter">
        <header class="text-center mb-4">
            <h1 class="h4 fw-bold mb-1"><?= htmlspecialchars((string) ($organization['org_name_en'] ?? APP_NAME_EN), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="mb-2">Office of the Head</p>
            <hr class="letter-rule">
            <h2 class="h5 fw-bold mt-4">SUBJECT: ADDITIONAL DUTY ASSIGNMENT</h2>
            <p class="fw-semibold mb-0">ውክልና ደብዳቤ</p>
        </header>

        <p class="text-end"><strong>Date:</strong> <?= htmlspecialchars($assignedDate->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>To:</strong> <?= htmlspecialchars($assignment['expert_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Position:</strong> <?= htmlspecialchars($currentPosition, ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Department:</strong> <?= htmlspecialchars($departmentName, ENT_QUOTES, 'UTF-8') ?></p>

        <p>Dear <?= htmlspecialchars($assignment['expert_name'], ENT_QUOTES, 'UTF-8') ?>,</p>
        <p>
            This letter officially informs you that, in addition to your current responsibilities as
            <strong><?= htmlspecialchars($currentPosition, ENT_QUOTES, 'UTF-8') ?></strong>, you are hereby assigned
            additional duties as <strong><?= htmlspecialchars($assignment['position_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            in the <strong><?= htmlspecialchars($directorates[(int) $assignment['directorate_id']] ?? $departmentName, ENT_QUOTES, 'UTF-8') ?></strong>,
            effective from <strong><?= htmlspecialchars($assignedDate->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?></strong>.
        </p>
        <p>
            In this additional capacity, you are responsible for carrying out the duties related to the assigned role,
            coordinating relevant activities, representing the institution when required, and reporting to the concerned
            department or authorized body.
        </p>
        <p>
            You are expected to perform these responsibilities with professionalism, commitment, and accountability,
            in accordance with the rules, regulations, and working procedures of the institution.
        </p>
        <p>This additional duty assignment remains effective until otherwise officially communicated by the institution.</p>
        <p>We appreciate your cooperation and commitment in undertaking these additional responsibilities alongside your regular duties.</p>

        <div class="mt-5 pt-3">
            <p>Sincerely,</p>
            <p class="mt-4"><strong>________________________</strong></p>
            <p class="mb-1">Name: <?= htmlspecialchars($authorizedName, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="mb-1">Position: <?= htmlspecialchars($authorizedTitle, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="mb-1">Signature: ________________________</p>
            <p class="mb-0">Official Stamp: ____________________</p>
        </div>
    </main>
</body>
</html>

<?php
/**
 * Private workspace for a Woreda or town office account.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/woreda_portal.php';

if (hasRole('super_admin', 'office_admin')) {
    $requestedView = is_string($_GET['view'] ?? null) ? $_GET['view'] : '';
    if ($requestedView === 'guidance') {
        header('Location: woreda-accounts.php?view=guidance');
    } elseif ($requestedView === 'help') {
        header('Location: woreda-accounts.php?view=help-requests');
    } else {
        header('Location: woreda-accounts.php?view=accounts#submissions');
    }
    exit;
}

requireRole('woreda_office');

$db = getDB();
$currentUser = getCurrentUser();
$userId = (int) ($currentUser['id'] ?? 0);
$officeStatement = $db->prepare(
    'SELECT o.id, o.office_name
     FROM woreda_office_users wou
     JOIN woreda_offices o ON o.id = wou.office_id
     WHERE wou.user_id = :user_id
     LIMIT 1'
);
$officeStatement->execute([':user_id' => $userId]);
$office = $officeStatement->fetch();
if (!$office) {
    http_response_code(403);
    exit('This account is not assigned to a Woreda or town office. Please contact an administrator.');
}

$officeId = (int) $office['id'];
$requestedView = is_string($_GET['view'] ?? null) ? $_GET['view'] : 'home';
$view = $requestedView === 'submission'
    ? 'sent'
    : ($requestedView === 'guidance' ? 'received' : $requestedView);
if (!in_array($view, ['home', 'sent', 'history', 'received', 'help'], true)) {
    $view = 'home';
}
$submissionTypes = [
    'report' => 'Report',
    'plan' => 'Plan',
    'letter' => 'Letter',
    'checklist' => 'Checklist',
    'resource' => 'Other resource',
];
$receivedTypes = [
    'checklist' => 'Checklist',
    'official_letter' => 'Official letter',
    'plan' => 'Plan',
    'feedback' => 'Feedback',
];
$submissionError = null;
$submissionForm = ['submission_type' => 'report', 'title' => '', 'content' => ''];
$submissionFilterType = null;
$receivedFilterType = null;
$requestedSubmissionType = $_GET['type'] ?? null;
if (is_string($requestedSubmissionType) && isset($submissionTypes[$requestedSubmissionType])) {
    $submissionForm['submission_type'] = $requestedSubmissionType;
    $submissionFilterType = $requestedSubmissionType;
}
$requestedReceivedType = $_GET['type'] ?? null;
if (
    $view === 'received'
    && is_string($requestedReceivedType)
    && isset($receivedTypes[$requestedReceivedType])
) {
    $receivedFilterType = $requestedReceivedType;
}
$helpError = null;
$helpForm = ['subject' => '', 'message' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'submit_office_work') {
        $view = 'sent';
        foreach (array_keys($submissionForm) as $field) {
            $postedValue = $_POST[$field] ?? '';
            $submissionForm[$field] = is_string($postedValue) ? trim($postedValue) : '';
        }
        if (isset($submissionTypes[$submissionForm['submission_type']])) {
            $submissionFilterType = $submissionForm['submission_type'];
        }

        if (
            !array_key_exists($submissionForm['submission_type'], $submissionTypes)
            || $submissionForm['title'] === ''
            || mb_strlen($submissionForm['title']) > 255
            || $submissionForm['content'] === ''
            || mb_strlen($submissionForm['content']) > 30000
        ) {
            $submissionError = 'Choose a submission type and provide a title and details (up to 30,000 characters).';
        } else {
            $attachmentPath = null;
            try {
                $attachmentPath = uploadWoredaPortalAttachment($_FILES['attachment'] ?? null);
                $createSubmission = $db->prepare(
                    "INSERT INTO woreda_submissions
                        (office_id, submitted_by, submission_type, title, content, attachment_path)
                     VALUES
                        (:office_id, :submitted_by, :submission_type, :title, :content, :attachment_path)"
                );
                $createSubmission->execute([
                    ':office_id' => $officeId,
                    ':submitted_by' => $userId,
                    ':submission_type' => $submissionForm['submission_type'],
                    ':title' => $submissionForm['title'],
                    ':content' => $submissionForm['content'],
                    ':attachment_path' => $attachmentPath,
                ]);
                logAudit('Submitted Woreda Office Work', 'woreda_submissions', (int) $db->lastInsertId(), $submissionForm['submission_type']);
                setFlash('success', 'Your submission has been sent to the zonal administration.');
                header('Location: woreda-office-portal.php?view=sent&type=' . rawurlencode($submissionForm['submission_type']));
                exit;
            } catch (InvalidArgumentException $exception) {
                removeWoredaPortalUpload($attachmentPath);
                $submissionError = $exception->getMessage();
            } catch (RuntimeException $exception) {
                removeWoredaPortalUpload($attachmentPath);
                $submissionError = $exception->getMessage();
            } catch (PDOException $exception) {
                removeWoredaPortalUpload($attachmentPath);
                error_log('Woreda office submission failed: ' . $exception->getMessage());
                $submissionError = 'Your submission could not be saved. Please try again.';
            }
        }
    } elseif ($action === 'submit_help_request') {
        $view = 'help';
        foreach (array_keys($helpForm) as $field) {
            $postedValue = $_POST[$field] ?? '';
            $helpForm[$field] = is_string($postedValue) ? trim($postedValue) : '';
        }

        if (
            $helpForm['subject'] === ''
            || mb_strlen($helpForm['subject']) > 255
            || $helpForm['message'] === ''
            || mb_strlen($helpForm['message']) > 30000
        ) {
            $helpError = 'Enter a subject and message (up to 30,000 characters).';
        } else {
            try {
                $createHelpRequest = $db->prepare(
                    'INSERT INTO woreda_help_requests (office_id, submitted_by, subject, message)
                     VALUES (:office_id, :submitted_by, :subject, :message)'
                );
                $createHelpRequest->execute([
                    ':office_id' => $officeId,
                    ':submitted_by' => $userId,
                    ':subject' => $helpForm['subject'],
                    ':message' => $helpForm['message'],
                ]);
                logAudit('Submitted Woreda Office Help Request', 'woreda_help_requests', (int) $db->lastInsertId());
                setFlash('success', 'Your help request has been sent to the zonal administration.');
                header('Location: woreda-office-portal.php?view=help');
                exit;
            } catch (PDOException $exception) {
                error_log('Woreda office help request failed: ' . $exception->getMessage());
                $helpError = 'Your help request could not be sent. Please try again.';
            }
        }
    }
}

$selectedSubmissionType = array_key_exists($submissionForm['submission_type'], $submissionTypes)
    ? $submissionForm['submission_type']
    : 'report';

$submissions = [];
if ($view === 'history') {
    $submissionSql = 'SELECT id, submission_type, title, content, attachment_path, status, admin_feedback, created_at, reviewed_at
                      FROM woreda_submissions
                      WHERE office_id = :office_id';
    $submissionParams = [':office_id' => $officeId];
    if ($submissionFilterType !== null) {
        $submissionSql .= ' AND submission_type = :submission_type';
        $submissionParams[':submission_type'] = $submissionFilterType;
    }
    $submissionSql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';
    $submissionStatement = $db->prepare($submissionSql);
    $submissionStatement->execute($submissionParams);
    $submissions = $submissionStatement->fetchAll();
}

$messages = [];
if ($view === 'received') {
    $messageSql = 'SELECT id, message_type, title, content, attachment_path, created_at
                   FROM woreda_messages
                   WHERE office_id = :office_id';
    $messageParams = [':office_id' => $officeId];
    if ($receivedFilterType !== null) {
        $messageSql .= ' AND message_type = :message_type';
        $messageParams[':message_type'] = $receivedFilterType;
    }
    $messageSql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';
    $messageStatement = $db->prepare($messageSql);
    $messageStatement->execute($messageParams);
    $messages = $messageStatement->fetchAll();
}

$responses = [];
if ($view === 'received') {
    $responseSql = "SELECT id, submission_type, title, status, admin_feedback, reviewed_at
                    FROM woreda_submissions
                    WHERE office_id = :office_id
                      AND admin_feedback IS NOT NULL
                      AND admin_feedback <> ''";
    $responseParams = [':office_id' => $officeId];
    if ($receivedFilterType !== null && $receivedFilterType !== 'feedback') {
        $responseSql .= ' AND submission_type = :submission_type';
        $responseParams[':submission_type'] = $receivedFilterType === 'official_letter'
            ? 'letter'
            : $receivedFilterType;
    }
    $responseSql .= ' ORDER BY COALESCE(reviewed_at, updated_at) DESC, id DESC LIMIT 100';
    $responseStatement = $db->prepare($responseSql);
    $responseStatement->execute($responseParams);
    $responses = $responseStatement->fetchAll();
}

$helpRequests = [];
if ($view === 'help') {
    $helpRequestStatement = $db->prepare(
        'SELECT id, subject, message, status, admin_response, created_at, responded_at
         FROM woreda_help_requests
         WHERE office_id = :office_id
         ORDER BY created_at DESC, id DESC
         LIMIT 100'
    );
    $helpRequestStatement->execute([':office_id' => $officeId]);
    $helpRequests = $helpRequestStatement->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Woreda Office Workspace | KZIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body.woreda-workspace-page {
            min-height: 100vh;
            background: #f3f6fb;
            color: #172b45;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .woreda-workspace {
            max-width: 1680px;
            margin-inline: auto;
        }
        .workspace-welcome {
            position: relative;
            display: flex;
            align-items: center;
            gap: 1.15rem;
            min-height: 142px;
            margin-bottom: 1.25rem;
            overflow: hidden;
            padding: clamp(1.25rem, 3vw, 2rem);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 1.15rem;
            background: linear-gradient(115deg, #102d50 0%, #145b75 62%, #147d78 100%);
            box-shadow: 0 16px 36px rgba(16, 45, 80, 0.16);
            color: #fff;
        }
        .workspace-welcome::after {
            position: absolute;
            top: -105px;
            right: -48px;
            width: 280px;
            height: 280px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 50%;
            box-shadow: 0 0 0 32px rgba(255, 255, 255, 0.035), 0 0 0 64px rgba(255, 255, 255, 0.025);
            content: "";
            pointer-events: none;
        }
        .workspace-welcome__mark {
            z-index: 1;
            display: grid;
            flex: 0 0 3.5rem;
            width: 3.5rem;
            height: 3.5rem;
            place-items: center;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.12);
            color: #f7c95c;
            font-size: 1.6rem;
        }
        .workspace-welcome__content {
            z-index: 1;
            min-width: 0;
        }
        .workspace-welcome__eyebrow {
            margin: 0 0 0.35rem;
            color: #c5e8e7;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.13em;
            text-transform: uppercase;
        }
        .workspace-welcome h1 {
            margin: 0;
            color: #fff;
            font-size: clamp(1.3rem, 2.7vw, 1.9rem);
            font-weight: 700;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }
        .workspace-welcome__description {
            max-width: 760px;
            margin: 0.45rem 0 0;
            color: rgba(255, 255, 255, 0.82);
            font-size: 0.92rem;
            line-height: 1.6;
        }
        .workspace-filter-nav {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.45rem;
            margin-bottom: 1.25rem;
            overflow-x: auto;
            padding: 0.55rem;
            border: 1px solid #e2eaf2;
            border-radius: 0.95rem;
            background: #fff;
            box-shadow: 0 5px 18px rgba(20, 45, 75, 0.055);
            scrollbar-width: thin;
        }
        .workspace-filter-nav__link {
            display: inline-flex;
            flex: 0 0 auto;
            min-height: 2.55rem;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 0.85rem;
            border: 1px solid transparent;
            border-radius: 0.7rem;
            color: #52657b;
            font-size: 0.83rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 160ms ease, color 160ms ease, border-color 160ms ease;
        }
        .workspace-filter-nav__link:hover,
        .workspace-filter-nav__link:focus-visible {
            border-color: #d7e8ee;
            background: #f2f8fa;
            color: #0c607a;
        }
        .workspace-filter-nav__link.is-active {
            background: #e8f4f6;
            color: #0d6079;
        }
        .workspace-filter-nav__link:focus-visible {
            outline: 3px solid rgba(20, 125, 120, 0.28);
            outline-offset: 2px;
        }
        .workspace-quick-card__link:focus-visible {
            outline: 3px solid rgba(20, 125, 120, 0.28);
            outline-offset: 2px;
        }
        .woreda-workspace .card {
            border: 1px solid #e3eaf2 !important;
            border-radius: 1rem !important;
            box-shadow: 0 8px 26px rgba(20, 45, 75, 0.06) !important;
        }
        .woreda-workspace .card h2,
        .woreda-workspace .card h3,
        .woreda-workspace .card h4 {
            color: #183653;
            letter-spacing: -0.015em;
        }
        .woreda-workspace .text-muted {
            color: #64758a !important;
        }
        .woreda-workspace article.border {
            border-color: #e2eaf2 !important;
            border-radius: 0.8rem !important;
            background: #fff;
        }
        .woreda-workspace .form-label {
            color: #344b63;
            font-size: 0.9rem;
        }
        .woreda-workspace .form-control,
        .woreda-workspace .form-select {
            min-height: 2.9rem;
            border-color: #d6e0ea;
            border-radius: 0.65rem;
        }
        .woreda-workspace textarea.form-control {
            min-height: auto;
        }
        .woreda-workspace .form-control:focus,
        .woreda-workspace .form-select:focus {
            border-color: #17818b;
            box-shadow: 0 0 0 0.22rem rgba(23, 129, 139, 0.14);
        }
        .woreda-workspace .btn-primary {
            --bs-btn-bg: #12677f;
            --bs-btn-border-color: #12677f;
            --bs-btn-hover-bg: #0d566a;
            --bs-btn-hover-border-color: #0d566a;
            --bs-btn-active-bg: #0d566a;
            --bs-btn-active-border-color: #0d566a;
            min-height: 2.65rem;
            border-radius: 0.65rem;
            font-weight: 600;
        }
        .woreda-workspace .btn-outline-primary {
            --bs-btn-color: #12677f;
            --bs-btn-border-color: #b7d1dc;
            --bs-btn-hover-bg: #12677f;
            --bs-btn-hover-border-color: #12677f;
            --bs-btn-hover-color: #fff;
            border-radius: 0.65rem;
            font-weight: 600;
        }
        .workspace-quick-card {
            padding: 1.1rem !important;
            border-color: #e2eaf2 !important;
            border-radius: 0.85rem !important;
            background: linear-gradient(145deg, #fff, #fbfdff) !important;
            transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
        }
        .workspace-quick-card:hover {
            transform: translateY(-2px);
            border-color: #bfd9e2 !important;
            box-shadow: 0 10px 24px rgba(20, 45, 75, 0.08);
        }
        .workspace-quick-card__icon {
            display: grid;
            width: 2.55rem;
            height: 2.55rem;
            margin-bottom: 0.85rem;
            place-items: center;
            border-radius: 0.75rem;
            background: #e8f4f6;
            color: #12677f;
            font-size: 1.15rem;
        }
        .workspace-quick-card__link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: #12677f;
            font-size: 0.86rem;
            font-weight: 700;
            text-decoration: none;
        }
        .workspace-quick-card__link:hover {
            color: #0d566a;
            text-decoration: underline;
        }
        .text-prewrap {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        @media (max-width: 767.98px) {
            .workspace-welcome {
                align-items: flex-start;
                gap: 0.85rem;
                min-height: auto;
                padding: 1.15rem;
            }
            .workspace-welcome__mark {
                flex-basis: 2.9rem;
                width: 2.9rem;
                height: 2.9rem;
                border-radius: 0.8rem;
                font-size: 1.35rem;
            }
            .workspace-welcome__description {
                font-size: 0.85rem;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .workspace-filter-nav__link,
            .workspace-quick-card {
                transition: none;
            }
            .workspace-quick-card:hover {
                transform: none;
            }
        }
        @media print {
            body.is-printing-received { background: #fff !important; padding: 0 !important; }
            body.is-printing-received > :not(main) { display: none !important; }
            body.is-printing-received main { max-width: none !important; margin: 0 !important; padding: 0 !important; }
            body.is-printing-received main > :not(.received-print-section) { display: none !important; }
            body.is-printing-received .received-print-section { width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
            body.is-printing-received .received-print-section > .card { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
            body.is-printing-received .no-print { display: none !important; }
            body.is-printing-received a { color: #000 !important; text-decoration: none !important; }
        }
    </style>
</head>
<body class="woreda-workspace-page p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid woreda-workspace">
    <?php renderFlash(); ?>
    <section class="workspace-welcome" aria-labelledby="workspace-welcome-title">
        <div class="workspace-welcome__mark" aria-hidden="true"><i class="bi bi-building-check"></i></div>
        <div class="workspace-welcome__content">
            <p class="workspace-welcome__eyebrow">Woreda office workspace</p>
            <h1 id="workspace-welcome-title">Welcome to <?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="workspace-welcome__description">Use this workspace to submit office materials, review zonal guidance and responses, or request support.</p>
        </div>
    </section>
    <?php if ($view === 'history'): ?>
        <nav class="workspace-filter-nav" aria-label="Sent material categories">
            <a class="workspace-filter-nav__link<?= $submissionFilterType === null ? ' is-active' : '' ?>" href="woreda-office-portal.php?view=history"<?= $submissionFilterType === null ? ' aria-current="page"' : '' ?>>All materials</a>
            <?php foreach ($submissionTypes as $typeValue => $typeLabel): ?>
                <a class="workspace-filter-nav__link<?= $submissionFilterType === $typeValue ? ' is-active' : '' ?>" href="woreda-office-portal.php?view=history&amp;type=<?= rawurlencode($typeValue) ?>"<?= $submissionFilterType === $typeValue ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
    <?php elseif ($view === 'received'): ?>
        <nav class="workspace-filter-nav" aria-label="Received material categories">
            <a class="workspace-filter-nav__link<?= $receivedFilterType === null ? ' is-active' : '' ?>" href="woreda-office-portal.php?view=received"<?= $receivedFilterType === null ? ' aria-current="page"' : '' ?>>All materials</a>
            <?php foreach ($receivedTypes as $typeValue => $typeLabel): ?>
                <a class="workspace-filter-nav__link<?= $receivedFilterType === $typeValue ? ' is-active' : '' ?>" href="woreda-office-portal.php?view=received&amp;type=<?= rawurlencode($typeValue) ?>"<?= $receivedFilterType === $typeValue ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($view === 'home'): ?>
        <section class="card border-0 shadow-sm rounded-4 p-4 bg-white" aria-labelledby="workspace-heading">
            <h2 class="h4 fw-bold" id="workspace-heading">Workspace overview</h2>
            <p class="text-muted">View materials sent to the zonal office, check responses and resources received from the zone, or ask the zonal administration for help.</p>
            <div class="row g-3">
                <?php foreach ([
                    ['sent', 'Sent to zone', 'Submit and track reports, plans, letters, checklists, and other resources.', 'bi-send'],
                    ['received', 'Received from zone', 'Read zonal responses, guidance, and resources; print or download them.', 'bi-inbox'],
                    ['help', 'Ask for help', 'Send a question to the zonal administration and follow its response.', 'bi-life-preserver'],
                ] as [$viewKey, $cardTitle, $cardDescription, $cardIcon]): ?>
                    <div class="col-12 col-md-6">
                        <article class="workspace-quick-card border rounded-3 h-100">
                            <span class="workspace-quick-card__icon" aria-hidden="true"><i class="bi <?= htmlspecialchars($cardIcon, ENT_QUOTES, 'UTF-8') ?>"></i></span>
                            <h3 class="h6 fw-bold"><?= htmlspecialchars($cardTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-muted small"><?= htmlspecialchars($cardDescription, ENT_QUOTES, 'UTF-8') ?></p>
                            <a class="workspace-quick-card__link" href="woreda-office-portal.php?view=<?= rawurlencode($viewKey) ?>">Open section <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php elseif ($view === 'sent'): ?>
        <section class="col-12 col-xl-10 mx-auto" aria-labelledby="office-submission-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="office-submission-heading">Send materials to the zonal office</h2>
                <p class="text-muted">Choose a material type, provide the details, and attach a supporting file if needed. You can review this office's sent materials using Browse sent materials in the sidebar.</p>
                <?php if ($submissionError): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($submissionError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form method="post" action="woreda-office-portal.php?view=sent" enctype="multipart/form-data" class="row g-3">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="submit_office_work">
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="submission-type">Submission type</label>
                        <select class="form-select" id="submission-type" name="submission_type" required>
                            <?php foreach ($submissionTypes as $typeValue => $typeLabel): ?>
                                <option value="<?= htmlspecialchars($typeValue, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedSubmissionType === $typeValue ? ' selected' : '' ?>><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="submission-title">Title</label>
                        <input class="form-control" id="submission-title" name="title" value="<?= htmlspecialchars($submissionForm['title'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="submission-content">Details</label>
                        <textarea class="form-control" id="submission-content" name="content" rows="6" maxlength="30000" required><?= htmlspecialchars($submissionForm['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="submission-attachment">Supporting file (optional)</label>
                        <input class="form-control" id="submission-attachment" name="attachment" type="file" accept=".pdf,.doc,.docx,.xlsx,.zip,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, Word, Excel, ZIP, or image files; maximum <?= (int) (MAX_UPLOAD_SIZE / 1024 / 1024) ?> MB.</div>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i>Submit to zonal office</button></div>
                </form>
            </div>
        </section>
    <?php elseif ($view === 'received'): ?>
        <section class="col-12 col-xl-10 mx-auto received-print-section" aria-labelledby="office-guidance-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h5 fw-bold mb-0" id="office-guidance-heading"><?= $receivedFilterType === null ? 'Received from the zonal office' : htmlspecialchars($receivedTypes[$receivedFilterType], ENT_QUOTES, 'UTF-8') . ' from the zonal office' ?></h2>
                    <button class="btn btn-outline-secondary btn-sm no-print" type="button" data-print-received>Print received materials</button>
                </div>
                <p class="text-muted mt-2">Responses to your submissions, guidance, and resources sent specifically to <?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?>.</p>
                <?php if (!$messages && !$responses): ?><p class="text-muted mb-0"><?= $receivedFilterType === null ? 'No materials or responses have been received from the zonal office yet.' : 'No ' . htmlspecialchars(strtolower($receivedTypes[$receivedFilterType]), ENT_QUOTES, 'UTF-8') . ' materials or responses have been received yet.' ?></p><?php endif; ?>
                <?php if ($responses): ?>
                    <h3 class="h6 fw-bold mt-3">Responses to sent materials</h3>
                    <?php foreach ($responses as $response): ?>
                        <article class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <span class="badge bg-primary"><?= htmlspecialchars(woredaPortalSubmissionTypeLabel($response['submission_type']), ENT_QUOTES, 'UTF-8') ?> response</span>
                                <span class="badge bg-secondary"><?= htmlspecialchars(woredaPortalStatusLabel($response['status']), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($response['reviewed_at'])): ?><small class="text-muted"><?= htmlspecialchars($response['reviewed_at'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                            </div>
                            <h4 class="h6 fw-bold mt-2"><?= htmlspecialchars($response['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                            <p class="text-prewrap mb-2"><?= htmlspecialchars($response['admin_feedback'], ENT_QUOTES, 'UTF-8') ?></p>
                            <a class="small" href="woreda-office-portal.php?view=history&amp;type=<?= rawurlencode($response['submission_type']) ?>#sent-submission-<?= (int) $response['id'] ?>">View sent material</a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($messages): ?><h3 class="h6 fw-bold mt-4">Guidance and resources</h3><?php endif; ?>
                <?php foreach ($messages as $message): ?>
                    <article class="border rounded-3 p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <span class="badge bg-info text-dark"><?= htmlspecialchars(woredaPortalMessageTypeLabel($message['message_type']), ENT_QUOTES, 'UTF-8') ?></span>
                            <small class="text-muted"><?= htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                        <h3 class="h6 fw-bold mt-2"><?= htmlspecialchars($message['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-prewrap mb-2"><?= htmlspecialchars($message['content'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if ($message['attachment_path']): ?><a href="<?= htmlspecialchars(woredaPortalFileLink('message', (int) $message['id']), ENT_QUOTES, 'UTF-8') ?>">Download attached resource</a><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php elseif ($view === 'history'): ?>
        <section class="col-12 col-xl-10 mx-auto" aria-labelledby="office-submissions-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="office-submissions-heading"><?= $submissionFilterType === null ? 'Sent materials history' : htmlspecialchars($submissionTypes[$submissionFilterType], ENT_QUOTES, 'UTF-8') . ' history' ?></h2>
                <?php if (!$submissions): ?><p class="text-muted mb-0"><?= $submissionFilterType === null ? 'Materials sent to the zonal office will appear here.' : 'No ' . htmlspecialchars(strtolower($submissionTypes[$submissionFilterType]), ENT_QUOTES, 'UTF-8') . ' materials have been sent yet.' ?></p><?php endif; ?>
                <div class="row g-3">
                    <?php foreach ($submissions as $submission): ?>
                        <div class="col-12 col-lg-6">
                            <article class="border rounded-3 p-3 h-100" id="sent-submission-<?= (int) $submission['id'] ?>">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <span class="badge bg-primary"><?= htmlspecialchars(woredaPortalSubmissionTypeLabel($submission['submission_type']), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="badge bg-secondary"><?= htmlspecialchars(woredaPortalStatusLabel($submission['status']), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <h3 class="h6 fw-bold mt-2"><?= htmlspecialchars($submission['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <small class="text-muted">Submitted <?= htmlspecialchars($submission['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                                <p class="text-prewrap mt-2 mb-2"><?= htmlspecialchars($submission['content'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if ($submission['attachment_path']): ?><p class="mb-2"><a href="<?= htmlspecialchars(woredaPortalFileLink('submission', (int) $submission['id']), ENT_QUOTES, 'UTF-8') ?>">Download your attachment</a></p><?php endif; ?>
                                <?php if (!empty($submission['admin_feedback'])): ?>
                                    <div class="alert alert-light border mb-0">
                                        <strong>Administrator feedback</strong>
                                        <p class="text-prewrap mb-0 mt-1"><?= htmlspecialchars($submission['admin_feedback'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                <?php endif; ?>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php elseif ($view === 'help'): ?>
        <div class="row g-4">
            <section class="col-12 col-xl-5" aria-labelledby="help-request-heading">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h2 class="h5 fw-bold" id="help-request-heading">Ask the zonal office for help</h2>
                    <p class="text-muted">Send a question or message to the zonal administration. You can follow its response here.</p>
                    <?php if ($helpError): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($helpError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    <form method="post" action="woreda-office-portal.php?view=help" class="row g-3">
                        <?= getCSRFInput() ?>
                        <input type="hidden" name="action" value="submit_help_request">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="help-subject">Subject</label>
                            <input class="form-control" id="help-subject" name="subject" value="<?= htmlspecialchars($helpForm['subject'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="help-message">Message</label>
                            <textarea class="form-control" id="help-message" name="message" rows="6" maxlength="30000" required><?= htmlspecialchars($helpForm['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i>Send help request</button></div>
                    </form>
                </div>
            </section>
            <section class="col-12 col-xl-7" aria-labelledby="help-history-heading">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h5 fw-bold" id="help-history-heading">Your help requests</h2>
                    <?php if (!$helpRequests): ?><p class="text-muted mb-0">You have not sent a help request yet.</p><?php endif; ?>
                    <?php foreach ($helpRequests as $request): ?>
                        <article class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <span class="badge bg-secondary"><?= htmlspecialchars(woredaPortalHelpRequestStatusLabel($request['status']), ENT_QUOTES, 'UTF-8') ?></span>
                                <small class="text-muted"><?= htmlspecialchars($request['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                            <h3 class="h6 fw-bold mt-2"><?= htmlspecialchars($request['subject'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-prewrap mb-2"><?= htmlspecialchars($request['message'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($request['admin_response'])): ?>
                                <div class="alert alert-light border mb-0">
                                    <strong>Zonal office response</strong>
                                    <p class="text-prewrap mb-0 mt-1"><?= htmlspecialchars($request['admin_response'], ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('[data-print-report]').forEach(function (button) {
        button.addEventListener('click', function () {
            var report = document.getElementById(button.dataset.printReport);
            if (!report) {
                return;
            }
            report.classList.add('print-target');
            document.body.classList.add('is-printing-report');
            window.requestAnimationFrame(function () {
                window.print();
            });
        });
    });

    window.addEventListener('afterprint', function () {
        document.body.classList.remove('is-printing-report');
        document.querySelectorAll('.print-target').forEach(function (report) {
            report.classList.remove('print-target');
        });
    });
</script>
</body>
</html>

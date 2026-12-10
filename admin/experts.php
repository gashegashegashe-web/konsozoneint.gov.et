<?php
/**
 * Administration for expert profiles and position terms.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
$pageView = is_string($_GET['view'] ?? null) ? $_GET['view'] : 'history';
if (!in_array($pageView, ['history', 'add'], true)) {
    $pageView = 'history';
}
$db = getDB();
$directoratePositions = require __DIR__ . '/../includes/directorate_positions.php';
$occupiedActivePositions = $db->query(
    "SELECT id, department, job_title
     FROM experts
     WHERE status = 'active'
       AND (end_date IS NULL OR end_date >= CURRENT_DATE)"
)->fetchAll();
$occupiedActivePositionLookup = [];
foreach ($occupiedActivePositions as $occupiedPosition) {
    $occupiedActivePositionLookup[$occupiedPosition['department'] . '|' . $occupiedPosition['job_title']][] = (int) $occupiedPosition['id'];
}
$formValues = [
    'full_name' => '',
    'job_title' => '',
    'department' => '',
    'educational_qualification' => '',
    'specialization' => '',
    'work_experience_years' => '1',
    'technical_skills' => '',
    'certifications' => '',
    'major_projects' => '',
    'research_interests' => '',
    'professional_biography' => '',
    'official_email' => '',
    'phone' => '',
    'start_date' => date('Y-m-d'),
    'end_date' => '',
    'status' => 'active',
];
$formError = null;
$editExpertId = 0;
$existingPhotoPath = null;

if (isset($_GET['edit'])) {
    $requestedEditId = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $pageView = 'add';
    if ($requestedEditId === false) {
        $formError = 'Select a valid expert profile to edit.';
    } else {
        $editExpertStatement = $db->prepare('SELECT * FROM experts WHERE id = :id LIMIT 1');
        $editExpertStatement->execute([':id' => (int) $requestedEditId]);
        $expertToEdit = $editExpertStatement->fetch(PDO::FETCH_ASSOC);
        if (!$expertToEdit) {
            $formError = 'That expert profile could not be found.';
        } else {
            $editExpertId = (int) $expertToEdit['id'];
            foreach ([
                'full_name' => 'full_name',
                'job_title' => 'job_title',
                'department' => 'department',
                'educational_qualification' => 'educational_qualification',
                'specialization' => 'specialization',
                'work_experience_years' => 'work_experience_years',
                'technical_skills' => 'technical_skills',
                'certifications' => 'certifications',
                'major_projects' => 'major_projects',
                'research_interests' => 'research_interests',
                'professional_biography' => 'professional_biography',
                'official_email' => 'official_email',
                'phone' => 'phone',
                'start_date' => 'start_date',
                'end_date' => 'end_date',
                'status' => 'status',
            ] as $formField => $profileField) {
                $formValues[$formField] = (string) ($expertToEdit[$profileField] ?? '');
            }
            $existingPhotoPath = $expertToEdit['photo_path'] !== null
                ? (string) $expertToEdit['photo_path']
                : null;
        }
    }
}

if ($formValues['end_date'] !== '' && $formValues['end_date'] < date('Y-m-d')) {
    $formValues['status'] = 'inactive';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'update_expert') {
        ensureExpertAccountSchema();
    }

    if ($action === 'update_expert_status') {
        $expertId = filter_var($_POST['expert_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = trim((string) ($_POST['status'] ?? ''));
        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        $endDate = trim((string) ($_POST['end_date'] ?? ''));

        $startDateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
        $endDateValue = $endDate === ''
            ? null
            : DateTimeImmutable::createFromFormat('!Y-m-d', $endDate);
        $startDateIsValid = $startDateValue !== false && $startDateValue->format('Y-m-d') === $startDate;
        $endDateIsValid = $endDate === ''
            || ($endDateValue !== false && $endDateValue->format('Y-m-d') === $endDate);

        if ($endDateIsValid && $endDate !== '' && $endDate < date('Y-m-d')) {
            $status = 'inactive';
        }

        if ($expertId === false
            || !in_array($status, ['active', 'on_leave', 'inactive'], true)
            || !$startDateIsValid
            || !$endDateIsValid
            || ($endDate !== '' && $endDate < $startDate)
            || ($status === 'active' && $endDate !== '' && $endDate < date('Y-m-d'))) {
            setFlash('danger', 'Provide a valid status, start date, and end date.');
            header('Location: experts.php?view=history');
            exit;
        }
        if ($status !== 'active' && $endDate === '') {
            setFlash('danger', 'Enter the end date before changing the expert to On Leave or Former.');
            header('Location: experts.php?view=history');
            exit;
        }
        if ($status === 'inactive' && $endDate > date('Y-m-d')) {
            setFlash('danger', 'A Former expert must have an end date of today or earlier.');
            header('Location: experts.php?view=history');
            exit;
        }

        try {
            $db->beginTransaction();
            $currentExpert = $db->prepare('SELECT id, full_name, department, job_title FROM experts WHERE id = :id FOR UPDATE');
            $currentExpert->execute([':id' => (int) $expertId]);
            $expert = $currentExpert->fetch();
            if (!$expert) {
                $db->rollBack();
                setFlash('warning', 'That expert could not be found.');
                header('Location: experts.php?view=history');
                exit;
            }

            $positionTerms = $db->prepare(
                'SELECT id, status, start_date, end_date
                 FROM experts
                 WHERE department = :department
                   AND job_title = :job_title
                   AND id <> :id
                 FOR UPDATE'
            );
            $positionTerms->execute([
                ':department' => $expert['department'],
                ':job_title' => $expert['job_title'],
                ':id' => (int) $expertId,
            ]);
            $candidateEnd = $endDate !== '' ? $endDate : '9999-12-31';
            $positionConflict = null;
            foreach ($positionTerms->fetchAll(PDO::FETCH_ASSOC) as $term) {
                if ($status === 'active'
                    && $term['status'] === 'active'
                    && ($term['end_date'] === null || $term['end_date'] >= date('Y-m-d'))) {
                    $positionConflict = 'Another active expert already occupies this directorate position. Mark them On Leave or Former first.';
                    break;
                }
                $termStart = $term['start_date'] ?: '0001-01-01';
                $termEnd = $term['end_date'] ?: '9999-12-31';
                if ($startDate <= $termEnd && $candidateEnd >= $termStart) {
                    $positionConflict = 'The position dates overlap another expert’s term. Correct the dates before saving.';
                    break;
                }
            }
            if ($positionConflict !== null) {
                $db->rollBack();
                setFlash('danger', $positionConflict);
                header('Location: experts.php?view=history');
                exit;
            }

            $updateStatus = $db->prepare(
                'UPDATE experts
                 SET status = :status, start_date = :start_date, end_date = :end_date
                 WHERE id = :id'
            );
            $updateStatus->execute([
                ':status' => $status,
                ':start_date' => $startDate,
                ':end_date' => $endDate !== '' ? $endDate : null,
                ':id' => (int) $expertId,
            ]);
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
        logAudit(
            'Updated Expert Status and Term',
            'experts',
            (int) $expertId,
            'Updated status and position dates for ' . $expert['full_name']
        );
        setFlash('success', 'Expert status and position dates updated.');
        header('Location: experts.php?view=history&_=' . rawurlencode((string) time()));
        exit;
    }

    $postedExpertId = filter_var($_POST['expert_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $editExpertId = $postedExpertId === false ? 0 : (int) $postedExpertId;
    foreach ($formValues as $field => $default) {
        $formValues[$field] = trim((string) ($_POST[$field] ?? $default));
    }

    $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $formValues['start_date']);
    $startDateIsValid = $startDate !== false && $startDate->format('Y-m-d') === $formValues['start_date'];
    $endDate = $formValues['end_date'] === ''
        ? null
        : DateTimeImmutable::createFromFormat('!Y-m-d', $formValues['end_date']);
    $endDateIsValid = $formValues['end_date'] === ''
        || ($endDate !== false && $endDate->format('Y-m-d') === $formValues['end_date']);
    if ($endDateIsValid
        && $formValues['end_date'] !== ''
        && $formValues['end_date'] < date('Y-m-d')) {
        $formValues['status'] = 'inactive';
    }
    $years = filter_var($formValues['work_experience_years'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
    $emailIsValid = $formValues['official_email'] === '' || filter_var($formValues['official_email'], FILTER_VALIDATE_EMAIL) !== false;
    $isValid = in_array($action, ['create_expert', 'update_expert'], true)
        && (($action === 'create_expert' && !isset($_POST['expert_id']))
            || ($action === 'update_expert' && $editExpertId > 0 && $postedExpertId !== false))
        && $formValues['full_name'] !== ''
        && mb_strlen($formValues['full_name']) <= 150
        && $formValues['job_title'] !== ''
        && mb_strlen($formValues['job_title']) <= 150
        && $formValues['department'] !== ''
        && mb_strlen($formValues['department']) <= 150
        && isset($directoratePositions[$formValues['department']])
        && in_array($formValues['job_title'], $directoratePositions[$formValues['department']], true)
        && $formValues['educational_qualification'] !== ''
        && mb_strlen($formValues['educational_qualification']) <= 255
        && $formValues['specialization'] !== ''
        && mb_strlen($formValues['specialization']) <= 255
        && $years !== false
        && $formValues['technical_skills'] !== ''
        && $formValues['professional_biography'] !== ''
        && $emailIsValid
        && in_array($formValues['status'], ['active', 'on_leave', 'inactive'], true)
        && ($action !== 'create_expert'
            || $formValues['status'] === 'active'
            || ($formValues['status'] === 'inactive'
                && $formValues['end_date'] !== ''
                && $formValues['end_date'] < date('Y-m-d')))
        && ($formValues['status'] === 'active' || $formValues['end_date'] !== '')
        && ($formValues['status'] !== 'active'
            || $formValues['end_date'] === ''
            || $formValues['end_date'] >= date('Y-m-d'))
        && ($formValues['status'] !== 'inactive' || $formValues['end_date'] <= date('Y-m-d'))
        && $startDateIsValid
        && $endDateIsValid
        && ($formValues['end_date'] === '' || $formValues['end_date'] >= $formValues['start_date']);

    if ($action === 'create_expert'
        && isset($occupiedActivePositionLookup[$formValues['department'] . '|' . $formValues['job_title']])) {
        $isValid = false;
        $formError = 'This position is occupied. Update the previous expert’s status and end date before assigning a successor.';
    }
    if ($action === 'update_expert'
        && $formValues['status'] === 'inactive'
        && $formValues['end_date'] > date('Y-m-d')) {
        $isValid = false;
        $formError = 'A Former expert must have an end date of today or earlier.';
    }

    if (!$isValid) {
        $formError = $formError ?? 'Complete the required fields and provide valid position dates, experience, and email.';
    } else {
        $newPhotoPath = null;
        try {
            $photoProvided = isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE;
            if ($photoProvided) {
                $newPhotoPath = handleSecureUpload($_FILES['photo'], 'experts', ['jpg', 'jpeg', 'png']);
            }

            $db->beginTransaction();
            if ($action === 'create_expert') {
                $activeOccupancyStatement = $db->prepare(
                    "SELECT id
                     FROM experts
                     WHERE job_title = :job_title
                       AND department = :department
                     AND status = 'active'
                       AND (end_date IS NULL OR end_date >= CURRENT_DATE)
                     FOR UPDATE"
                );
                $activeOccupancyStatement->execute([
                    ':job_title' => $formValues['job_title'],
                    ':department' => $formValues['department'],
                ]);
                if ($activeOccupancyStatement->fetchColumn()) {
                    $db->rollBack();
                    $formError = 'This position is occupied. Update the previous expert’s status and end date before assigning a successor.';
                }
            }
            if ($editExpertId > 0) {
                $currentExpertStatement = $db->prepare('SELECT id FROM experts WHERE id = :id FOR UPDATE');
                $currentExpertStatement->execute([':id' => $editExpertId]);
                if (!$currentExpertStatement->fetchColumn()) {
                    $db->rollBack();
                    $formError = 'That expert profile could not be found.';
                } elseif ($formValues['status'] === 'active') {
                    $activeOccupancyStatement = $db->prepare(
                        "SELECT id
                         FROM experts
                         WHERE job_title = :job_title
                           AND department = :department
                           AND status = 'active'
                           AND (end_date IS NULL OR end_date >= CURRENT_DATE)
                           AND id <> :id
                         FOR UPDATE"
                    );
                    $activeOccupancyStatement->execute([
                        ':job_title' => $formValues['job_title'],
                        ':department' => $formValues['department'],
                        ':id' => $editExpertId,
                    ]);
                    if ($activeOccupancyStatement->fetchColumn()) {
                        $db->rollBack();
                        $formError = 'This position is occupied by another active expert. Mark that profile On Leave or Former first.';
                    }
                }
            }
            $positionStatement = $db->prepare(
                'SELECT id, start_date, end_date
                 FROM experts
                 WHERE job_title = :job_title
                   AND department = :department
                   AND id <> :id
                 FOR UPDATE'
            );
            $positionStatement->execute([
                ':job_title' => $formValues['job_title'],
                ':department' => $formValues['department'],
                ':id' => $editExpertId,
            ]);
            $candidateStart = $formValues['start_date'];
            $candidateEnd = $formValues['end_date'] !== '' ? $formValues['end_date'] : '9999-12-31';
            $positionConflict = false;
            $predecessorIds = [];
            $previousTermEndDate = null;
            foreach ($positionStatement->fetchAll() as $term) {
                $termStart = $term['start_date'] ?: '0001-01-01';
                $termEnd = $term['end_date'] ?: '9999-12-31';
                if ($candidateStart <= $termEnd && $candidateEnd >= $termStart) {
                    if ($action === 'create_expert' && $candidateStart > $termStart) {
                        $predecessorIds[] = (int) $term['id'];
                    } else {
                        $positionConflict = true;
                        break;
                    }
                }
            }
            if (count($predecessorIds) > 1) {
                $positionConflict = true;
                $predecessorIds = [];
            }
            if ($formError === null && !$positionConflict && $predecessorIds !== []) {
                $previousTermEndDate = (new DateTimeImmutable($candidateStart))->modify('-1 day')->format('Y-m-d');
                $closePreviousTerm = $db->prepare(
                    'UPDATE experts
                     SET end_date = :end_date, status = :status
                     WHERE id = :id'
                );
                foreach ($predecessorIds as $predecessorId) {
                    $closePreviousTerm->execute([
                        ':end_date' => $previousTermEndDate,
                        ':status' => 'inactive',
                        ':id' => $predecessorId,
                    ]);
                }
            }

            if ($formError !== null) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if ($newPhotoPath !== null) {
                    $storedFile = ROOT_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $newPhotoPath);
                    if (is_file($storedFile)) {
                        unlink($storedFile);
                    }
                }
            } elseif ($positionConflict) {
                $db->rollBack();
                $formError = 'The dates overlap another appointment for this position. Choose a valid start date or correct the existing term.';
                if ($newPhotoPath !== null) {
                    $storedFile = ROOT_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $newPhotoPath);
                    if (is_file($storedFile)) {
                        unlink($storedFile);
                    }
                }
            } elseif ($editExpertId > 0) {
                $updateSql = 'UPDATE experts SET
                    full_name = :full_name, job_title = :job_title, department = :department,
                    educational_qualification = :qualification, specialization = :specialization,
                    work_experience_years = :experience, technical_skills = :skills, certifications = :certifications,
                    major_projects = :projects, research_interests = :interests, professional_biography = :biography,
                    official_email = :email, phone = :phone, start_date = :start_date, end_date = :end_date,
                    status = :status';
                if ($newPhotoPath !== null) {
                    $updateSql .= ', photo_path = :photo_path';
                }
                $updateSql .= ' WHERE id = :id';
                $update = $db->prepare($updateSql);
                $expertParams = [
                    ':full_name' => $formValues['full_name'],
                    ':job_title' => $formValues['job_title'],
                    ':department' => $formValues['department'],
                    ':qualification' => $formValues['educational_qualification'],
                    ':specialization' => $formValues['specialization'],
                    ':experience' => (int) $years,
                    ':skills' => $formValues['technical_skills'],
                    ':certifications' => $formValues['certifications'] !== '' ? $formValues['certifications'] : null,
                    ':projects' => $formValues['major_projects'] !== '' ? $formValues['major_projects'] : null,
                    ':interests' => $formValues['research_interests'] !== '' ? $formValues['research_interests'] : null,
                    ':biography' => $formValues['professional_biography'],
                    ':email' => $formValues['official_email'] !== '' ? $formValues['official_email'] : null,
                    ':phone' => $formValues['phone'] !== '' ? $formValues['phone'] : null,
                    ':start_date' => $formValues['start_date'],
                    ':end_date' => $formValues['end_date'] !== '' ? $formValues['end_date'] : null,
                    ':status' => $formValues['status'],
                    ':id' => $editExpertId,
                ];
                if ($newPhotoPath !== null) {
                    $expertParams[':photo_path'] = $newPhotoPath;
                }
                $update->execute($expertParams);
                $db->commit();
                logAudit('Updated Expert Profile', 'experts', $editExpertId, 'Updated expert and position term for ' . $formValues['full_name']);
                setFlash('success', 'Expert profile and position term updated.');
                header('Location: experts.php?view=history&_=' . rawurlencode((string) time()));
                exit;
            } else {
                $insert = $db->prepare(
                    'INSERT INTO experts (
                        full_name, job_title, department, educational_qualification, specialization,
                        work_experience_years, technical_skills, certifications, major_projects, research_interests,
                        professional_biography, official_email, phone, photo_path, start_date, end_date, status, is_featured, sort_order
                    ) VALUES (
                        :full_name, :job_title, :department, :qualification, :specialization,
                        :experience, :skills, :certifications, :projects, :interests, :biography, :email, :phone,
                        :photo_path, :start_date, :end_date, :status, 1,
                        0
                    )'
                );
                $insert->execute([
                    ':full_name' => $formValues['full_name'],
                    ':job_title' => $formValues['job_title'],
                    ':department' => $formValues['department'],
                    ':qualification' => $formValues['educational_qualification'],
                    ':specialization' => $formValues['specialization'],
                    ':experience' => (int) $years,
                    ':skills' => $formValues['technical_skills'],
                    ':certifications' => $formValues['certifications'] !== '' ? $formValues['certifications'] : null,
                    ':projects' => $formValues['major_projects'] !== '' ? $formValues['major_projects'] : null,
                    ':interests' => $formValues['research_interests'] !== '' ? $formValues['research_interests'] : null,
                    ':biography' => $formValues['professional_biography'],
                    ':email' => $formValues['official_email'] !== '' ? $formValues['official_email'] : null,
                    ':phone' => $formValues['phone'] !== '' ? $formValues['phone'] : null,
                    ':photo_path' => $newPhotoPath,
                    ':start_date' => $formValues['start_date'],
                    ':end_date' => $formValues['end_date'] !== '' ? $formValues['end_date'] : null,
                    ':status' => $formValues['status'],
                ]);
                $expertId = (int) $db->lastInsertId();
                $db->commit();
                logAudit('Created Expert Profile', 'experts', $expertId, 'Added expert and position term for ' . $formValues['full_name']);
                setFlash(
                    'success',
                    $previousTermEndDate !== null
                        ? 'Expert added. The previous expert’s term is recorded through ' . $previousTermEndDate . '.'
                        : 'Expert added to the team.'
                );
                header('Location: experts.php?view=history');
                exit;
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($newPhotoPath !== null) {
                $storedFile = ROOT_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $newPhotoPath);
                if (is_file($storedFile)) {
                    unlink($storedFile);
                }
            }
            $formError = $e->getMessage();
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($newPhotoPath !== null) {
                $storedFile = ROOT_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $newPhotoPath);
                if (is_file($storedFile)) {
                    unlink($storedFile);
                }
            }
            error_log('Expert profile save failed: ' . $e->getMessage());
            $formError = 'The expert profile could not be saved. Please try again.';
        }
    }
}

$experts = $db->query(
    'SELECT id, full_name, job_title, department, start_date, end_date, status
     FROM experts
     ORDER BY job_title ASC, start_date DESC, full_name ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Experts &amp; Accounts | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; }</style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <nav class="nav nav-tabs mb-4" aria-label="Experts and accounts workspace">
        <a class="nav-link active" href="experts.php?view=history" aria-current="page">Expert profiles and positions</a>
        <a class="nav-link" href="expert-accounts.php">Expert accounts and duties</a>
    </nav>
    <?php renderFlash(); ?>
    <?php if ($formError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Expert management views">
        <a class="btn btn-outline-primary btn-sm" href="experts.php?view=history">Expert position history</a>
        <a class="btn btn-outline-primary btn-sm" href="experts.php?view=add">Add an Expert</a>
    </nav>

    <div class="row g-4 align-items-start">
        <?php if ($pageView === 'history'): ?>
        <div class="col-12">
            <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4" id="expertStatusHistory">
                <h2 class="h5 fw-bold mb-3">Expert position history</h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>Expert</th><th>Position</th><th>Department</th><th>Start date</th><th>End date</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($experts as $expert): ?>
                                <?php
                                $expertPositionLabel = $expert['job_title'];
                                if (preg_match('/\(([^()]*)\)\s*$/u', $expertPositionLabel, $positionMatch) === 1) {
                                    $expertPositionLabel = trim($positionMatch[1]);
                                }
                                ?>
                                <tr>
                                    <td lang="en"><?= htmlspecialchars($expert['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td lang="en"><?= htmlspecialchars($expertPositionLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($expert['department'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php $statusFormId = 'expert-status-form-' . (int) $expert['id']; ?>
                                    <?php
                                    $expertEndDate = $expert['end_date'] ?? '';
                                    $expertStatus = $expert['status'] ?? 'active';
                                    if ($expertEndDate !== '' && $expertEndDate < date('Y-m-d')) {
                                        $expertStatus = 'inactive';
                                    }
                                    ?>
                                    <td>
                                        <input class="form-control form-control-sm" form="<?= $statusFormId ?>" type="date" name="start_date" value="<?= htmlspecialchars($expert['start_date'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                                    </td>
                                    <td>
                                        <input class="form-control form-control-sm expert-term-end-date" form="<?= $statusFormId ?>" type="date" name="end_date" value="<?= htmlspecialchars($expert['end_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" data-status-form="<?= $statusFormId ?>">
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm expert-status-select" form="<?= $statusFormId ?>" name="status" data-status-form="<?= $statusFormId ?>" required>
                                            <?php foreach (['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Former'] as $statusValue => $statusLabel): ?>
                                                <option value="<?= htmlspecialchars($statusValue, ENT_QUOTES, 'UTF-8') ?>" <?= $expertStatus === $statusValue ? 'selected' : '' ?>><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-2">
                                            <form id="<?= $statusFormId ?>" method="post" action="experts.php?view=history#expertStatusHistory">
                                                <?= getCSRFInput() ?>
                                                <input type="hidden" name="action" value="update_expert_status">
                                                <input type="hidden" name="expert_id" value="<?= (int) $expert['id'] ?>">
                                                <button class="btn btn-sm btn-primary text-nowrap" type="submit">Save</button>
                                            </form>
                                            <a class="btn btn-sm btn-outline-secondary text-nowrap" href="experts.php?view=add&amp;edit=<?= (int) $expert['id'] ?>#expertForm">Edit profile</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$experts): ?>
                                <tr><td class="text-muted text-center py-4" colspan="7">No expert profiles have been added.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <?php if ($pageView === 'add'): ?>
        <div class="col-12">
            <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4" id="expertForm">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0"><?= $editExpertId > 0 ? 'Update Expert / Set End Date' : 'Add an Expert' ?></h2>
                    <?php if ($editExpertId > 0): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="experts.php?view=history">Cancel</a>
                    <?php endif; ?>
                </div>
                <?php if ($editExpertId === 0): ?>
                    <p class="small text-muted">A past end date automatically marks the expert as Former, making the position available for a successor. Their profile remains on the public page with their service dates.</p>
                <?php endif; ?>
                <?php if ($existingPhotoPath): ?>
                    <p class="small text-muted">Current photo: <?= htmlspecialchars($existingPhotoPath, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <form method="post" action="experts.php?view=add<?= $editExpertId > 0 ? '&amp;edit=' . $editExpertId : '' ?>" enctype="multipart/form-data">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="<?= $editExpertId > 0 ? 'update_expert' : 'create_expert' ?>">
                    <?php if ($editExpertId > 0): ?>
                        <input type="hidden" name="expert_id" value="<?= $editExpertId ?>">
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-name">English name *</label>
                            <input class="form-control" id="expert-name" name="full_name" maxlength="150" value="<?= htmlspecialchars($formValues['full_name'], ENT_QUOTES, 'UTF-8') ?>" lang="en" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-position">Position *</label>
                            <select class="form-select" id="expert-position" name="job_title" required>
                                <option value="">Select a position</option>
                                <?php foreach ($directoratePositions as $directorateName => $positions): ?>
                                    <optgroup label="<?= htmlspecialchars($directorateName, ENT_QUOTES, 'UTF-8') ?>" data-department="<?= htmlspecialchars($directorateName, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php foreach ($positions as $position): ?>
                                            <?php
                                            $positionIsOccupied = false;
                                            foreach ($occupiedActivePositionLookup[$directorateName . '|' . $position] ?? [] as $occupiedExpertId) {
                                                if ($occupiedExpertId !== $editExpertId) {
                                                    $positionIsOccupied = true;
                                                    break;
                                                }
                                            }
                                            ?>
                                            <option value="<?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['job_title'] === $position ? 'selected' : '' ?> <?= $positionIsOccupied ? 'disabled' : '' ?>><?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?><?= $positionIsOccupied ? ' - Occupied' : '' ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-department">Department *</label>
                            <select class="form-select" id="expert-department" name="department" required>
                                <option value="">Select a directorate</option>
                                <?php foreach ($directoratePositions as $directorateName => $positions): ?>
                                    <option value="<?= htmlspecialchars($directorateName, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['department'] === $directorateName ? 'selected' : '' ?>><?= htmlspecialchars($directorateName, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-start-date">Start date *</label>
                            <input class="form-control" id="expert-start-date" name="start_date" type="date" value="<?= htmlspecialchars($formValues['start_date'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-end-date">End date <span class="text-muted fw-normal">(leave blank if current)</span></label>
                            <input class="form-control" id="expert-end-date" name="end_date" type="date" value="<?= htmlspecialchars($formValues['end_date'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-text">The end date includes that day. A successor must start the following day or later.</div>
                        </div>
                        <?php if ($editExpertId > 0): ?>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="expert-status">Employment status *</label>
                                <select class="form-select" id="expert-status" name="status" required>
                                    <?php foreach (['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Former'] as $statusValue => $statusLabel): ?>
                                        <option value="<?= htmlspecialchars($statusValue, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['status'] === $statusValue ? 'selected' : '' ?>><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-qualification">Education / qualification *</label>
                            <input class="form-control" id="expert-qualification" name="educational_qualification" maxlength="255" value="<?= htmlspecialchars($formValues['educational_qualification'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-specialization">Specialization *</label>
                            <input class="form-control" id="expert-specialization" name="specialization" maxlength="255" value="<?= htmlspecialchars($formValues['specialization'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-experience">Years of experience *</label>
                            <input class="form-control" id="expert-experience" name="work_experience_years" type="number" min="0" max="100" value="<?= htmlspecialchars($formValues['work_experience_years'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-email">Official email</label>
                            <input class="form-control" id="expert-email" name="official_email" type="email" maxlength="120" value="<?= htmlspecialchars($formValues['official_email'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-phone">Phone</label>
                            <input class="form-control" id="expert-phone" name="phone" maxlength="50" value="<?= htmlspecialchars($formValues['phone'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="expert-photo">Profile photo (JPG/PNG, optional)</label>
                            <input class="form-control" id="expert-photo" name="photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="expert-skills">Technical skills *</label>
                            <textarea class="form-control" id="expert-skills" name="technical_skills" rows="2" required><?= htmlspecialchars($formValues['technical_skills'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="expert-bio">Professional biography *</label>
                            <textarea class="form-control" id="expert-bio" name="professional_biography" rows="3" required><?= htmlspecialchars($formValues['professional_biography'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="expert-certifications">Certifications</label>
                            <textarea class="form-control" id="expert-certifications" name="certifications" rows="2"><?= htmlspecialchars($formValues['certifications'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="expert-projects">Major projects</label>
                            <textarea class="form-control" id="expert-projects" name="major_projects" rows="2"><?= htmlspecialchars($formValues['major_projects'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="expert-interests">Research interests</label>
                            <textarea class="form-control" id="expert-interests" name="research_interests" rows="2"><?= htmlspecialchars($formValues['research_interests'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                    <button class="btn btn-primary fw-bold mt-3" type="submit"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> <?= $editExpertId > 0 ? 'Save Expert / Term' : 'Add Expert' ?></button>
                </form>
            </section>
        </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
<script>
    (() => {
        const today = <?= json_encode(date('Y-m-d')) ?>;
        document.querySelectorAll('.expert-status-select').forEach((statusSelect) => {
            const formId = statusSelect.dataset.statusForm;
            const endDateInput = document.querySelector(`.expert-term-end-date[data-status-form="${formId}"]`);
            const updateRequiredEndDate = () => {
                if (endDateInput.value !== '' && endDateInput.value < today) {
                    statusSelect.value = 'inactive';
                }
                endDateInput.required = statusSelect.value !== 'active';
                endDateInput.closest('td').querySelector('.expert-end-required')?.remove();
                if (statusSelect.value !== 'active' && endDateInput.value === '') {
                    const requiredText = document.createElement('div');
                    requiredText.className = 'expert-end-required form-text text-danger';
                    requiredText.textContent = 'Required for On Leave or Former';
                    endDateInput.closest('td').appendChild(requiredText);
                }
            };
            statusSelect.addEventListener('change', updateRequiredEndDate);
            endDateInput.addEventListener('change', updateRequiredEndDate);
            updateRequiredEndDate();
        });

        const profileEndDate = document.getElementById('expert-end-date');
        const profileStatus = document.getElementById('expert-status');
        if (profileEndDate && profileStatus) {
            const updateProfileStatus = () => {
                if (profileEndDate.value !== '' && profileEndDate.value < today) {
                    profileStatus.value = 'inactive';
                }
            };
            profileEndDate.addEventListener('change', updateProfileStatus);
            profileStatus.addEventListener('change', updateProfileStatus);
            updateProfileStatus();
        }

        const expertDepartment = document.getElementById('expert-department');
        const expertPosition = document.getElementById('expert-position');
        const positionGroups = expertPosition.querySelectorAll('optgroup[data-department]');

        function filterExpertPositions() {
            positionGroups.forEach((group) => {
                group.hidden = expertDepartment.value !== '' && group.dataset.department !== expertDepartment.value;
            });

            const selectedPosition = expertPosition.selectedOptions[0];
            if (selectedPosition && selectedPosition.parentElement.hidden) {
                expertPosition.value = '';
            }
        }

        expertDepartment.addEventListener('change', filterExpertPositions);
        filterExpertPositions();
    })();
</script>
</body>
</html>

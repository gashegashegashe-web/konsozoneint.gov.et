<?php
/**
 * Expert account administration
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireRole('super_admin', 'office_admin', 'directorate_officer', 'expert_contributor');
$directorateGroupLeadersSection = '';
if (hasRole('super_admin', 'office_admin')) {
    ob_start();
    require __DIR__ . '/directorate-accounts.php';
    $directorateGroupLeadersSection = (string) ob_get_clean();
}

header('Cache-Control: no-store, private');

$db = getDB();
ensureExpertAccountSchema();
$currentUser = getCurrentUser();
$directorates = getServiceRequestDirectorates();
$directorateIdsByName = array_flip($directorates);
$activePublicPositionExpertIds = [];
$activePublicPositionStatement = $db->query(
    "SELECT id, department, job_title
     FROM experts
     WHERE status = 'active'
       AND (end_date IS NULL OR end_date >= CURRENT_DATE)"
);
foreach ($activePublicPositionStatement->fetchAll(PDO::FETCH_ASSOC) as $activePublicPosition) {
    $directorateId = $directorateIdsByName[$activePublicPosition['department']] ?? null;
    if ($directorateId === null) {
        continue;
    }
    $positionKey = (int) $directorateId . '|' . normalizeExpertProfilePosition($activePublicPosition['job_title']);
    $activePublicPositionExpertIds[$positionKey][] = (int) $activePublicPosition['id'];
}
$catalogPositionInsert = $db->prepare(
    'INSERT IGNORE INTO expert_position_assignments (expert_id, directorate_id, position_name)
     VALUES (NULL, :directorate_id, :position_name)'
);
foreach ($directorates as $catalogDirectorateId => $catalogDirectorateName) {
    foreach (getExpertPositionsForServiceDirectorate((int) $catalogDirectorateId) as $catalogPositionName) {
        $catalogPositionInsert->execute([
            ':directorate_id' => (int) $catalogDirectorateId,
            ':position_name' => $catalogPositionName,
        ]);
    }
}
$groupLeaderPositionInsert = $db->prepare(
    "INSERT IGNORE INTO expert_position_assignments (expert_id, directorate_id, position_name)
     VALUES (NULL, :directorate_id, 'Group Leader')"
);
foreach ($directorates as $catalogDirectorateId => $catalogDirectorateName) {
    $groupLeaderPositionInsert->execute([':directorate_id' => (int) $catalogDirectorateId]);
}
$isDirectorateOfficer = hasRole('directorate_officer');
$isSuperAdmin = hasRole('super_admin');
$currentLeadershipDirectorateIds = $isDirectorateOfficer
    ? getUserActiveLeadershipDirectorateIds(
        $db,
        (int) $currentUser['id'],
        isset($currentUser['directorate_id']) ? (int) $currentUser['directorate_id'] : null
    )
    : [];
if ($isDirectorateOfficer && !$currentLeadershipDirectorateIds) {
    http_response_code(403);
    exit('This account is not assigned to a valid directorate Group Leader duty.');
}
$canManageAccounts = $isSuperAdmin;
$canCreateAccounts = $isSuperAdmin;
$canDeleteAccounts = hasRole('super_admin', 'office_admin');
$canAssignAccountPositions = $isSuperAdmin;
$canManageDirectorateLeaders = hasRole('super_admin', 'office_admin');
$formError = null;
$formValues = [
    'full_name' => '',
    'username' => '',
    'email' => '',
    'status' => 'active',
    'directorate_id' => '',
    'employed_position' => '',
    'expert_profile_id' => '',
];
$leaderAccountValues = ['leader_account_id' => '', 'expert_profile_id' => ''];
$userPositionValues = ['user_id' => '', 'position_assignment_id' => '', 'assignment_type' => 'official'];

function generateExpertPassword(): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $password = '';
    $lastIndex = strlen($characters) - 1;
    for ($index = 0; $index < 8; $index++) {
        $password .= $characters[random_int(0, $lastIndex)];
    }
    return $password;
}

function generateExpertUsername(PDO $db): string
{
    $findUsername = $db->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
    $characters = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $lastIndex = strlen($characters) - 1;

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $username = 'kzexpert';
        for ($index = 0; $index < 5; $index++) {
            $username .= $characters[random_int(0, $lastIndex)];
        }
        $findUsername->execute([':username' => $username]);
        if ($findUsername->fetchColumn() === false) {
            return $username;
        }
    }

    throw new RuntimeException('Could not generate a unique Expert account username.');
}

function normalizeExpertProfilePosition(string $jobTitle): string
{
    if (preg_match('/\(([^()]*)\)\s*$/u', $jobTitle, $matches)) {
        $jobTitle = trim($matches[1]);
    }
    if (stripos($jobTitle, 'Team Leader') !== false
        || stripos($jobTitle, 'Group Leader') !== false
        || stripos($jobTitle, 'Head of') !== false
        || stripos($jobTitle, 'ቡድን መሪ') !== false) {
        return 'Group Leader';
    }
    return trim($jobTitle);
}

function getPublicExpertProfileForAccountCreation(PDO $db, int $expertId, bool $lock = false): ?array
{
    $query = (
        "SELECT e.id, e.full_name, e.job_title, e.department, e.official_email
         FROM experts e
         WHERE e.id = :id
           AND (
               (e.status = 'active'
                AND (e.start_date IS NULL OR e.start_date <= CURRENT_DATE)
                AND (e.end_date IS NULL OR e.end_date >= CURRENT_DATE))
               OR e.status = 'on_leave'
           )
           AND NOT EXISTS (
               SELECT 1 FROM users u WHERE u.expert_id = e.id
           )
         LIMIT 1"
    );
    if ($lock) {
        $query .= ' FOR UPDATE';
    }

    $statement = $db->prepare($query);
    $statement->execute([':id' => $expertId]);
    return $statement->fetch() ?: null;
}

function getExpertAccountForPositionAssignment(PDO $db, int $userId): ?array
{
    $statement = $db->prepare(
        "SELECT u.id, u.directorate_id, u.expert_id
         FROM users u
         JOIN user_roles ur ON ur.user_id = u.id
         JOIN roles r ON r.id = ur.role_id
         WHERE u.id = :id AND u.status = 'active' AND r.role_name = 'expert_contributor'
         LIMIT 1"
    );
    $statement->execute([':id' => $userId]);
    return $statement->fetch() ?: null;
}

$eligibleLeaderAccounts = $db->query(
    "SELECT DISTINCT u.id, u.full_name, u.directorate_id
     FROM users u
     JOIN user_roles leader_ur ON leader_ur.user_id = u.id
     JOIN roles leader_r ON leader_r.id = leader_ur.role_id AND leader_r.role_name = 'directorate_officer'
     WHERE u.status = 'active'
       AND u.expert_id IS NULL
       AND NOT EXISTS (
           SELECT 1
           FROM user_roles expert_ur
           JOIN roles expert_r ON expert_r.id = expert_ur.role_id
           WHERE expert_ur.user_id = u.id AND expert_r.role_name = 'expert_contributor'
       )
       AND NOT EXISTS (
           SELECT 1
           FROM expert_account_position_assignments eapa
           WHERE eapa.user_id = u.id AND eapa.ended_at IS NULL
       )
     ORDER BY u.full_name ASC"
)->fetchAll();

$oneTimeCredentials = $_SESSION['expert_credentials_once'] ?? null;
unset($_SESSION['expert_credentials_once']);
if (!is_array($oneTimeCredentials)) {
    $oneTimeCredentials = null;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'assign_additional_duty') {
        $rawUserId = $_POST['assignment_user_id'] ?? '';
        $rawDirectorateIds = $_POST['directorate_ids'] ?? [];
        $directorateId = is_array($rawDirectorateIds) && isset($rawDirectorateIds[0])
            && is_scalar($rawDirectorateIds[0]) && ctype_digit((string) $rawDirectorateIds[0])
            ? (int) $rawDirectorateIds[0]
            : 0;
        $userPositionValues['user_id'] = is_scalar($rawUserId) ? trim((string) $rawUserId) : '';
        $userPositionValues['position_assignment_id'] = $directorateId > 0
            ? 'group-leader:' . $directorateId
            : '';
        if (!$canManageDirectorateLeaders) {
            http_response_code(403);
            exit('Only a Super Administrator or Office Administrator can assign Group Leaders.');
        }

        $userId = ctype_digit($userPositionValues['user_id'])
            ? (int) $userPositionValues['user_id']
            : 0;
        $targetAccount = getExpertAccountForPositionAssignment($db, $userId);
        if (!$targetAccount) {
            $formError = 'Select a valid active Expert account.';
        } elseif ($directorateId < 1 || !isset($directorates[$directorateId])) {
            $formError = 'Select a valid directorate.';
        } else {
            try {
                $db->beginTransaction();

                $positionStatement = $db->prepare(
                    'SELECT id
                     FROM expert_position_assignments
                     WHERE directorate_id = :directorate_id
                       AND position_name = :position_name
                     FOR UPDATE'
                );
                $positionStatement->execute([
                    ':directorate_id' => $directorateId,
                    ':position_name' => 'Group Leader',
                ]);
                $positionAssignmentId = (int) $positionStatement->fetchColumn();

                $activeLeaderStatement = $db->prepare(
                    'SELECT user_id
                     FROM directorate_leadership_assignments
                     WHERE active_directorate_id = :directorate_id
                     FOR UPDATE'
                );
                $activeLeaderStatement->execute([':directorate_id' => $directorateId]);
                $activeLeaderUserId = $activeLeaderStatement->fetchColumn();

                $occupiedPositionStatement = $db->prepare(
                    'SELECT user_id
                     FROM expert_account_position_assignments
                     WHERE position_assignment_id = :position_assignment_id
                       AND ended_at IS NULL
                     FOR UPDATE'
                );
                $occupiedPositionStatement->execute([
                    ':position_assignment_id' => $positionAssignmentId,
                ]);
                $occupiedPositionUserId = $occupiedPositionStatement->fetchColumn();

                if ($positionAssignmentId < 1) {
                    $db->rollBack();
                    $formError = 'The Group Leader position is not available in the selected directorate.';
                } elseif ($activeLeaderUserId !== false) {
                    $db->rollBack();
                    $formError = 'That directorate already has an active Group Leader.';
                } elseif ($occupiedPositionUserId !== false) {
                    $db->rollBack();
                    $formError = 'The selected Group Leader position is already assigned.';
                } else {
                    $roleStatement = $db->prepare(
                        "SELECT id FROM roles WHERE role_name = 'directorate_officer' LIMIT 1"
                    );
                    $roleStatement->execute();
                    $groupLeaderRoleId = $roleStatement->fetchColumn();
                    if ($groupLeaderRoleId === false) {
                        $db->rollBack();
                        $formError = 'The directorate_officer role is missing. Apply the directorate accounts migration.';
                    } else {
                        $existingRoleStatement = $db->prepare(
                            'SELECT 1
                             FROM user_roles
                             WHERE user_id = :user_id
                               AND role_id = :role_id
                             LIMIT 1'
                        );
                        $existingRoleStatement->execute([
                            ':user_id' => $userId,
                            ':role_id' => (int) $groupLeaderRoleId,
                        ]);
                        if ($existingRoleStatement->fetchColumn() === false) {
                            $addRoleStatement = $db->prepare(
                                'INSERT INTO user_roles (user_id, role_id)
                                 VALUES (:user_id, :role_id)'
                            );
                            $addRoleStatement->execute([
                                ':user_id' => $userId,
                                ':role_id' => (int) $groupLeaderRoleId,
                            ]);
                        }

                        $addPositionStatement = $db->prepare(
                            "INSERT INTO expert_account_position_assignments
                                (user_id, position_assignment_id, assignment_type, has_assignment_letter)
                             VALUES (:user_id, :position_assignment_id, 'official', 0)"
                        );
                        $addPositionStatement->execute([
                            ':user_id' => $userId,
                            ':position_assignment_id' => $positionAssignmentId,
                        ]);

                        $leadershipStatement = $db->prepare(
                            'INSERT INTO directorate_leadership_assignments (user_id, directorate_id)
                             VALUES (:user_id, :directorate_id)'
                        );
                        $leadershipStatement->execute([
                            ':user_id' => $userId,
                            ':directorate_id' => $directorateId,
                        ]);
                        $leadershipAssignmentId = (int) $db->lastInsertId();

                        $db->commit();
                        logAudit(
                            'Assigned Expert as Directorate Group Leader',
                            'directorate_leadership_assignments',
                            $leadershipAssignmentId,
                            'Assigned expert account #' . $userId . ' as Group Leader for '
                                . ($directorates[$directorateId] ?? 'a directorate')
                        );
                        setFlash(
                            'success',
                            'Expert account assigned as Group Leader in '
                                . ($directorates[$directorateId] ?? 'the selected directorate')
                                . '.'
                        );
                        header('Location: expert-accounts.php');
                        exit;
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    $formError = 'That Group Leader duty was already assigned or updated by another administrator.';
                } else {
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'assign_user_position') {
        if (!$canAssignAccountPositions) {
            http_response_code(403);
            exit('You cannot assign positions to expert accounts.');
        }
        foreach (['user_id', 'position_assignment_id'] as $field) {
            $value = $_POST[$field] ?? '';
            $userPositionValues[$field] = is_string($value) ? trim($value) : '';
        }
        $rawAssignmentType = $_POST['assignment_type'] ?? '';
        $userPositionValues['assignment_type'] = is_string($rawAssignmentType)
            ? trim($rawAssignmentType)
            : '';
        $userId = ctype_digit($userPositionValues['user_id'])
            ? (int) $userPositionValues['user_id']
            : 0;
        $positionAssignmentId = ctype_digit($userPositionValues['position_assignment_id'])
            ? (int) $userPositionValues['position_assignment_id']
            : 0;
        $targetAccount = getExpertAccountForPositionAssignment($db, $userId);
        if (!$targetAccount) {
            $formError = 'Select a valid expert account.';
        } elseif (!isset($directorates[(int) ($targetAccount['directorate_id'] ?? 0)])) {
            $formError = 'Assign a valid home directorate to this expert account first.';
        } elseif ($positionAssignmentId < 1) {
            $formError = 'Select a valid directorate position.';
        } elseif ($userPositionValues['assignment_type'] !== ''
            && !in_array($userPositionValues['assignment_type'], ['primary', 'official', 'delegated'], true)) {
            $formError = 'Select a valid position assignment type.';
        } elseif ($isDirectorateOfficer && !$isSuperAdmin
            && $userPositionValues['assignment_type'] !== ''
            && $userPositionValues['assignment_type'] !== 'delegated') {
            $formError = 'Group Leaders can assign additional duties only.';
        } else {
            $directorateId = (int) $targetAccount['directorate_id'];
            try {
                $db->beginTransaction();
                $lockedAccountStatement = $db->prepare(
                    'SELECT directorate_id, expert_id FROM users WHERE id = :id FOR UPDATE'
                );
                $lockedAccountStatement->execute([':id' => $userId]);
                $lockedAccount = $lockedAccountStatement->fetch();
                if (!$lockedAccount) {
                    $db->rollBack();
                    $formError = 'That expert account could not be found.';
                } else {
                    $homeDirectorateId = (int) ($lockedAccount['directorate_id'] ?? 0);
                    $positionStatement = $db->prepare(
                        'SELECT id, directorate_id, position_name
                         FROM expert_position_assignments
                         WHERE id = :id
                         FOR UPDATE'
                    );
                    $positionStatement->execute([':id' => $positionAssignmentId]);
                    $positionAssignment = $positionStatement->fetch();
                    if (!$positionAssignment) {
                        $db->rollBack();
                        $formError = 'Select a valid vacant directorate position.';
                    } elseif (!isset($directorates[(int) $positionAssignment['directorate_id']])) {
                        $db->rollBack();
                        $formError = 'That position belongs to a directorate that is no longer available.';
                    } else {
                        $activeProfileStatement = $db->prepare(
                            "SELECT id
                             FROM experts
                             WHERE department = :department
                               AND job_title = :position_name
                               AND status = 'active'
                               AND (end_date IS NULL OR end_date >= CURRENT_DATE)
                             FOR UPDATE"
                        );
                        $activeProfileStatement->execute([
                            ':department' => $directorates[(int) $positionAssignment['directorate_id']],
                            ':position_name' => $positionAssignment['position_name'],
                        ]);
                        $hasOtherActiveExpert = false;
                        foreach ($activeProfileStatement->fetchAll(PDO::FETCH_COLUMN) as $activeProfileId) {
                            if ((int) $activeProfileId !== (int) ($lockedAccount['expert_id'] ?? 0)) {
                                $hasOtherActiveExpert = true;
                                break;
                            }
                        }
                        $existingAssignments = $db->prepare(
                            'SELECT eapa.id, eapa.assignment_type, epa.directorate_id
                             FROM expert_account_position_assignments eapa
                             JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
                             WHERE eapa.user_id = :user_id AND eapa.ended_at IS NULL
                             FOR UPDATE'
                        );
                        $existingAssignments->execute([':user_id' => $userId]);
                        $accountAssignments = $existingAssignments->fetchAll();
                        $primaryAssignmentCount = count(array_filter(
                            $accountAssignments,
                            static fn (array $assignment): bool => $assignment['assignment_type'] === 'primary'
                        ));
                        $primaryAssignmentStatement = $db->prepare(
                            "SELECT COUNT(*)
                             FROM expert_account_position_assignments
                             WHERE user_id = :user_id AND ended_at IS NULL AND assignment_type = 'primary'"
                        );
                        $primaryAssignmentStatement->execute([':user_id' => $userId]);
                        $primaryAssignmentCount = max($primaryAssignmentCount, (int) $primaryAssignmentStatement->fetchColumn());
                        $isGroupLeaderAssignment = $isDirectorateOfficer && !$isSuperAdmin;
                        $assignmentDirectorateId = (int) $positionAssignment['directorate_id'];
                        $expertHasPositionInAssignmentDirectorate = (bool) array_filter(
                            $accountAssignments,
                            static fn (array $assignment): bool => (int) $assignment['directorate_id'] === $assignmentDirectorateId
                        );
                        $assignmentType = $isGroupLeaderAssignment
                            ? 'delegated'
                            : ($userPositionValues['assignment_type'] !== ''
                                ? $userPositionValues['assignment_type']
                                : ($primaryAssignmentCount === 0 ? 'primary' : 'delegated'));
                        if ($hasOtherActiveExpert) {
                            $db->rollBack();
                            $formError = 'This position belongs to an active public Expert. Mark that profile On Leave or Former before assigning it to another account.';
                        } elseif ($primaryAssignmentCount > 1) {
                            $db->rollBack();
                            $formError = 'This account has multiple permanent positions. Correct the assignments before continuing.';
                        } elseif ($isGroupLeaderAssignment
                            && !in_array($assignmentDirectorateId, $currentLeadershipDirectorateIds, true)) {
                            $db->rollBack();
                            $formError = 'You can assign positions only within your Group Leader directorates.';
                        } elseif ($isGroupLeaderAssignment && !$expertHasPositionInAssignmentDirectorate) {
                            $db->rollBack();
                            $formError = 'Select an Expert already assigned within this directorate.';
                        } elseif ($isGroupLeaderAssignment && $primaryAssignmentCount < 1) {
                            $db->rollBack();
                            $formError = 'Only Experts with an employed position can receive an additional duty assignment.';
                        } elseif ($assignmentType === 'primary'
                            && (int) $positionAssignment['directorate_id'] !== $homeDirectorateId) {
                            $db->rollBack();
                            $formError = 'The employed position must belong to the expert account’s home directorate.';
                        } elseif (
                            ($primaryAssignmentCount === 0 && $assignmentType !== 'primary')
                            || ($primaryAssignmentCount > 0 && $assignmentType === 'primary')
                        ) {
                            $db->rollBack();
                            $formError = $primaryAssignmentCount === 0
                                ? 'The first position assigned to an account must be its permanent position.'
                                : 'This account already has a permanent position. Choose an official position or additional duty.';
                        } else {
                            $existingPositionAssignment = $db->prepare(
                                'SELECT user_id FROM expert_account_position_assignments
                                 WHERE position_assignment_id = :id AND ended_at IS NULL
                                 FOR UPDATE'
                            );
                            $existingPositionAssignment->execute([':id' => $positionAssignmentId]);
                            $existingUserId = $existingPositionAssignment->fetchColumn();
                            if ($existingUserId !== false) {
                                $db->rollBack();
                                $formError = (int) $existingUserId === $userId
                                    ? 'This position is already assigned to this account.'
                                    : 'This directorate position is already assigned to another account.';
                            } else {
                                $insertAccountPosition = $db->prepare(
                                    "INSERT INTO expert_account_position_assignments
                                        (user_id, position_assignment_id, assignment_type, has_assignment_letter)
                                     VALUES (:user_id, :position_assignment_id, :assignment_type, :has_assignment_letter)"
                                );
                                $insertAccountPosition->execute([
                                    ':user_id' => $userId,
                                    ':position_assignment_id' => $positionAssignmentId,
                                    ':assignment_type' => $assignmentType,
                                    ':has_assignment_letter' => $assignmentType === 'delegated' ? 1 : 0,
                                ]);
                                if ($assignmentType === 'primary') {
                                    $updateHomePosition = $db->prepare(
                                        'UPDATE users
                                         SET directorate_id = :directorate_id, expert_position = :position_name
                                         WHERE id = :id'
                                    );
                                    $updateHomePosition->execute([
                                        ':directorate_id' => $directorateId,
                                        ':position_name' => $positionAssignment['position_name'],
                                        ':id' => $userId,
                                    ]);
                                }
                                $db->commit();
                                logAudit(
                                    'Assigned Position to Expert Account',
                                    'expert_account_position_assignments',
                                    (int) $db->lastInsertId(),
                                    'Assigned ' . $positionAssignment['position_name'] . ' under '
                                        . ($directorates[(int) $positionAssignment['directorate_id']] ?? 'a directorate')
                                        . ' to expert account ' . $userId
                                );
                                setFlash(
                                    'success',
                                    $assignmentType === 'primary'
                                        ? 'Permanent position assigned to the expert account.'
                                        : ($assignmentType === 'official'
                                            ? 'Official position assigned to the expert account.'
                                            : 'Additional duty assigned to the expert account.')
                                );
                                header('Location: expert-accounts.php');
                                exit;
                            }
                        }
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    $formError = 'This directorate position is already assigned to another account.';
                } else {
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'remove_user_position') {
        if (!$isSuperAdmin) {
            http_response_code(403);
            exit('Only the super administrator can remove account positions.');
        }
        $accountPositionId = filter_var($_POST['account_position_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($accountPositionId === false) {
            $formError = 'Select a valid account position assignment.';
        } else {
            $accountPositionStatement = $db->prepare(
                'SELECT user_id, assignment_type FROM expert_account_position_assignments WHERE id = :id LIMIT 1'
            );
            $accountPositionStatement->execute([':id' => (int) $accountPositionId]);
            $accountPosition = $accountPositionStatement->fetch();
            if (!$accountPosition) {
                $formError = 'That account position assignment could not be found.';
            } else {
                $assignedUserId = (int) $accountPosition['user_id'];
                try {
                    $db->beginTransaction();
                    $lockAccount = $db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
                    $lockAccount->execute([':id' => $assignedUserId]);
                    if ($lockAccount->fetchColumn() === false) {
                        $db->rollBack();
                        $formError = 'That expert account could not be found.';
                    } else {
                        $lockedAssignment = $db->prepare(
                            'SELECT id, assignment_type, ended_at FROM expert_account_position_assignments
                             WHERE id = :id AND user_id = :user_id
                             FOR UPDATE'
                        );
                        $lockedAssignment->execute([
                            ':id' => (int) $accountPositionId,
                            ':user_id' => $assignedUserId,
                        ]);
                        $lockedAssignmentRow = $lockedAssignment->fetch();
                        if (!$lockedAssignmentRow) {
                            $db->rollBack();
                            $formError = 'That account position assignment could not be found.';
                        } else {
                            $endReason = is_string($_POST['end_reason'] ?? null)
                                ? trim($_POST['end_reason'])
                                : '';
                            if ($endReason === '' || mb_strlen($endReason) > 255) {
                                $db->rollBack();
                                setFlash('danger', 'Enter an assignment end reason of no more than 255 characters.');
                                header('Location: expert-accounts.php');
                                exit;
                            }
                            if ($lockedAssignmentRow['ended_at'] !== null) {
                                $db->rollBack();
                                setFlash('warning', 'This position assignment has already ended.');
                                header('Location: expert-accounts.php');
                                exit;
                            }
                            $endAccountPosition = $db->prepare(
                                'UPDATE expert_account_position_assignments
                                 SET ended_at = NOW(), ended_by = :ended_by, end_reason = :end_reason
                                 WHERE id = :id AND user_id = :user_id AND ended_at IS NULL'
                            );
                            $endAccountPosition->execute([
                                ':ended_by' => (int) $currentUser['id'],
                                ':end_reason' => $endReason,
                                ':id' => (int) $accountPositionId,
                                ':user_id' => $assignedUserId,
                            ]);
                            if ($endAccountPosition->rowCount() !== 1) {
                                $db->rollBack();
                                setFlash('warning', 'This position assignment has already ended or changed.');
                                header('Location: expert-accounts.php');
                                exit;
                            }
                            $remainingAssignments = $db->prepare(
                                'SELECT eapa.id, eapa.assignment_type, epa.directorate_id, epa.position_name
                                 FROM expert_account_position_assignments eapa
                                 JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
                                 WHERE eapa.user_id = :user_id AND eapa.ended_at IS NULL
                                 ORDER BY CASE eapa.assignment_type
                                              WHEN \'primary\' THEN 0
                                              WHEN \'official\' THEN 1
                                              ELSE 2
                                          END,
                                          eapa.created_at ASC, eapa.id ASC'
                            );
                            $remainingAssignments->execute([':user_id' => $assignedUserId]);
                            $remainingPositions = $remainingAssignments->fetchAll();
                            if ($lockedAssignmentRow['assignment_type'] === 'primary' && $remainingPositions) {
                                $promotedPosition = $remainingPositions[0];
                                if ($promotedPosition['assignment_type'] !== 'primary') {
                                    $promoteAssignment = $db->prepare(
                                        "UPDATE expert_account_position_assignments
                                         SET assignment_type = 'primary'
                                        WHERE id = :id AND user_id = :user_id AND ended_at IS NULL"
                                    );
                                    $promoteAssignment->execute([
                                        ':id' => (int) $promotedPosition['id'],
                                        ':user_id' => $assignedUserId,
                                    ]);
                                }
                                $updateHomePosition = $db->prepare(
                                    'UPDATE users
                                     SET directorate_id = :directorate_id, expert_position = :position_name
                                     WHERE id = :user_id'
                                );
                                $updateHomePosition->execute([
                                    ':directorate_id' => (int) $promotedPosition['directorate_id'],
                                    ':position_name' => $promotedPosition['position_name'],
                                    ':user_id' => $assignedUserId,
                                ]);
                            } elseif ($lockedAssignmentRow['assignment_type'] === 'primary') {
                                $clearHomePosition = $db->prepare(
                                    'UPDATE users SET expert_position = NULL WHERE id = :user_id'
                                );
                                $clearHomePosition->execute([':user_id' => $assignedUserId]);
                            }
                            $db->commit();
                            logAudit(
                                'Ended Position Assignment',
                                'expert_account_position_assignments',
                                (int) $accountPositionId,
                                'Ended position assignment for expert account ' . $assignedUserId . ': ' . $endReason
                            );
                            setFlash('success', 'Position assignment ended, retained in history, and made available for reassignment.');
                            header('Location: expert-accounts.php');
                            exit;
                        }
                    }
                } catch (PDOException $exception) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'add_expert_role_to_group_leader') {
        if (!$canCreateAccounts) {
            http_response_code(403);
            exit('You cannot add the Expert role to accounts.');
        }
        foreach (array_keys($leaderAccountValues) as $field) {
            $value = $_POST[$field] ?? '';
            $leaderAccountValues[$field] = is_string($value) ? trim($value) : '';
        }
        $leaderAccountId = ctype_digit($leaderAccountValues['leader_account_id'])
            ? (int) $leaderAccountValues['leader_account_id']
            : 0;
        $leaderExpertProfileId = ctype_digit($leaderAccountValues['expert_profile_id'])
            ? (int) $leaderAccountValues['expert_profile_id']
            : 0;
        $leaderExpertProfile = $leaderExpertProfileId > 0
            ? getPublicExpertProfileForAccountCreation($db, $leaderExpertProfileId)
            : null;
        $leaderProfileDirectorateId = $leaderExpertProfile
            ? array_search($leaderExpertProfile['department'], $directorates, true)
            : false;
        if ($leaderAccountId < 1 || !$leaderExpertProfile) {
            $formError = 'Select an existing Group Leader account and an eligible public Expert profile.';
        } elseif ($leaderProfileDirectorateId === false
            || (normalizeExpertProfilePosition($leaderExpertProfile['job_title']) !== 'Group Leader'
                && !in_array(
                    normalizeExpertProfilePosition($leaderExpertProfile['job_title']),
                    getExpertPositionsForServiceDirectorate((int) $leaderProfileDirectorateId),
                    true
                ))) {
            $formError = 'The selected public Expert profile has an unsupported directorate or position.';
        } else {
            $expertRoleStatement = $db->prepare("SELECT id FROM roles WHERE role_name = 'expert_contributor' LIMIT 1");
            $expertRoleStatement->execute();
            $expertRoleId = $expertRoleStatement->fetchColumn();
            if ($expertRoleId === false) {
                throw new RuntimeException('The expert_contributor role is missing.');
            }

            try {
                $db->beginTransaction();
                $leaderStatement = $db->prepare(
                    'SELECT id, username, directorate_id, expert_id, status
                     FROM users
                     WHERE id = :id
                     FOR UPDATE'
                );
                $leaderStatement->execute([':id' => $leaderAccountId]);
                $leaderAccount = $leaderStatement->fetch();
                $leaderRolesStatement = $db->prepare(
                    'SELECT r.role_name
                     FROM user_roles ur
                     JOIN roles r ON r.id = ur.role_id
                     WHERE ur.user_id = :user_id'
                );
                $leaderRolesStatement->execute([':user_id' => $leaderAccountId]);
                $leaderRoles = $leaderRolesStatement->fetchAll(PDO::FETCH_COLUMN);
                $activePositionCount = $db->prepare(
                    'SELECT COUNT(*)
                     FROM expert_account_position_assignments
                     WHERE user_id = :user_id AND ended_at IS NULL'
                );
                $activePositionCount->execute([':user_id' => $leaderAccountId]);
                $hasActivePositions = (int) $activePositionCount->fetchColumn() > 0;
                $lockedLeaderProfile = getPublicExpertProfileForAccountCreation(
                    $db,
                    $leaderExpertProfileId,
                    true
                );
                $hasOtherActiveExpertProfile = false;
                if ($lockedLeaderProfile) {
                    $activePositionProfileStatement = $db->prepare(
                        "SELECT id
                         FROM experts
                         WHERE department = :department
                           AND job_title = :position_name
                           AND status = 'active'
                           AND (end_date IS NULL OR end_date >= CURRENT_DATE)
                         FOR UPDATE"
                    );
                    $activePositionProfileStatement->execute([
                        ':department' => $lockedLeaderProfile['department'],
                        ':position_name' => $lockedLeaderProfile['job_title'],
                    ]);
                    foreach ($activePositionProfileStatement->fetchAll(PDO::FETCH_COLUMN) as $activeProfileId) {
                        if ((int) $activeProfileId !== $leaderExpertProfileId) {
                            $hasOtherActiveExpertProfile = true;
                            break;
                        }
                    }
                }

                if (!$leaderAccount
                    || $leaderAccount['status'] !== 'active'
                    || $leaderAccount['expert_id'] !== null
                    || !in_array('directorate_officer', $leaderRoles, true)
                    || in_array('expert_contributor', $leaderRoles, true)
                    || $hasActivePositions
                    || !$lockedLeaderProfile
                    || $lockedLeaderProfile['department'] !== $leaderExpertProfile['department']
                    || $lockedLeaderProfile['job_title'] !== $leaderExpertProfile['job_title']) {
                    $db->rollBack();
                    $formError = 'The selected account or public Expert profile is no longer eligible. Refresh and try again.';
                } elseif ($hasOtherActiveExpertProfile) {
                    $db->rollBack();
                    $formError = 'Another active Expert already occupies this position. Mark that profile On Leave or Former before assigning it to this account.';
                } elseif (!isset($directorates[(int) $leaderAccount['directorate_id']])) {
                    $db->rollBack();
                    $formError = 'The selected Group Leader account has no valid home directorate.';
                } elseif ((int) $leaderAccount['directorate_id'] !== (int) $leaderProfileDirectorateId) {
                    $db->rollBack();
                    $formError = 'The public Expert profile must belong to the Group Leader account’s home directorate.';
                } else {
                    $positionStatement = $db->prepare(
                        'SELECT id, directorate_id, position_name
                         FROM expert_position_assignments
                         WHERE directorate_id = :directorate_id
                           AND position_name = :position_name
                         FOR UPDATE'
                    );
                    $positionStatement->execute([
                        ':directorate_id' => (int) $leaderProfileDirectorateId,
                        ':position_name' => $lockedLeaderProfile['job_title'],
                    ]);
                    $positionAssignment = $positionStatement->fetch();
                    if (!$positionAssignment) {
                        $db->rollBack();
                        $formError = 'The selected public Expert profile position is not available in the directorate position catalog.';
                    } else {
                        $positionAssignmentId = (int) $positionAssignment['id'];
                        $occupiedPosition = $db->prepare(
                            'SELECT user_id
                             FROM expert_account_position_assignments
                             WHERE position_assignment_id = :position_assignment_id AND ended_at IS NULL
                             FOR UPDATE'
                        );
                        $occupiedPosition->execute([':position_assignment_id' => $positionAssignmentId]);
                        if ($occupiedPosition->fetchColumn() !== false) {
                            $db->rollBack();
                            $formError = 'The selected employed position is already assigned to another account.';
                        } else {
                            $addExpertRole = $db->prepare(
                                'INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)'
                            );
                            $addExpertRole->execute([
                                ':user_id' => $leaderAccountId,
                                ':role_id' => (int) $expertRoleId,
                            ]);
                            $updateHomePosition = $db->prepare(
                                'UPDATE users
                                 SET expert_id = :expert_id, expert_position = :position_name
                                 WHERE id = :id'
                            );
                            $updateHomePosition->execute([
                                ':expert_id' => $leaderExpertProfileId,
                                ':position_name' => $positionAssignment['position_name'],
                                ':id' => $leaderAccountId,
                            ]);
                            $addPrimaryPosition = $db->prepare(
                                "INSERT INTO expert_account_position_assignments
                                    (user_id, position_assignment_id, assignment_type, has_assignment_letter)
                                 VALUES (:user_id, :position_assignment_id, 'primary', 0)"
                            );
                            $addPrimaryPosition->execute([
                                ':user_id' => $leaderAccountId,
                                ':position_assignment_id' => $positionAssignmentId,
                            ]);
                            $db->commit();
                            logAudit(
                                'Added Expert Role to Group Leader Account',
                                'users',
                                $leaderAccountId,
                                'Linked public Expert profile #' . $leaderExpertProfileId
                                    . ' and added Expert role to ' . $leaderAccount['username']
                            );
                            setFlash('success', 'Public Expert profile linked and Expert role added to the existing Group Leader login.');
                            header('Location: expert-accounts.php');
                            exit;
                        }
                    }
                }
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                    $formError = 'That Group Leader account, public Expert profile, or position was updated by another administrator. Refresh and try again.';
                } else {
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'create_account') {
        if (!$canCreateAccounts) {
            http_response_code(403);
            exit('You cannot create expert accounts.');
        }
        $rawEmail = $_POST['email'] ?? '';
        $formValues['email'] = is_string($rawEmail) ? trim($rawEmail) : '';
        $rawExpertProfileId = $_POST['expert_profile_id'] ?? '';
        $formValues['expert_profile_id'] = is_scalar($rawExpertProfileId)
            ? trim((string) $rawExpertProfileId)
            : '';
        $expertProfileId = ctype_digit($formValues['expert_profile_id'])
            ? (int) $formValues['expert_profile_id']
            : 0;
        $expertProfile = $expertProfileId > 0
            ? getPublicExpertProfileForAccountCreation($db, $expertProfileId)
            : null;
        $accountDirectorateId = $expertProfile
            ? array_search($expertProfile['department'], $directorates, true)
            : false;
        $formValues['full_name'] = $expertProfile['full_name'] ?? '';
        $formValues['directorate_id'] = $accountDirectorateId === false
            ? ''
            : (string) $accountDirectorateId;
        $formValues['employed_position'] = normalizeExpertProfilePosition((string) ($expertProfile['job_title'] ?? ''));
        $assignAsGroupLeader = $formValues['employed_position'] === 'Group Leader';
        $groupLeaderDirectorateId = $accountDirectorateId;
        if (!$expertProfile) {
            $formError = 'Select an unlinked Expert profile that is currently posted on the public Experts page.';
        } elseif ($accountDirectorateId === false) {
            $formError = 'This Expert profile is not assigned to a supported directorate.';
        } elseif (!$assignAsGroupLeader && !in_array(
            $formValues['employed_position'],
            getExpertPositionsForServiceDirectorate((int) $accountDirectorateId),
            true
        )) {
            $formError = 'This Expert profile has an unsupported employed position.';
        } elseif (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) || strlen($formValues['email']) > 120) {
            $formError = 'Enter a valid email address of no more than 120 characters.';
        } elseif ($assignAsGroupLeader && !$canManageDirectorateLeaders) {
            $formError = 'You cannot create a Group Leader account.';
        } else {
            $formValues['username'] = generateExpertUsername($db);
            $roleStatement = $db->prepare("SELECT id FROM roles WHERE role_name = 'expert_contributor' LIMIT 1");
            $roleStatement->execute();
            $roleId = $roleStatement->fetchColumn();
            if ($roleId === false) {
                throw new RuntimeException('The expert_contributor role is missing.');
            }
            $groupLeaderRoleId = null;
            if ($assignAsGroupLeader) {
                $groupLeaderRoleStatement = $db->prepare("SELECT id FROM roles WHERE role_name = 'directorate_officer' LIMIT 1");
                $groupLeaderRoleStatement->execute();
                $groupLeaderRoleId = $groupLeaderRoleStatement->fetchColumn();
                if ($groupLeaderRoleId === false) {
                    throw new RuntimeException('The directorate_officer role is missing. Apply the directorate accounts migration.');
                }
            }

            $password = generateExpertPassword();
            $positionAssignmentId = 0;
            $groupLeaderAssignmentId = 0;
            try {
                $db->beginTransaction();
                $lockedExpertProfile = getPublicExpertProfileForAccountCreation($db, $expertProfileId, true);
                $activePositionProfileStatement = $db->prepare(
                    "SELECT id
                     FROM experts
                     WHERE department = :department
                       AND job_title = :position_name
                       AND status = 'active'
                         AND (end_date IS NULL OR end_date >= CURRENT_DATE)
                     FOR UPDATE"
                );
                $activePositionProfileStatement->execute([
                    ':department' => $expertProfile['department'],
                    ':position_name' => $expertProfile['job_title'],
                ]);
                $occupiedByAnotherActiveProfile = false;
                foreach ($activePositionProfileStatement->fetchAll(PDO::FETCH_COLUMN) as $activeProfileId) {
                    if ((int) $activeProfileId !== $expertProfileId) {
                        $occupiedByAnotherActiveProfile = true;
                        break;
                    }
                }
                if (!$lockedExpertProfile
                    || $lockedExpertProfile['department'] !== $expertProfile['department']
                    || $lockedExpertProfile['job_title'] !== $expertProfile['job_title']) {
                    $db->rollBack();
                    $formError = 'That public Expert profile changed or was linked to an account. Refresh and try again.';
                } elseif ($occupiedByAnotherActiveProfile) {
                    $db->rollBack();
                    $formError = 'Another active Expert already occupies this position. Mark that profile On Leave or Former before creating an account for a successor.';
                } else {
                    $expertProfile = $lockedExpertProfile;
                    $formValues['full_name'] = $expertProfile['full_name'];
                    $positionStatement = $db->prepare(
                        'SELECT id
                         FROM expert_position_assignments
                         WHERE directorate_id = :directorate_id
                           AND position_name = :position_name
                         FOR UPDATE'
                    );
                    $positionStatement->execute([
                        ':directorate_id' => $accountDirectorateId,
                        ':position_name' => $formValues['employed_position'],
                    ]);
                    $positionAssignmentId = $positionStatement->fetchColumn();
                    if ($positionAssignmentId === false) {
                        $db->rollBack();
                        $formError = 'The selected Expert profile position is not available in the directorate position catalog.';
                    } else {
                        $positionAssignmentId = (int) $positionAssignmentId;
                        $existingAccountAssignment = $db->prepare(
                            'SELECT user_id FROM expert_account_position_assignments
                             WHERE position_assignment_id = :id AND ended_at IS NULL
                             FOR UPDATE'
                        );
                        $existingAccountAssignment->execute([':id' => $positionAssignmentId]);
                        if ($existingAccountAssignment->fetchColumn() !== false) {
                            $db->rollBack();
                            $formError = 'The selected Expert profile position is already occupied by another account.';
                        } else {
                            $groupLeaderPositionIsInUse = false;
                            if ($assignAsGroupLeader) {
                                $activeLeaderStatement = $db->prepare(
                                    'SELECT user_id
                                     FROM directorate_leadership_assignments
                                     WHERE active_directorate_id = :directorate_id
                                     FOR UPDATE'
                                );
                                $activeLeaderStatement->execute([':directorate_id' => $groupLeaderDirectorateId]);
                                $groupLeaderPositionIsInUse = $activeLeaderStatement->fetchColumn() !== false;
                            }
                            if ($groupLeaderPositionIsInUse) {
                                $db->rollBack();
                                $formError = 'That directorate already has an active Group Leader.';
                            } else {
                                $statement = $db->prepare(
                                    "INSERT INTO users (
                                        username, email, password_hash, full_name, directorate_id,
                                        expert_id, expert_position, status
                                     ) VALUES (
                                        :username, :email, :password_hash, :full_name, :directorate_id,
                                        :expert_id, :expert_position, 'active'
                                     )"
                                );
                                $statement->execute([
                                    ':username' => $formValues['username'],
                                    ':email' => $formValues['email'],
                                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                                    ':full_name' => $formValues['full_name'],
                                    ':directorate_id' => $accountDirectorateId,
                                    ':expert_id' => $expertProfileId,
                                    ':expert_position' => $formValues['employed_position'],
                                ]);
                                $userId = (int) $db->lastInsertId();
                                $roleAssignment = $db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
                                $roleAssignment->execute([':user_id' => $userId, ':role_id' => (int) $roleId]);
                                $accountPositionAssignment = $db->prepare(
                                    "INSERT INTO expert_account_position_assignments
                                        (user_id, position_assignment_id, assignment_type)
                                     VALUES (:user_id, :position_assignment_id, 'primary')"
                                );
                                $accountPositionAssignment->execute([
                                    ':user_id' => $userId,
                                    ':position_assignment_id' => $positionAssignmentId,
                                ]);
                                if ($assignAsGroupLeader) {
                                    $groupLeaderRoleAssignment = $db->prepare(
                                        'INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)'
                                    );
                                    $groupLeaderRoleAssignment->execute([
                                        ':user_id' => $userId,
                                        ':role_id' => (int) $groupLeaderRoleId,
                                    ]);
                                    $leadershipAssignment = $db->prepare(
                                        'INSERT INTO directorate_leadership_assignments (user_id, directorate_id)
                                         VALUES (:user_id, :directorate_id)'
                                    );
                                    $leadershipAssignment->execute([
                                        ':user_id' => $userId,
                                        ':directorate_id' => $groupLeaderDirectorateId,
                                    ]);
                                    $groupLeaderAssignmentId = (int) $db->lastInsertId();
                                }
                                $db->commit();

                                logAudit(
                                    'Created Expert Account',
                                    'users',
                                    $userId,
                                    'Created account ' . $formValues['username'] . ' for public Expert profile #' . $expertProfileId
                                );
                                if ($assignAsGroupLeader) {
                                    logAudit(
                                        'Assigned Expert as Directorate Group Leader',
                                        'directorate_leadership_assignments',
                                        $groupLeaderAssignmentId,
                                        'Assigned ' . $formValues['username'] . ' to ' . $directorates[$groupLeaderDirectorateId]
                                    );
                                }
                                setFlash(
                                    'success',
                                    $assignAsGroupLeader
                                        ? 'Expert account created and assigned as Group Leader in ' . $directorates[$groupLeaderDirectorateId] . '.'
                                        : 'Expert account created and linked to the public Expert profile.'
                                );
                                $_SESSION['expert_credentials_once'] = [
                                    'username' => $formValues['username'],
                                    'password' => $password,
                                ];
                                header('Location: expert-accounts.php');
                                exit;
                            }
                        }
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    $linkedProfileStatement = $db->prepare(
                        'SELECT 1 FROM users WHERE expert_id = :expert_id LIMIT 1'
                    );
                    $linkedProfileStatement->execute([':expert_id' => $expertProfileId]);
                    $expertProfileConflict = $linkedProfileStatement->fetchColumn() !== false;
                    $positionIsInUse = false;
                    if ($isSuperAdmin && $positionAssignmentId > 0) {
                        $positionInUseStatement = $db->prepare(
                            'SELECT user_id FROM expert_account_position_assignments
                             WHERE position_assignment_id = :id AND ended_at IS NULL LIMIT 1'
                        );
                        $positionInUseStatement->execute([':id' => $positionAssignmentId]);
                        $positionIsInUse = $positionInUseStatement->fetchColumn() !== false;
                    }
                    $usernameConflictStatement = $db->prepare(
                        'SELECT 1 FROM users WHERE username = :username LIMIT 1'
                    );
                    $usernameConflictStatement->execute([':username' => $formValues['username']]);
                    $usernameConflict = $usernameConflictStatement->fetchColumn() !== false;
                    $groupLeaderPositionIsInUse = false;
                    if ($assignAsGroupLeader) {
                    $groupLeaderPositionStatement = $db->prepare(
                        'SELECT user_id FROM directorate_leadership_assignments
                         WHERE active_directorate_id = :directorate_id LIMIT 1'
                    );
                    $groupLeaderPositionStatement->execute([':directorate_id' => $groupLeaderDirectorateId]);
                    $groupLeaderPositionIsInUse = $groupLeaderPositionStatement->fetchColumn() !== false;
                    }
                    $formError = $expertProfileConflict
                        ? 'That public Expert profile already has an account.'
                        : ($positionIsInUse
                            ? 'That position has already been assigned. Refresh and try again.'
                            : ($groupLeaderPositionIsInUse
                                ? 'That directorate already has an active Group Leader.'
                                : ($usernameConflict
                                    ? 'A generated username was claimed by another request. Please submit again to generate a new one.'
                                    : 'That email address is already in use.')));
                } else {
                    throw $exception;
                }
            }
        }
    } elseif (in_array($action, ['reset_password', 'delete_account'], true)) {
        if ($action === 'delete_account' ? !$canDeleteAccounts : !$canManageAccounts) {
            http_response_code(403);
            exit($action === 'delete_account'
                ? 'Only an administrator can delete expert accounts.'
                : 'Only the super administrator can modify expert accounts.');
        }

        $accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($accountId === false) {
            $formError = 'Select a valid expert account.';
        } else {
            $accountStatement = $db->prepare(
                "SELECT u.id, u.username, u.email, u.full_name, u.directorate_id, u.status
                 FROM users u
                 JOIN user_roles ur ON ur.user_id = u.id
                 JOIN roles r ON r.id = ur.role_id
                 WHERE u.id = :id AND r.role_name = 'expert_contributor'
                 LIMIT 1"
            );
            $accountStatement->execute([':id' => (int) $accountId]);
            $account = $accountStatement->fetch();
            if (!$account) {
                $formError = 'That expert account could not be found.';
            } elseif ($action === 'reset_password') {
                $password = generateExpertPassword();
                $resetStatement = $db->prepare('UPDATE users SET password_hash = :password_hash, failed_login_attempts = 0, login_lockout_until = NULL WHERE id = :id');
                $resetStatement->execute([
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':id' => (int) $account['id'],
                ]);
                logAudit('Reset Expert Account Password', 'users', (int) $account['id'], 'Reset password for ' . $account['username']);
                $_SESSION['expert_credentials_once'] = ['username' => $account['username'], 'password' => $password];
                header('Location: expert-accounts.php');
                exit;
            } elseif ($action === 'delete_account') {
                if ((int) $account['id'] === (int) $currentUser['id']) {
                    setFlash('danger', 'You cannot delete the account you are currently using.');
                    header('Location: expert-accounts.php');
                    exit;
                }
                try {
                    $db->beginTransaction();
                    $accountLock = $db->prepare(
                        "SELECT u.id,
                                EXISTS (
                                    SELECT 1
                                    FROM user_roles ur
                                    JOIN roles r ON r.id = ur.role_id
                                    WHERE ur.user_id = u.id AND r.role_name = 'expert_contributor'
                                ) AS is_expert,
                                EXISTS (
                                    SELECT 1
                                    FROM user_roles ur
                                    JOIN roles r ON r.id = ur.role_id
                                    WHERE ur.user_id = u.id
                                      AND r.role_name IN ('super_admin', 'office_admin')
                                ) AS has_admin_role
                         FROM users u
                         WHERE u.id = :id
                         FOR UPDATE"
                    );
                    $accountLock->execute([':id' => (int) $account['id']]);
                    $lockedAccount = $accountLock->fetch();
                    if (!$lockedAccount || !(int) $lockedAccount['is_expert']) {
                        $db->rollBack();
                        setFlash('danger', 'That Expert account no longer exists or no longer has the Expert role.');
                        header('Location: expert-accounts.php');
                        exit;
                    }
                    if ((int) $lockedAccount['has_admin_role'] > 0) {
                        $db->rollBack();
                        setFlash('danger', 'Accounts with Super Admin or Office Admin access cannot be permanently deleted here.');
                        header('Location: expert-accounts.php');
                        exit;
                    }

                    $deletePositionAssignments = $db->prepare(
                        'DELETE FROM expert_account_position_assignments WHERE user_id = :user_id'
                    );
                    $deletePositionAssignments->execute([':user_id' => (int) $account['id']]);
                    $deleteLeadershipAssignments = $db->prepare(
                        'DELETE FROM directorate_leadership_assignments WHERE user_id = :user_id'
                    );
                    $deleteLeadershipAssignments->execute([':user_id' => (int) $account['id']]);
                    $deleteAccount = $db->prepare(
                        'DELETE FROM users WHERE id = :id'
                    );
                    $deleteAccount->execute([':id' => (int) $account['id']]);
                    if ($deleteAccount->rowCount() !== 1) {
                        $db->rollBack();
                        throw new RuntimeException('The Expert account could not be deleted.');
                    }
                    $db->commit();
                } catch (Throwable $exception) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    throw $exception;
                }
                logAudit(
                    'Removed Expert Account',
                    'users',
                    (int) $account['id'],
                    'Removed Expert login ' . $account['username']
                        . '; retained the public Expert profile and service request records.'
                );
                setFlash('success', 'Expert account removed. Its login, positions, and Group Leader assignments were removed; the public Expert profile and service requests were retained.');
                header('Location: expert-accounts.php');
                exit;
            }
        }
    }
}

$accountQuery = "SELECT u.id, u.username, u.email, u.full_name, u.directorate_id,
                        (SELECT COUNT(*)
                         FROM expert_account_position_assignments eapa
                         WHERE eapa.user_id = u.id AND eapa.ended_at IS NULL) AS assigned_position_count,
                        (SELECT COUNT(*)
                         FROM expert_account_position_assignments eapa
                         WHERE eapa.user_id = u.id AND eapa.ended_at IS NULL AND eapa.assignment_type = 'primary') AS primary_position_count,
                        u.status, u.created_at
                 FROM users u
                 JOIN user_roles ur ON ur.user_id = u.id
                 JOIN roles r ON r.id = ur.role_id
                 WHERE r.role_name = 'expert_contributor'";
$accountParameters = [];
if ($isDirectorateOfficer) {
    $accountDirectorateParameters = [];
    $createAccountDirectoratePlaceholders = static function (string $prefix) use ($currentLeadershipDirectorateIds, &$accountDirectorateParameters): string {
        $placeholders = [];
        foreach ($currentLeadershipDirectorateIds as $index => $id) {
            $placeholder = ':' . $prefix . $index;
            $placeholders[] = $placeholder;
            $accountDirectorateParameters[$placeholder] = $id;
        }

        return implode(', ', $placeholders);
    };
    $homeDirectorates = $createAccountDirectoratePlaceholders('home_directorate_');
    $assignedDirectorates = $createAccountDirectoratePlaceholders('assigned_directorate_');
    $accountQuery .= ' AND (
        (
            u.directorate_id IN (' . $homeDirectorates . ')
        )
        OR EXISTS (
            SELECT 1
            FROM expert_account_position_assignments eapa
            JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
            WHERE eapa.user_id = u.id
              AND eapa.ended_at IS NULL
              AND epa.directorate_id IN (' . $assignedDirectorates . ')
        )
    )';
    $accountParameters = $accountDirectorateParameters;
} elseif (hasRole('expert_contributor')) {
    $accountQuery .= ' AND u.id = :user_id';
    $accountParameters[':user_id'] = (int) ($currentUser['id'] ?? 0);
}
$accountQuery .= ' ORDER BY u.created_at DESC, u.id DESC';
$accountStatement = $db->prepare($accountQuery);
$accountStatement->execute($accountParameters);
$accounts = $accountStatement->fetchAll();
$currentExpertAccount = null;
if (hasRole('expert_contributor')) {
    foreach ($accounts as $account) {
        if ((int) $account['id'] === (int) ($currentUser['id'] ?? 0)) {
            $currentExpertAccount = $account;
            break;
        }
    }
}

$positionAssignmentStatement = $db->query(
    'SELECT epa.id, epa.directorate_id, epa.position_name,
            u.full_name AS account_name,
            eapa.assignment_type AS account_assignment_type
     FROM expert_position_assignments epa
     LEFT JOIN expert_account_position_assignments eapa
       ON eapa.position_assignment_id = epa.id AND eapa.ended_at IS NULL
     LEFT JOIN users u ON u.id = eapa.user_id
     ORDER BY epa.directorate_id ASC, epa.position_name ASC'
);
$positionAssignments = $positionAssignmentStatement->fetchAll();
$positionAssignments = array_values(array_filter(
    $positionAssignments,
    static fn (array $position): bool => isset($directorates[(int) $position['directorate_id']])
));
$accountPositionAssignmentQuery =
    'SELECT eapa.id, eapa.user_id, eapa.assignment_type, eapa.has_assignment_letter,
            eapa.created_at, eapa.ended_at, eapa.end_reason,
            epa.directorate_id, epa.position_name
     FROM expert_account_position_assignments eapa
     JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id';
$accountPositionAssignmentParameters = [];
$accountPositionAssignmentQuery .= " ORDER BY eapa.user_id ASC, (eapa.ended_at IS NULL) DESC, (eapa.assignment_type = 'primary') DESC, (eapa.assignment_type = 'official') DESC, epa.directorate_id ASC, epa.position_name ASC";
$accountPositionAssignmentStatement = $db->prepare($accountPositionAssignmentQuery);
$accountPositionAssignmentStatement->execute($accountPositionAssignmentParameters);
$accountPositionAssignmentsByUser = [];
foreach ($accountPositionAssignmentStatement->fetchAll() as $accountPositionAssignment) {
    if (!isset($directorates[(int) $accountPositionAssignment['directorate_id']])) {
        continue;
    }
    $accountPositionAssignmentsByUser[(int) $accountPositionAssignment['user_id']][] = $accountPositionAssignment;
}

$userPositionAccount = null;
$selectedAssignmentUserId = ctype_digit($userPositionValues['user_id'])
    ? (int) $userPositionValues['user_id']
    : 0;
if ($selectedAssignmentUserId > 0 && $canAssignAccountPositions) {
    $userPositionAccount = getExpertAccountForPositionAssignment(
        $db,
        $selectedAssignmentUserId
    );
}
$userPositionDirectorateId = (int) ($userPositionAccount['directorate_id'] ?? 0);
$userPositionAccountAssignments = $userPositionAccount
    ? ($accountPositionAssignmentsByUser[(int) $userPositionAccount['id']] ?? [])
    : [];
$userPositionHasPermanent = (bool) array_filter(
    $userPositionAccountAssignments,
    static fn (array $position): bool => $position['assignment_type'] === 'primary' && $position['ended_at'] === null
);
$userPositionOptions = [];
if ($userPositionAccount && isset($directorates[$userPositionDirectorateId])) {
    $activeDirectoratePlaceholders = [];
    $positionOptionParameters = [];
    foreach (array_keys($directorates) as $index => $activeDirectorateId) {
        $placeholder = ':active_directorate_' . $index;
        $activeDirectoratePlaceholders[] = $placeholder;
        $positionOptionParameters[$placeholder] = (int) $activeDirectorateId;
    }
    $positionOptionQuery = (
        'SELECT epa.id, epa.directorate_id, epa.position_name
         FROM expert_position_assignments epa
         WHERE epa.directorate_id IN (' . implode(', ', $activeDirectoratePlaceholders) . ')
           AND epa.position_name <> \'Group Leader\'
           AND NOT EXISTS (
               SELECT 1
               FROM expert_account_position_assignments eapa
               WHERE eapa.position_assignment_id = epa.id AND eapa.ended_at IS NULL
           )'
    );
    if (!$userPositionHasPermanent) {
        $positionOptionQuery .= ' AND epa.directorate_id = :directorate_id';
        $positionOptionParameters[':directorate_id'] = $userPositionDirectorateId;
    }
    $positionOptionQuery .= ' ORDER BY epa.position_name ASC';
    $userPositionOptionStatement = $db->prepare($positionOptionQuery);
    $userPositionOptionStatement->execute($positionOptionParameters);
    $userPositionOptions = $userPositionOptionStatement->fetchAll();
    $accountExpertProfileId = (int) ($userPositionAccount['expert_id'] ?? 0);
    $userPositionOptions = array_values(array_filter(
        $userPositionOptions,
        static function (array $position) use ($activePublicPositionExpertIds, $accountExpertProfileId): bool {
            $positionKey = (int) $position['directorate_id'] . '|' . $position['position_name'];
            foreach ($activePublicPositionExpertIds[$positionKey] ?? [] as $activeProfileId) {
                if ($activeProfileId !== $accountExpertProfileId) {
                    return false;
                }
            }
            return true;
        }
    ));
}
$activeGroupLeaderDirectorateIds = array_fill_keys(
    array_map(
        'intval',
        $db->query(
            'SELECT directorate_id
             FROM directorate_leadership_assignments
             WHERE ended_at IS NULL'
        )->fetchAll(PDO::FETCH_COLUMN)
    ),
    true
);
$vacantPositionAssignments = array_values(array_filter(
    $positionAssignments,
    static function (array $position) use ($activeGroupLeaderDirectorateIds): bool {
        if (!empty($position['account_name'])) {
            return false;
        }
        return $position['position_name'] !== 'Group Leader'
            || !isset($activeGroupLeaderDirectorateIds[(int) $position['directorate_id']]);
    }
));
$expertProfilePositionLookup = [];
foreach ($vacantPositionAssignments as $position) {
    $positionKey = (int) $position['directorate_id'] . '|' . $position['position_name'];
    $expertProfilePositionLookup[$positionKey] = (int) $position['id'];
}
$availablePublicExpertProfiles = [];
if ($canCreateAccounts) {
    $publicExpertProfiles = $db->query(
        "SELECT e.id, e.full_name, e.job_title, e.department, e.official_email
         FROM experts e
         WHERE (
             (e.status = 'active'
              AND (e.start_date IS NULL OR e.start_date <= CURRENT_DATE)
              AND (e.end_date IS NULL OR e.end_date >= CURRENT_DATE))
             OR e.status = 'on_leave'
         )
           AND NOT EXISTS (
               SELECT 1 FROM users u WHERE u.expert_id = e.id
           )
         ORDER BY e.full_name ASC, e.id ASC"
    )->fetchAll();
    foreach ($publicExpertProfiles as $expertProfile) {
        $profileDirectorateId = array_search($expertProfile['department'], $directorates, true);
        if ($profileDirectorateId === false) {
            continue;
        }
        $normalizedPosition = normalizeExpertProfilePosition($expertProfile['job_title']);
        $isGroupLeaderProfile = $normalizedPosition === 'Group Leader';
        if (!$isGroupLeaderProfile && !in_array(
            $normalizedPosition,
            getExpertPositionsForServiceDirectorate((int) $profileDirectorateId),
            true
        )) {
            continue;
        }
        $positionKey = (int) $profileDirectorateId . '|' . $normalizedPosition;
        $hasOtherActiveExpert = false;
        foreach ($activePublicPositionExpertIds[$positionKey] ?? [] as $activeProfileId) {
            if ($activeProfileId !== (int) $expertProfile['id']) {
                $hasOtherActiveExpert = true;
                break;
            }
        }
        if ($hasOtherActiveExpert) {
            continue;
        }
        if (!isset($expertProfilePositionLookup[$positionKey])) {
            continue;
        }
        $expertProfile['directorate_id'] = (int) $profileDirectorateId;
        $expertProfile['position_assignment_id'] = $expertProfilePositionLookup[$positionKey];
        $availablePublicExpertProfiles[] = $expertProfile;
    }
}
$vacantGroupLeaderDirectorates = [];
if ($canManageDirectorateLeaders) {
    foreach ($directorates as $directorateId => $directorateName) {
        $groupLeaderPositionKey = (int) $directorateId . '|Group Leader';
        if (!isset($activeGroupLeaderDirectorateIds[(int) $directorateId])
            && empty($activePublicPositionExpertIds[$groupLeaderPositionKey])) {
            $vacantGroupLeaderDirectorates[(int) $directorateId] = $directorateName;
        }
    }
}
$assignableExpertAccounts = array_values(array_filter(
    $accounts,
    static fn (array $account): bool => $account['status'] === 'active'
));
$assignableVacantPositionAssignments = array_values(array_filter(
    $vacantPositionAssignments,
    static function (array $position) use ($activePublicPositionExpertIds): bool {
        $positionKey = (int) $position['directorate_id'] . '|' . $position['position_name'];
        return $position['position_name'] !== 'Group Leader'
            && empty($activePublicPositionExpertIds[$positionKey]);
    }
));
if ($isDirectorateOfficer && !$isSuperAdmin) {
    $leadershipDirectorateLookup = array_fill_keys($currentLeadershipDirectorateIds, true);
    $assignableExpertAccounts = array_values(array_filter(
        $accounts,
        static function (array $account) use ($accountPositionAssignmentsByUser, $leadershipDirectorateLookup): bool {
            if ($account['status'] !== 'active' || (int) $account['primary_position_count'] < 1) {
                return false;
            }

            if (isset($leadershipDirectorateLookup[(int) $account['directorate_id']])) {
                return true;
            }

            foreach ($accountPositionAssignmentsByUser[(int) $account['id']] ?? [] as $assignment) {
                if ($assignment['ended_at'] === null
                    && isset($leadershipDirectorateLookup[(int) $assignment['directorate_id']])) {
                    return true;
                }
            }

            return false;
        }
    ));
    $assignableVacantPositionAssignments = array_values(array_filter(
        $assignableVacantPositionAssignments,
        static fn (array $position): bool => isset($leadershipDirectorateLookup[(int) $position['directorate_id']])
    ));
}
$assignableDutyPositionsByDirectorate = [];
if ($canAssignAccountPositions) {
    foreach ($assignableVacantPositionAssignments as $position) {
        $assignableDutyPositionsByDirectorate[(int) $position['directorate_id']]['positions'][] = $position;
    }
}
foreach ($vacantGroupLeaderDirectorates as $directorateId => $directorateName) {
    $assignableDutyPositionsByDirectorate[(int) $directorateId]['group_leader'] = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Experts &amp; Accounts | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; }</style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php if (hasRole('super_admin', 'office_admin')): ?>
        <nav class="nav nav-tabs mb-4" aria-label="Experts and accounts workspace">
            <a class="nav-link" href="experts.php?view=history">Expert profiles and positions</a>
            <a class="nav-link active" href="expert-accounts.php" aria-current="page">Expert accounts and duties</a>
        </nav>
    <?php endif; ?>
    <?php renderFlash(); ?>
    <?php if ($currentExpertAccount && (int) $currentExpertAccount['assigned_position_count'] < 1): ?>
        <div class="alert alert-warning" role="alert">
            <h2 class="h6 fw-bold">Account positions not configured</h2>
            <p class="mb-2">The super administrator must assign one or more positions to your account before requests can be shown.</p>
            <form method="POST" action="logout.php" class="m-0">
                <?= getCSRFInput() ?>
                <button class="btn btn-sm btn-outline-dark" type="submit">Sign out to use another admin account</button>
            </form>
        </div>
    <?php endif; ?>
    <?php if ($oneTimeCredentials): ?>
        <div class="alert alert-warning" role="alert">
            <h2 class="h6 fw-bold mb-2"><i class="bi bi-key-fill me-1" aria-hidden="true"></i>Expert password (shown once)</h2>
            <p class="mb-2">This is the new password generated during account creation or reset. Existing passwords are securely hashed and cannot be viewed; reset the account to generate another temporary password.</p>
            <div><strong>Username:</strong> <code><?= htmlspecialchars((string) $oneTimeCredentials['username'], ENT_QUOTES, 'UTF-8') ?></code></div>
            <div><strong>Password:</strong> <code><?= htmlspecialchars((string) $oneTimeCredentials['password'], ENT_QUOTES, 'UTF-8') ?></code></div>
        </div>
    <?php endif; ?>
    <?php if ($formError): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($canManageDirectorateLeaders && !$isDirectorateOfficer): ?>
        <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" aria-labelledby="expert-position-assignments-heading">
            <h2 class="h5 fw-bold mb-2" id="expert-position-assignments-heading">Additional Duty Assignment and Directorate Positions</h2>
            <p class="text-muted small"><?= $isSuperAdmin
                ? 'Assign an Expert to a vacant directorate position or Group Leader duty. Additional expert positions receive an assignment letter; each directorate can have one active Group Leader.' 
                : ($isDirectorateOfficer
                    ? 'Assign vacant additional-duty positions only to Experts already assigned within your Group Leader directorates. You cannot create accounts or change employed positions.'
                    : 'Assign an active Expert to a vacant Group Leader duty in a directorate.') ?></p>
            <form id="additional-duty-form" method="POST" action="expert-accounts.php" class="row g-3 mb-4">
                <?= getCSRFInput() ?>
                <input id="additional-duty-action" type="hidden" name="action" value="assign_user_position">
                <?php if ($isDirectorateOfficer && !$isSuperAdmin): ?>
                    <input type="hidden" name="assignment_type" value="delegated">
                <?php endif; ?>
                <input id="group-leader-assignment-user-id" type="hidden" name="assignment_user_id" value="">
                <input id="group-leader-assignment-directorate-id" type="hidden" name="directorate_ids[]" value="">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="assignment-account">Expert account</label>
                    <select class="form-select" id="assignment-account" name="user_id" required>
                        <option value="">Select an expert account</option>
                        <?php foreach ($assignableExpertAccounts as $account): ?>
                            <?php $accountAssignedDirectorateIds = array_values(array_unique(array_map(
                                static fn (array $assignment): int => (int) $assignment['directorate_id'],
                                array_filter(
                                    $accountPositionAssignmentsByUser[(int) $account['id']] ?? [],
                                    static fn (array $assignment): bool => $assignment['ended_at'] === null
                                )
                            ))); ?>
                            <option value="<?= (int) $account['id'] ?>"
                                data-directorate-id="<?= (int) $account['directorate_id'] ?>"
                                data-assigned-directorates="<?= htmlspecialchars(implode(',', $accountAssignedDirectorateIds), ENT_QUOTES, 'UTF-8') ?>"
                                data-has-primary="<?= (int) $account['primary_position_count'] > 0 ? '1' : '0' ?>"
                                <?= $userPositionValues['user_id'] === (string) $account['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($account['full_name'] . ' — ' . ($directorates[(int) $account['directorate_id']] ?? 'No directorate'), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="assignment-position">Vacant position</label>
                    <select class="form-select" id="assignment-position" name="position_assignment_id" required <?= !$assignableDutyPositionsByDirectorate ? 'disabled' : '' ?>>
                        <option value="">Select a vacant position</option>
                        <?php foreach ($assignableDutyPositionsByDirectorate as $directorateId => $dutyPositions): ?>
                            <optgroup label="<?= htmlspecialchars($directorates[(int) $directorateId] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?>">
                                <?php if ($canAssignAccountPositions): ?>
                                    <?php foreach ($dutyPositions['positions'] ?? [] as $position): ?>
                                        <option
                                            value="<?= (int) $position['id'] ?>"
                                            data-directorate-id="<?= (int) $position['directorate_id'] ?>"
                                            <?= $userPositionValues['position_assignment_id'] === (string) $position['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($position['position_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if (!empty($dutyPositions['group_leader'])): ?>
                                    <option
                                        value="group-leader:<?= (int) $directorateId ?>"
                                        data-directorate-id="<?= (int) $directorateId ?>"
                                        data-position-kind="group-leader"
                                        <?= $userPositionValues['position_assignment_id'] === ('group-leader:' . (int) $directorateId) ? 'selected' : '' ?>>
                                        Group Leader
                                    </option>
                                <?php endif; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Position options show the position name only; Group Leader is available for vacant directorates.</div>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit" <?= !$assignableDutyPositionsByDirectorate || !$assignableExpertAccounts ? 'disabled' : '' ?>>
                        <i class="bi bi-link-45deg me-1" aria-hidden="true"></i>
                        <span id="additional-duty-submit-label">Assign Position</span>
                    </button>
                </div>
            </form>
            <script>
                (function () {
                    var form = document.getElementById('additional-duty-form');
                    var accountSelect = form && form.querySelector('[name="user_id"]');
                    var positionSelect = form && form.querySelector('[name="position_assignment_id"]');
                    var actionInput = form && form.querySelector('[name="action"]');
                    var groupLeaderUserInput = form && form.querySelector('[name="assignment_user_id"]');
                    var groupLeaderDirectorateInput = form && form.querySelector('[name="directorate_ids[]"]');
                    var submitLabel = form && form.querySelector('#additional-duty-submit-label');
                    var groupLeaderAssignment = <?= $isDirectorateOfficer && !$isSuperAdmin ? 'true' : 'false' ?>;
                    var canAssignGroupLeader = <?= $canManageDirectorateLeaders ? 'true' : 'false' ?>;
                    if (!accountSelect || !positionSelect || !actionInput || !groupLeaderUserInput || !groupLeaderDirectorateInput || !submitLabel) return;

                    function filterPositions() {
                        var accountOption = accountSelect.options[accountSelect.selectedIndex];
                        var directorateId = accountOption ? accountOption.getAttribute('data-directorate-id') : '';
                        var assignedDirectorates = accountOption
                            ? (accountOption.getAttribute('data-assigned-directorates') || '').split(',')
                            : [];
                        var hasPrimary = accountOption && accountOption.getAttribute('data-has-primary') === '1';
                        var selectedPosition = positionSelect.options[positionSelect.selectedIndex];
                        for (var index = 0; index < positionSelect.options.length; index++) {
                            var option = positionSelect.options[index];
                            if (!option.value) continue;
                            var isGroupLeaderOption = option.getAttribute('data-position-kind') === 'group-leader';
                            if (isGroupLeaderOption) {
                                option.hidden = !canAssignGroupLeader;
                            } else if (groupLeaderAssignment) {
                                option.hidden = assignedDirectorates.indexOf(option.getAttribute('data-directorate-id')) === -1;
                            } else {
                                option.hidden = directorateId !== ''
                                    && hasPrimary !== true
                                    && option.getAttribute('data-directorate-id') !== directorateId;
                            }
                        }
                        var positionGroups = positionSelect.querySelectorAll('optgroup');
                        for (var groupIndex = 0; groupIndex < positionGroups.length; groupIndex++) {
                            var groupOptions = positionGroups[groupIndex].querySelectorAll('option');
                            var hasVisibleOption = false;
                            for (var optionIndex = 0; optionIndex < groupOptions.length; optionIndex++) {
                                if (!groupOptions[optionIndex].hidden) {
                                    hasVisibleOption = true;
                                    break;
                                }
                            }
                            positionGroups[groupIndex].hidden = !hasVisibleOption;
                        }
                        if (selectedPosition && selectedPosition.value) {
                            var selectedIsGroupLeader = selectedPosition.getAttribute('data-position-kind') === 'group-leader';
                            var selectionUnavailable = selectedIsGroupLeader
                                ? !canAssignGroupLeader
                                : groupLeaderAssignment
                                    ? assignedDirectorates.indexOf(selectedPosition.getAttribute('data-directorate-id')) === -1
                                    : directorateId !== ''
                                        && hasPrimary !== true
                                        && selectedPosition.getAttribute('data-directorate-id') !== directorateId;
                            if (selectionUnavailable) positionSelect.value = '';
                        }
                        var selectedOption = positionSelect.options[positionSelect.selectedIndex];
                        var selectedGroupLeader = selectedOption
                            && selectedOption.getAttribute('data-position-kind') === 'group-leader';
                        actionInput.value = selectedGroupLeader ? 'assign_additional_duty' : 'assign_user_position';
                        groupLeaderUserInput.value = selectedGroupLeader ? accountSelect.value : '';
                        groupLeaderDirectorateInput.value = selectedGroupLeader
                            ? selectedOption.getAttribute('data-directorate-id')
                            : '';
                        submitLabel.textContent = selectedGroupLeader ? 'Assign Group Leader Duty' : 'Assign Position';
                    }

                    accountSelect.addEventListener('change', filterPositions);
                    positionSelect.addEventListener('change', filterPositions);
                    filterPositions();
                })();
            </script>
        </section>
    <?php endif; ?>

    <?php if ($canCreateAccounts): ?>
        <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" aria-labelledby="create-expert-account-heading">
            <h2 class="h5 fw-bold mb-3" id="create-expert-account-heading">Create Expert Account</h2>
            <form id="create-expert-account-form" method="POST" action="expert-accounts.php" class="row g-3">
                <?= getCSRFInput() ?>
                <input type="hidden" name="action" value="create_account">
                <p class="text-muted small mb-0">Only public Expert profiles without an account are eligible. The selected profile supplies the account name, directorate, and employed position. A Group Leader profile also receives Group Leader access. Usernames are generated automatically and shown with the temporary password once after creation.</p>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="new-expert-profile">Public Expert profile</label>
                    <select class="form-select" id="new-expert-profile" name="expert_profile_id" required <?= !$availablePublicExpertProfiles ? 'disabled' : '' ?>>
                        <option value="">Select an eligible Expert profile</option>
                        <?php foreach ($availablePublicExpertProfiles as $expertProfile): ?>
                            <option
                                value="<?= (int) $expertProfile['id'] ?>"
                                data-email="<?= htmlspecialchars((string) ($expertProfile['official_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                <?= $formValues['expert_profile_id'] === (string) $expertProfile['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($expertProfile['full_name'] . ' — ' . $expertProfile['job_title'] . ' — ' . $directorates[(int) $expertProfile['directorate_id']], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$availablePublicExpertProfiles): ?>
                        <div class="form-text">No unlinked public Expert profiles with an available account position are available.</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="expert-account-email">Account email</label>
                    <input class="form-control" id="expert-account-email" type="email" name="email" maxlength="120" required value="<?= htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-text">Prefilled from the profile’s official email when available; update it if the login should use another address.</div>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary fw-bold" type="submit" <?= !$availablePublicExpertProfiles ? 'disabled' : '' ?>><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Create Expert Account</button>
                </div>
            </form>
            <script>
                (function () {
                    var profileSelect = document.getElementById('new-expert-profile');
                    var emailInput = document.getElementById('expert-account-email');
                    if (!profileSelect || !emailInput) return;

                    profileSelect.addEventListener('change', function () {
                        var selectedOption = profileSelect.options[profileSelect.selectedIndex];
                        var profileEmail = selectedOption ? selectedOption.getAttribute('data-email') : '';
                        emailInput.value = profileEmail || '';
                    });
                })();
            </script>
        </section>
        <?php if ($eligibleLeaderAccounts): ?>
            <section class="card border-0 shadow-sm rounded-4 p-4 mb-4" aria-labelledby="add-expert-role-heading">
                <h2 class="h5 fw-bold mb-2" id="add-expert-role-heading">Add Expert Role to an Existing Group Leader Login</h2>
                <p class="text-muted small">Link an eligible public Expert profile from the Group Leader account’s home directorate when adding Expert access to an existing login.</p>
                <form id="group-leader-expert-form" method="POST" action="expert-accounts.php" class="row g-3">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="add_expert_role_to_group_leader">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="existing-group-leader">Group Leader account</label>
                        <select class="form-select" id="existing-group-leader" name="leader_account_id" required>
                            <option value="">Select an existing account</option>
                            <?php foreach ($eligibleLeaderAccounts as $leaderAccount): ?>
                                <option value="<?= (int) $leaderAccount['id'] ?>"
                                    data-directorate-id="<?= (int) $leaderAccount['directorate_id'] ?>"
                                    <?= $leaderAccountValues['leader_account_id'] === (string) $leaderAccount['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($leaderAccount['full_name'] . ' — ' . ($directorates[(int) $leaderAccount['directorate_id']] ?? 'No directorate'), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="group-leader-public-profile">Public Expert profile</label>
                        <select class="form-select" id="group-leader-public-profile" name="expert_profile_id" required <?= !$availablePublicExpertProfiles ? 'disabled' : '' ?>>
                            <option value="">Select an eligible Expert profile</option>
                            <?php foreach ($availablePublicExpertProfiles as $expertProfile): ?>
                                <option value="<?= (int) $expertProfile['id'] ?>"
                                    data-directorate-id="<?= (int) $expertProfile['directorate_id'] ?>"
                                    <?= $leaderAccountValues['expert_profile_id'] === (string) $expertProfile['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($expertProfile['full_name'] . ' — ' . $expertProfile['job_title'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-primary" type="submit" <?= !$availablePublicExpertProfiles ? 'disabled' : '' ?>>
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Add Expert Role
                        </button>
                    </div>
                </form>
                <script>
                    (function () {
                        var accountSelect = document.getElementById('existing-group-leader');
                        var profileSelect = document.getElementById('group-leader-public-profile');
                        if (!accountSelect || !profileSelect) return;

                        function filterProfiles() {
                            var accountOption = accountSelect.options[accountSelect.selectedIndex];
                            var directorateId = accountOption ? accountOption.getAttribute('data-directorate-id') : '';
                            var selectedProfile = profileSelect.options[profileSelect.selectedIndex];
                            for (var index = 0; index < profileSelect.options.length; index++) {
                                var option = profileSelect.options[index];
                                if (!option.value) continue;
                                option.hidden = directorateId !== ''
                                    && option.getAttribute('data-directorate-id') !== directorateId;
                            }
                            if (selectedProfile && selectedProfile.value
                                && directorateId !== ''
                                && selectedProfile.getAttribute('data-directorate-id') !== directorateId) {
                                profileSelect.value = '';
                            }
                        }

                        accountSelect.addEventListener('change', filterProfiles);
                        filterProfiles();
                    })();
                </script>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <section class="card border-0 shadow-sm rounded-4 p-4" aria-labelledby="expert-account-list-heading">
        <h2 class="h5 fw-bold mb-3" id="expert-account-list-heading">Expert Accounts (<?= count($accounts) ?>)</h2>
        <?php if ($isDirectorateOfficer): ?>
            <p class="text-muted small"><?= $isDirectorateOfficer
                ? 'You can view Experts and their assigned positions in your active Group Leader directorates and manage their service requests from My Expert Account.'
                : 'You can view Experts and their assigned positions, assign directorate positions and additional duties, and manage their service requests from My Expert Account.' ?></p>
        <?php endif; ?>
        <?php if (!$accounts): ?>
            <p class="text-muted mb-2">No expert login accounts are available in this view yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Expert</th><th>Username</th><th>Email</th><th>All assigned positions</th><th>Directorates</th><th>Additional Duty Assignment letters</th><th>Status</th><?php if ($canManageAccounts || $canDeleteAccounts): ?><th>Actions</th><?php endif; ?></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $account): ?>
                            <?php $assignedAccountPositions = $accountPositionAssignmentsByUser[(int) $account['id']] ?? []; ?>
                            <?php $delegatedAccountPositions = array_values(array_filter(
                                $assignedAccountPositions,
                                static fn (array $position): bool => !empty($position['has_assignment_letter'])
                            )); ?>
                            <tr>
                                <td><?= htmlspecialchars($account['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><code><?= htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($assignedAccountPositions): ?>
                                        <?php foreach ($assignedAccountPositions as $assignedPosition): ?>
                                            <div>
                                                <?= htmlspecialchars($assignedPosition['position_name'], ENT_QUOTES, 'UTF-8') ?>
                                                <span class="badge <?= $assignedPosition['assignment_type'] === 'delegated' ? 'bg-info text-dark' : 'bg-primary' ?>">
                                                    <?= $assignedPosition['assignment_type'] === 'primary'
                                                        ? 'Permanent'
                                                        : ($assignedPosition['assignment_type'] === 'official' ? 'Official position' : 'Additional duty (ውክልና/ተወካይ)') ?>
                                                </span>
                                                <?php if ($assignedPosition['ended_at'] !== null): ?>
                                                    <span class="badge bg-secondary">Ended <?= htmlspecialchars(date('Y-m-d', strtotime($assignedPosition['ended_at'])), ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($assignedAccountPositions): ?>
                                        <?php foreach ($assignedAccountPositions as $assignedPosition): ?>
                                            <div><?= htmlspecialchars($directorates[(int) $assignedPosition['directorate_id']] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <?= htmlspecialchars(
                                            $isDirectorateOfficer ? 'Unassigned' : ($directorates[(int) $account['directorate_id']] ?? 'Unassigned'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($delegatedAccountPositions): ?>
                                        <?php foreach ($delegatedAccountPositions as $delegatedPosition): ?>
                                            <div class="mb-1">
                                                <a class="btn btn-sm btn-outline-primary" href="delegation-letter.php?id=<?= (int) $delegatedPosition['id'] ?>">
                                                    View letter: <?= htmlspecialchars($delegatedPosition['position_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">No additional duty assignment yet</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $account['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($account['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <?php if ($canManageAccounts || $canDeleteAccounts): ?>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php if ($canManageAccounts): ?>
                                                <form method="POST" action="expert-accounts.php" onsubmit="return confirm('Reset this expert account password? A new password will be shown once, and the current password will stop working.');">
                                                    <?= getCSRFInput() ?>
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="account_id" value="<?= (int) $account['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-warning" type="submit">Reset</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($canDeleteAccounts): ?>
                                                <form method="POST" action="expert-accounts.php" onsubmit="return confirm('Remove this Expert account? Its login, positions, and Group Leader assignments will be deleted. The public Expert profile and service requests will remain. This cannot be undone.');">
                                                    <?= getCSRFInput() ?>
                                                    <input type="hidden" name="action" value="delete_account">
                                                    <input type="hidden" name="account_id" value="<?= (int) $account['id'] ?>">
                                                    <button class="btn btn-sm btn-danger" type="submit" <?= (int) $account['id'] === (int) ($currentUser['id'] ?? 0) ? 'disabled' : '' ?>>Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <?= $directorateGroupLeadersSection ?>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

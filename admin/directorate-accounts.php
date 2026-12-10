<?php
/**
 * Directorate Group Leader Account Administration
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'directorate-accounts.php') {
    header('Location: expert-accounts.php#directorate-group-leader-assignments');
    exit;
}

$directorateAccountsUrl = 'expert-accounts.php#directorate-group-leader-assignments';

function generateDirectoratePassword(): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $lastCharacterIndex = strlen($characters) - 1;
    $password = '';
    for ($index = 0; $index < 8; $index++) {
        $password .= $characters[random_int(0, $lastCharacterIndex)];
    }

    return $password;
}

requireRole('super_admin', 'office_admin');

header('Cache-Control: no-store, private');

$db = getDB();
ensureExpertAccountSchema();
$directorates = getServiceRequestDirectorates();
$formError = null;
$formValues = [
    'assignment_user_id' => '',
    'assignment_directorate_ids' => [],
];
$oneTimeCredentials = $_SESSION['directorate_credentials_once'] ?? null;
unset($_SESSION['directorate_credentials_once']);

if (is_array($oneTimeCredentials)) {
    $oneTimeCredentials = [
        'username' => (string) ($oneTimeCredentials['username'] ?? ''),
        'password' => (string) ($oneTimeCredentials['password'] ?? ''),
    ];
} else {
    $oneTimeCredentials = null;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verifyCSRFOrDie();
    $action = $_POST['action'] ?? '';

    if ($action === 'assign_additional_duty') {
        $rawUserId = $_POST['assignment_user_id'] ?? null;
        $formValues['assignment_user_id'] = is_scalar($rawUserId) ? trim((string) $rawUserId) : '';
        $rawDirectorateIds = $_POST['directorate_ids'] ?? [];
        $directorateIdsAreValid = is_array($rawDirectorateIds);
        $assignmentDirectorateIds = [];
        if ($directorateIdsAreValid) {
            foreach ($rawDirectorateIds as $rawDirectorateId) {
                if (!is_scalar($rawDirectorateId) || !ctype_digit((string) $rawDirectorateId)) {
                    $directorateIdsAreValid = false;
                    break;
                }
                $assignmentDirectorateIds[] = (int) $rawDirectorateId;
            }
            $assignmentDirectorateIds = array_values(array_unique($assignmentDirectorateIds));
            sort($assignmentDirectorateIds, SORT_NUMERIC);
        }
        $formValues['assignment_directorate_ids'] = $assignmentDirectorateIds;
        $assignmentUserId = ctype_digit($formValues['assignment_user_id'])
            ? (int) $formValues['assignment_user_id']
            : 0;
        if ($assignmentUserId < 1 || !$directorateIdsAreValid || !$assignmentDirectorateIds) {
            $formError = 'Select an active office expert and at least one directorate for the additional duty assignment.';
        } elseif (array_diff($assignmentDirectorateIds, array_map('intval', array_keys($directorates)))) {
            $formError = 'Select only valid directorates.';
        } else {
            $leaderRoleStatement = $db->prepare("SELECT id FROM roles WHERE role_name = 'directorate_officer' LIMIT 1");
            $leaderRoleStatement->execute();
            $leaderRoleId = (int) $leaderRoleStatement->fetchColumn();
            if ($leaderRoleId < 1) {
                throw new RuntimeException('The directorate_officer role is missing. Apply the directorate accounts migration.');
            }

            try {
                $db->beginTransaction();
                $expertAccountLock = $db->prepare(
                    "SELECT u.id, u.username, u.expert_id
                     FROM users u
                     JOIN user_roles ur ON ur.user_id = u.id
                     JOIN roles r ON r.id = ur.role_id AND r.role_name = 'expert_contributor'
                     WHERE u.id = :user_id AND u.status = 'active'
                     FOR UPDATE"
                );
                $expertAccountLock->execute([':user_id' => $assignmentUserId]);
                $expertAccount = $expertAccountLock->fetch();
                if (!$expertAccount) {
                    $db->rollBack();
                    $formError = 'The selected account is no longer an active office expert.';
                } else {
                    $occupiedDirectorateStatement = $db->prepare(
                        'SELECT user_id
                         FROM directorate_leadership_assignments
                         WHERE active_directorate_id = :directorate_id
                         FOR UPDATE'
                    );
                    $occupiedExpertStatement = $db->prepare(
                        "SELECT id
                         FROM experts
                         WHERE department = :department
                           AND job_title = 'Group Leader'
                           AND status = 'active'
                           AND (end_date IS NULL OR end_date >= CURRENT_DATE)
                         FOR UPDATE"
                    );
                    $occupiedDirectorates = [];
                    foreach ($assignmentDirectorateIds as $assignmentDirectorateId) {
                        $occupiedDirectorateStatement->execute([':directorate_id' => $assignmentDirectorateId]);
                        $hasActiveLeadershipAssignment = $occupiedDirectorateStatement->fetchColumn() !== false;
                        $occupiedExpertStatement->execute([
                            ':department' => $directorates[$assignmentDirectorateId],
                        ]);
                        $hasOtherActiveExpert = false;
                        foreach ($occupiedExpertStatement->fetchAll(PDO::FETCH_COLUMN) as $activeExpertId) {
                            if ((int) $activeExpertId !== (int) ($expertAccount['expert_id'] ?? 0)) {
                                $hasOtherActiveExpert = true;
                                break;
                            }
                        }
                        if ($hasActiveLeadershipAssignment || $hasOtherActiveExpert) {
                            $occupiedDirectorates[] = $directorates[$assignmentDirectorateId];
                        }
                    }
                    if ($occupiedDirectorates) {
                        $db->rollBack();
                        $formError = 'These directorates already have an active Group Leader or an active public Group Leader profile: '
                            . implode(', ', $occupiedDirectorates)
                            . '. Select only directorates with an available leadership position.';
                    } else {
                        $roleAssignment = $db->prepare(
                            'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)'
                        );
                        $roleAssignment->execute([
                            ':user_id' => $assignmentUserId,
                            ':role_id' => $leaderRoleId,
                        ]);
                        $leadershipAssignment = $db->prepare(
                            'INSERT INTO directorate_leadership_assignments (user_id, directorate_id)
                             VALUES (:user_id, :directorate_id)'
                        );
                        $insertedAssignments = [];
                        foreach ($assignmentDirectorateIds as $assignmentDirectorateId) {
                            $leadershipAssignment->execute([
                                ':user_id' => $assignmentUserId,
                                ':directorate_id' => $assignmentDirectorateId,
                            ]);
                            $insertedAssignments[] = [
                                'id' => (int) $db->lastInsertId(),
                                'name' => $directorates[$assignmentDirectorateId],
                            ];
                        }
                        $db->commit();
                        foreach ($insertedAssignments as $insertedAssignment) {
                            logAudit(
                                'Assigned Expert Additional Directorate Duty',
                                'directorate_leadership_assignments',
                                $insertedAssignment['id'],
                                'Assigned ' . $expertAccount['username'] . ' to ' . $insertedAssignment['name']
                            );
                        }
                        setFlash(
                            'success',
                            'Additional Group Leader duty assigned to '
                                . $expertAccount['username']
                                . ' for '
                                . implode(', ', array_column($insertedAssignments, 'name'))
                                . '.'
                        );
                        header('Location: ' . $directorateAccountsUrl);
                        exit;
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    $formError = 'A selected directorate received a Group Leader assignment while you were saving. Refresh and try again.';
                } else {
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'reset_group_leader_password') {
        $rawAccountId = $_POST['account_id'] ?? null;
        $accountId = is_scalar($rawAccountId)
            ? filter_var($rawAccountId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($accountId === false) {
            $formError = 'Select a valid group leader account.';
        } else {
            $accountStatement = $db->prepare(
                "SELECT u.id, u.username
                 FROM users u
                 JOIN user_roles ur ON ur.user_id = u.id
                 JOIN roles r ON r.id = ur.role_id
                 WHERE u.id = :id AND r.role_name = 'directorate_officer'
                 LIMIT 1"
            );
            $accountStatement->execute([':id' => (int) $accountId]);
            $account = $accountStatement->fetch();
            if (!$account) {
                $formError = 'That group leader account could not be found.';
            } else {
                $password = generateDirectoratePassword();
                $resetStatement = $db->prepare(
                    'UPDATE users
                     SET password_hash = :password_hash, failed_login_attempts = 0, login_lockout_until = NULL
                     WHERE id = :id'
                );
                $resetStatement->execute([
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':id' => (int) $account['id'],
                ]);

                logAudit(
                    'Reset Directorate Group Leader Account Password',
                    'users',
                    (int) $account['id'],
                    'Reset password for ' . $account['username']
                );
                $_SESSION['directorate_credentials_once'] = [
                    'username' => $account['username'],
                    'password' => $password,
                ];
                header('Location: ' . $directorateAccountsUrl);
                exit;
            }
        }
    } elseif ($action === 'end_leadership_assignment') {
        $leadershipAssignmentId = filter_var(
            $_POST['leadership_assignment_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($leadershipAssignmentId === false) {
            $formError = 'Select a valid leadership assignment.';
        } else {
            try {
                $db->beginTransaction();
                $assignmentStatement = $db->prepare(
                    'SELECT dla.id, dla.user_id, dla.directorate_id, dla.ended_at, u.username
                     FROM directorate_leadership_assignments dla
                     JOIN users u ON u.id = dla.user_id
                     WHERE dla.id = :id
                     FOR UPDATE'
                );
                $assignmentStatement->execute([':id' => (int) $leadershipAssignmentId]);
                $assignment = $assignmentStatement->fetch();
                if (!$assignment) {
                    $db->rollBack();
                    $formError = 'That leadership assignment could not be found.';
                } elseif ($assignment['ended_at'] !== null) {
                    $db->rollBack();
                    $formError = 'That Group Leader has already been removed from the directorate.';
                } elseif ((int) $assignment['user_id'] === (int) ($_SESSION['user_id'] ?? 0)) {
                    $db->rollBack();
                    $formError = 'You cannot remove the Group Leader assignment for the account you are using.';
                } else {
                    $endAssignmentStatement = $db->prepare(
                        'UPDATE directorate_leadership_assignments
                         SET ended_at = NOW(), ended_by = :ended_by, end_reason = NULL
                         WHERE id = :id AND ended_at IS NULL'
                    );
                    $endAssignmentStatement->execute([
                        ':ended_by' => (int) ($_SESSION['user_id'] ?? 0),
                        ':id' => (int) $leadershipAssignmentId,
                    ]);
                    if ($endAssignmentStatement->rowCount() !== 1) {
                        $db->rollBack();
                        $formError = 'That Group Leader assignment has already changed.';
                    } else {
                        $otherActiveLeadershipStatement = $db->prepare(
                            'SELECT COUNT(*)
                             FROM directorate_leadership_assignments
                             WHERE user_id = :user_id AND ended_at IS NULL'
                        );
                        $otherActiveLeadershipStatement->execute([':user_id' => (int) $assignment['user_id']]);
                        if ((int) $otherActiveLeadershipStatement->fetchColumn() === 0) {
                            $leaderRoleStatement = $db->prepare(
                                "DELETE ur
                                 FROM user_roles ur
                                 JOIN roles r ON r.id = ur.role_id
                                 WHERE ur.user_id = :user_id AND r.role_name = 'directorate_officer'"
                            );
                            $leaderRoleStatement->execute([':user_id' => (int) $assignment['user_id']]);
                        }
                        $remainingRolesStatement = $db->prepare('SELECT COUNT(*) FROM user_roles WHERE user_id = :user_id');
                        $remainingRolesStatement->execute([':user_id' => (int) $assignment['user_id']]);
                        if ((int) $remainingRolesStatement->fetchColumn() === 0) {
                            $db->prepare("UPDATE users SET status = 'inactive' WHERE id = :id")
                                ->execute([':id' => (int) $assignment['user_id']]);
                        }
                        $db->commit();
                        logAudit(
                            'Removed Directorate Group Leader Assignment',
                            'directorate_leadership_assignments',
                            (int) $leadershipAssignmentId,
                            'Removed ' . $assignment['username'] . ' from the directorate'
                        );
                        setFlash('success', 'Group Leader removed from the directorate. Assignment history was retained.');
                        header('Location: ' . $directorateAccountsUrl);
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
    } elseif ($action === 'delete_group_leader_account') {
        setFlash('danger', 'Accounts are retained for assignment history. Use Remove to remove a Group Leader from a directorate.');
        header('Location: ' . $directorateAccountsUrl);
        exit;
    }
}

$accounts = $db->query(
    "SELECT dla.id AS leadership_assignment_id, dla.user_id, dla.directorate_id,
            dla.assigned_at, dla.ended_at, dla.end_reason,
            u.username, u.email, u.full_name, u.status,
            EXISTS (
                SELECT 1
                FROM user_roles expert_ur
                JOIN roles expert_r ON expert_r.id = expert_ur.role_id
                WHERE expert_ur.user_id = u.id AND expert_r.role_name = 'expert_contributor'
            ) AS is_expert,
            (SELECT GROUP_CONCAT(DISTINCT epa.position_name ORDER BY epa.position_name SEPARATOR ', ')
             FROM expert_account_position_assignments eapa
             JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
             WHERE eapa.user_id = u.id
               AND eapa.ended_at IS NULL
               AND eapa.assignment_type IN ('primary', 'official')) AS expert_positions
     FROM directorate_leadership_assignments dla
     JOIN users u ON u.id = dla.user_id
     ORDER BY (dla.ended_at IS NULL) DESC, dla.assigned_at DESC, dla.id DESC"
)->fetchAll();
?>
<?php if ($oneTimeCredentials && $oneTimeCredentials['password'] !== ''): ?>
    <div class="alert alert-warning mt-4" role="alert">
        <h2 class="h6 fw-bold"><i class="bi bi-key-fill me-1" aria-hidden="true"></i> Account password (shown once)</h2>
        <p class="mb-1">Share these credentials securely. This 8-character password is stored as a hash and cannot be viewed again; reset it here if it is lost.</p>
        <div><strong>Username:</strong> <code><?= htmlspecialchars($oneTimeCredentials['username'], ENT_QUOTES, 'UTF-8') ?></code></div>
        <div><strong>Password:</strong> <code><?= htmlspecialchars($oneTimeCredentials['password'], ENT_QUOTES, 'UTF-8') ?></code></div>
    </div>
<?php endif; ?>
<?php if ($formError): ?>
    <div class="alert alert-danger mt-4" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($accounts): ?>
<section class="mt-4" id="directorate-group-leader-assignments" aria-labelledby="directorate-group-leader-section-heading">
    <h2 class="h4 fw-bold mb-3" id="directorate-group-leader-section-heading">Directorate Group Leader Assignments</h2>
    <p class="text-muted">Group Leaders are Expert accounts with additional access to manage experts in their assigned directorates.</p>
        <h2 class="h5 fw-bold mb-3" id="existing-directorate-accounts-heading">Group Leader Assignments and History (<?= count($accounts) ?>)</h2>
                <p class="text-muted small">Each row is a leadership assignment. Removing a Group Leader from a directorate keeps the account and assignment history; an expert keeps the same login and official positions.</p>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Directorate</th>
                                    <th>Expert positions</th>
                                    <th>Leadership</th>
                                    <th>Login status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($accounts as $account): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($account['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><code><?= htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                        <td><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($directorates[(int) $account['directorate_id']] ?? 'Unassigned', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($account['expert_positions'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?php if ($account['ended_at'] === null): ?>
                                                <span class="badge bg-success">Active since <?= htmlspecialchars(date('Y-m-d', strtotime($account['assigned_at'])), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Removed <?= htmlspecialchars(date('Y-m-d', strtotime($account['ended_at'])), ENT_QUOTES, 'UTF-8') ?></span>
                                                <?php if (!empty($account['end_reason'])): ?>
                                                    <small class="d-block text-muted"><?= htmlspecialchars($account['end_reason'], ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge <?= $account['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($account['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-2">
                                                <?php if ($account['ended_at'] === null): ?>
                                                    <form method="POST" action="<?= htmlspecialchars($directorateAccountsUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Reset this account and show a new temporary password? The current password will stop working.');">
                                                        <?= getCSRFInput() ?>
                                                        <input type="hidden" name="action" value="reset_group_leader_password">
                                                        <input type="hidden" name="account_id" value="<?= (int) $account['user_id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Reset Password
                                                        </button>
                                                    </form>
                                                    <?php if ((int) $account['user_id'] !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                                                        <form method="POST" action="<?= htmlspecialchars($directorateAccountsUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Remove this Group Leader from the directorate? The account and assignment history will be retained.');">
                                                            <?= getCSRFInput() ?>
                                                            <input type="hidden" name="action" value="end_leadership_assignment">
                                                            <input type="hidden" name="leadership_assignment_id" value="<?= (int) $account['leadership_assignment_id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
    </section>
    <?php endif; ?>

<?php
/**
 * Woreda office account and coordination management.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/woreda_portal.php';

requireRole('super_admin', 'office_admin');

$db = getDB();
$currentUser = getCurrentUser();
$pageView = is_string($_GET['view'] ?? null) ? $_GET['view'] : 'accounts';
if (!in_array($pageView, ['accounts', 'create-office', 'edit-office', 'delete', 'guidance', 'help-requests'], true)) {
    $pageView = 'accounts';
}
$offices = $db->query(
    'SELECT id, office_name, office_name_am, office_description,
            office_website, office_telegram, office_facebook
     FROM woreda_offices
     ORDER BY id'
)->fetchAll();
$accountError = null;
$messageError = null;
$messageType = '';
$reviewError = null;
$helpError = null;
$combinedOfficeId = 0;
$combinedOfficeForm = null;
$combinedAccountForm = null;
$combinedAccountId = 0;
$officeFormName = '';
$officeFormNameAm = '';
$officeFormDescription = '';
$officeFormLinks = ['website' => '', 'telegram' => '', 'facebook' => ''];
$accountForm = ['office_id' => '', 'full_name' => '', 'email' => ''];

if ($pageView === 'edit-office') {
    $combinedOfficeId = filter_var($_GET['office_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($combinedOfficeId === false) {
        $accountError = 'Select a valid office to edit.';
        $combinedOfficeId = 0;
    } else {
        $officeProfileStatement = $db->prepare(
            'SELECT id, office_name, office_name_am, office_description,
                    office_website, office_telegram, office_facebook
             FROM woreda_offices WHERE id = :id LIMIT 1'
        );
        $officeProfileStatement->execute([':id' => $combinedOfficeId]);
        $officeProfile = $officeProfileStatement->fetch(PDO::FETCH_ASSOC);
        if (!$officeProfile) {
            $accountError = 'That office could not be found.';
            $combinedOfficeId = 0;
        } else {
            $combinedOfficeForm = [
                'office_name' => (string) $officeProfile['office_name'],
                'office_name_am' => (string) $officeProfile['office_name_am'],
                'office_description' => (string) ($officeProfile['office_description'] ?? ''),
                'website' => (string) ($officeProfile['office_website'] ?? ''),
                'telegram' => (string) ($officeProfile['office_telegram'] ?? ''),
                'facebook' => (string) ($officeProfile['office_facebook'] ?? ''),
            ];

            $accountProfileStatement = $db->prepare(
                'SELECT u.id, u.username, u.full_name, u.email
                 FROM woreda_office_users wou
                 JOIN users u ON u.id = wou.user_id
                 WHERE wou.office_id = :office_id
                 LIMIT 1'
            );
            $accountProfileStatement->execute([':office_id' => $combinedOfficeId]);
            $accountProfile = $accountProfileStatement->fetch(PDO::FETCH_ASSOC);
            if ($accountProfile) {
                $combinedAccountId = (int) $accountProfile['id'];
                $combinedAccountForm = [
                    'username' => (string) $accountProfile['username'],
                    'full_name' => (string) $accountProfile['full_name'],
                    'email' => (string) $accountProfile['email'],
                ];
            }
        }
    }
}
$oneTimeCredentials = $_SESSION['woreda_portal_credentials_once'] ?? null;
unset($_SESSION['woreda_portal_credentials_once']);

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
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'add_office') {
        $officeFormName = is_string($_POST['office_name'] ?? null) ? trim($_POST['office_name']) : '';
        $officeFormNameAm = is_string($_POST['office_name_am'] ?? null) ? trim($_POST['office_name_am']) : '';
        $officeFormDescription = is_string($_POST['office_description'] ?? null) ? trim($_POST['office_description']) : '';
        foreach (array_keys($officeFormLinks) as $linkType) {
            $postedLink = $_POST['office_' . $linkType] ?? '';
            $officeFormLinks[$linkType] = is_string($postedLink) ? trim($postedLink) : '';
        }
        $invalidOfficeLink = false;
        foreach ($officeFormLinks as $officeLink) {
            if ($officeLink !== '' && !isValidWoredaPortalUrl($officeLink)) {
                $invalidOfficeLink = true;
                break;
            }
        }
        if (
            $officeFormName === ''
            || mb_strlen($officeFormName) > 180
            || $officeFormNameAm === ''
            || mb_strlen($officeFormNameAm) > 180
            || $officeFormDescription === ''
            || mb_strlen($officeFormDescription) > 3000
            || $invalidOfficeLink
        ) {
            $accountError = 'Provide English and Amharic office names (up to 180 characters each) and a description (up to 3,000 characters). Optional links must be valid HTTP or HTTPS URLs up to 255 characters.';
        } else {
            $duplicateOffice = $db->prepare(
                'SELECT id FROM woreda_offices
                 WHERE office_name = :office_name OR office_name_am = :office_name_am
                 LIMIT 1'
            );
            $duplicateOffice->execute([
                ':office_name' => $officeFormName,
                ':office_name_am' => $officeFormNameAm,
            ]);
            if ($duplicateOffice->fetchColumn() !== false) {
                $accountError = 'An office with this English or Amharic name already exists.';
            } else {
                try {
                    $addOffice = $db->prepare(
                        'INSERT INTO woreda_offices
                            (office_key, office_name, office_name_am, office_description,
                             office_website, office_telegram, office_facebook)
                         VALUES
                            (:office_key, :office_name, :office_name_am, :office_description,
                             :office_website, :office_telegram, :office_facebook)'
                    );
                    $addOffice->execute([
                        ':office_key' => 'office-' . bin2hex(random_bytes(8)),
                        ':office_name' => $officeFormName,
                        ':office_name_am' => $officeFormNameAm,
                        ':office_description' => $officeFormDescription,
                        ':office_website' => $officeFormLinks['website'] !== '' ? $officeFormLinks['website'] : null,
                        ':office_telegram' => $officeFormLinks['telegram'] !== '' ? $officeFormLinks['telegram'] : null,
                        ':office_facebook' => $officeFormLinks['facebook'] !== '' ? $officeFormLinks['facebook'] : null,
                    ]);
                    $officeId = (int) $db->lastInsertId();
                    logAudit('Added Woreda Office', 'woreda_offices', $officeId, $officeFormName . ' / ' . $officeFormNameAm);
                    setFlash('success', 'Office added. You can now create its account.');
                    header('Location: woreda-accounts.php?view=create-office');
                    exit;
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $accountError = 'An office with this English or Amharic name already exists.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }
    } elseif ($action === 'update_office_and_account') {
        $pageView = 'edit-office';
        $combinedOfficeId = filter_var($_POST['office_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $combinedOfficeForm = [
            'office_name' => is_string($_POST['office_name'] ?? null) ? trim($_POST['office_name']) : '',
            'office_name_am' => is_string($_POST['office_name_am'] ?? null) ? trim($_POST['office_name_am']) : '',
            'office_description' => is_string($_POST['office_description'] ?? null) ? trim($_POST['office_description']) : '',
            'website' => is_string($_POST['office_website'] ?? null) ? trim($_POST['office_website']) : '',
            'telegram' => is_string($_POST['office_telegram'] ?? null) ? trim($_POST['office_telegram']) : '',
            'facebook' => is_string($_POST['office_facebook'] ?? null) ? trim($_POST['office_facebook']) : '',
        ];
        $combinedAccountForm = [
            'username' => is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '',
            'full_name' => is_string($_POST['full_name'] ?? null) ? trim($_POST['full_name']) : '',
            'email' => is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
        ];
        $combinedAccountId = 0;
        $invalidOfficeLink = false;
        foreach (['website', 'telegram', 'facebook'] as $linkType) {
            if ($combinedOfficeForm[$linkType] !== '' && !isValidWoredaPortalUrl($combinedOfficeForm[$linkType])) {
                $invalidOfficeLink = true;
                break;
            }
        }

        if ($combinedOfficeId === false) {
            $accountError = 'Select a valid office to edit.';
            $combinedOfficeId = 0;
        } else {
            try {
                $db->beginTransaction();
                $officeStatement = $db->prepare('SELECT id FROM woreda_offices WHERE id = :id FOR UPDATE');
                $officeStatement->execute([':id' => (int) $combinedOfficeId]);
                if ($officeStatement->fetchColumn() === false) {
                    $db->rollBack();
                    $accountError = 'That office could not be found.';
                    $combinedOfficeId = 0;
                    $combinedOfficeForm = null;
                } else {
                    $accountStatement = $db->prepare(
                        'SELECT u.id, u.username, u.full_name, u.email
                         FROM woreda_office_users wou
                         JOIN users u ON u.id = wou.user_id
                         WHERE wou.office_id = :office_id
                         LIMIT 1 FOR UPDATE'
                    );
                    $accountStatement->execute([':office_id' => (int) $combinedOfficeId]);
                    $linkedAccount = $accountStatement->fetch(PDO::FETCH_ASSOC);
                    if ($linkedAccount) {
                        $combinedAccountId = (int) $linkedAccount['id'];
                    } else {
                        $combinedAccountForm = null;
                    }

                    if (
                        $combinedOfficeForm['office_name'] === ''
                        || mb_strlen($combinedOfficeForm['office_name']) > 180
                        || $combinedOfficeForm['office_name_am'] === ''
                        || mb_strlen($combinedOfficeForm['office_name_am']) > 180
                        || $combinedOfficeForm['office_description'] === ''
                        || mb_strlen($combinedOfficeForm['office_description']) > 3000
                        || $invalidOfficeLink
                    ) {
                        $accountError = 'Provide English and Amharic office names (up to 180 characters each) and a description (up to 3,000 characters). Optional links must be valid HTTP or HTTPS URLs up to 255 characters.';
                    } elseif (
                        $linkedAccount
                        && (
                            $combinedAccountForm['full_name'] === ''
                            || mb_strlen($combinedAccountForm['full_name']) > 150
                            || (
                                preg_match('/^kzwInT[a-z0-9]{4}$/', $combinedAccountForm['username']) !== 1
                                && $combinedAccountForm['username'] !== (string) $linkedAccount['username']
                            )
                            || !filter_var($combinedAccountForm['email'], FILTER_VALIDATE_EMAIL)
                            || mb_strlen($combinedAccountForm['email']) > 120
                        )
                    ) {
                        $accountError = 'Enter a contact name, a valid email address, and a username in the kzwInT plus four random letters or digits format, or keep the existing username.';
                    } else {
                        $duplicateOffice = $db->prepare(
                            'SELECT id FROM woreda_offices
                             WHERE id <> :id
                               AND (office_name = :office_name OR office_name_am = :office_name_am)
                             LIMIT 1'
                        );
                        $duplicateOffice->execute([
                            ':id' => (int) $combinedOfficeId,
                            ':office_name' => $combinedOfficeForm['office_name'],
                            ':office_name_am' => $combinedOfficeForm['office_name_am'],
                        ]);
                        if ($duplicateOffice->fetchColumn() !== false) {
                            $accountError = 'An office with this English or Amharic name already exists.';
                        }
                    }

                    if (!$accountError && $linkedAccount) {
                        $duplicateAccount = $db->prepare(
                            'SELECT id FROM users
                             WHERE id <> :id AND (username = :username OR email = :email)
                             LIMIT 1'
                        );
                        $duplicateAccount->execute([
                            ':id' => $combinedAccountId,
                            ':username' => $combinedAccountForm['username'],
                            ':email' => $combinedAccountForm['email'],
                        ]);
                        if ($duplicateAccount->fetchColumn() !== false) {
                            $accountError = 'That username or email is already used by another account.';
                        }
                    }

                    if ($accountError) {
                        $db->rollBack();
                    } else {
                        $updateOffice = $db->prepare(
                            'UPDATE woreda_offices
                             SET office_name = :office_name,
                                 office_name_am = :office_name_am,
                                 office_description = :office_description,
                                 office_website = :office_website,
                                 office_telegram = :office_telegram,
                                 office_facebook = :office_facebook
                             WHERE id = :id'
                        );
                        $updateOffice->execute([
                            ':office_name' => $combinedOfficeForm['office_name'],
                            ':office_name_am' => $combinedOfficeForm['office_name_am'],
                            ':office_description' => $combinedOfficeForm['office_description'],
                            ':office_website' => $combinedOfficeForm['website'] !== '' ? $combinedOfficeForm['website'] : null,
                            ':office_telegram' => $combinedOfficeForm['telegram'] !== '' ? $combinedOfficeForm['telegram'] : null,
                            ':office_facebook' => $combinedOfficeForm['facebook'] !== '' ? $combinedOfficeForm['facebook'] : null,
                            ':id' => (int) $combinedOfficeId,
                        ]);
                        if ($linkedAccount) {
                            $updateAccount = $db->prepare(
                                'UPDATE users
                                 SET username = :username, full_name = :full_name, email = :email
                                 WHERE id = :id'
                            );
                            $updateAccount->execute([
                                ':username' => $combinedAccountForm['username'],
                                ':full_name' => $combinedAccountForm['full_name'],
                                ':email' => $combinedAccountForm['email'],
                                ':id' => $combinedAccountId,
                            ]);
                        }
                        $db->commit();
                        logAudit('Updated Woreda Office and Account', 'woreda_offices', (int) $combinedOfficeId, $combinedOfficeForm['office_name'] . ' / ' . $combinedOfficeForm['office_name_am']);
                        if ($linkedAccount) {
                            logAudit('Updated Woreda Office Account', 'users', $combinedAccountId);
                        }
                        setFlash(
                            'success',
                            $linkedAccount
                                ? 'Office profile and linked account details updated.'
                                : 'Office profile updated. This office has no linked account.'
                        );
                        header('Location: woreda-accounts.php?view=edit-office&office_id=' . (int) $combinedOfficeId);
                        exit;
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                if ($exception->getCode() === '23000') {
                    $accountError = 'An office name, username, or email is already in use.';
                } else {
                    throw $exception;
                }
            }
        }
    } elseif ($action === 'delete_office') {
        $officeId = filter_var($_POST['office_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($officeId === false) {
            $accountError = 'Select a valid office to delete.';
        } else {
            $officeDeleted = false;
            $attachmentPaths = [];
            try {
                $db->beginTransaction();
                $lockOffice = $db->prepare('SELECT id, office_name FROM woreda_offices WHERE id = :id FOR UPDATE');
                $lockOffice->execute([':id' => (int) $officeId]);
                $officeToDelete = $lockOffice->fetch();
                if (!$officeToDelete) {
                    $db->rollBack();
                    $accountError = 'That office could not be found.';
                } else {
                    $officeAccountStatement = $db->prepare(
                        'SELECT user_id FROM woreda_office_users WHERE office_id = :office_id FOR UPDATE'
                    );
                    $officeAccountStatement->execute([':office_id' => (int) $officeId]);
                    $officeUserId = (int) ($officeAccountStatement->fetchColumn() ?: 0);
                    $hasOtherRoles = false;
                    if ($officeUserId > 0) {
                        $otherRolesStatement = $db->prepare(
                            "SELECT COUNT(*)
                             FROM user_roles ur
                             JOIN roles r ON r.id = ur.role_id
                             WHERE ur.user_id = :user_id AND r.role_name <> 'woreda_office'"
                        );
                        $otherRolesStatement->execute([':user_id' => $officeUserId]);
                        $hasOtherRoles = (int) $otherRolesStatement->fetchColumn() > 0;
                    }

                    if ($hasOtherRoles) {
                        $db->rollBack();
                        $accountError = 'This account also has other system roles. Remove those role assignments before deleting its office.';
                    } else {
                        $submissionFiles = $db->prepare(
                            'SELECT attachment_path FROM woreda_submissions WHERE office_id = :office_id'
                        );
                        $submissionFiles->execute([':office_id' => (int) $officeId]);
                        $attachmentPaths = array_column($submissionFiles->fetchAll(), 'attachment_path');
                        $messageFiles = $db->prepare(
                            'SELECT attachment_path FROM woreda_messages WHERE office_id = :office_id'
                        );
                        $messageFiles->execute([':office_id' => (int) $officeId]);
                        $attachmentPaths = array_merge($attachmentPaths, array_column($messageFiles->fetchAll(), 'attachment_path'));

                        $deleteMessages = $db->prepare('DELETE FROM woreda_messages WHERE office_id = :office_id');
                        $deleteMessages->execute([':office_id' => (int) $officeId]);
                        $deleteHelpRequests = $db->prepare('DELETE FROM woreda_help_requests WHERE office_id = :office_id');
                        $deleteHelpRequests->execute([':office_id' => (int) $officeId]);
                        $deleteSubmissions = $db->prepare('DELETE FROM woreda_submissions WHERE office_id = :office_id');
                        $deleteSubmissions->execute([':office_id' => (int) $officeId]);
                        if ($officeUserId > 0) {
                            $db->prepare('DELETE FROM woreda_office_users WHERE office_id = :office_id')
                                ->execute([':office_id' => (int) $officeId]);
                            $db->prepare('DELETE FROM users WHERE id = :user_id')
                                ->execute([':user_id' => $officeUserId]);
                        }
                        $db->prepare('DELETE FROM woreda_offices WHERE id = :id')
                            ->execute([':id' => (int) $officeId]);
                        $db->commit();
                        $officeDeleted = true;
                        logAudit('Deleted Woreda Office and Portal Data', 'woreda_offices', (int) $officeId, (string) $officeToDelete['office_name']);
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Woreda office deletion failed: ' . $exception->getMessage());
                $accountError = 'The office could not be deleted because its account is linked to other records. No office data was removed.';
            }

            if ($officeDeleted) {
                $filesRemoved = true;
                foreach ($attachmentPaths as $attachmentPath) {
                    if (!removeWoredaPortalUpload(is_string($attachmentPath) ? $attachmentPath : null)) {
                        $filesRemoved = false;
                    }
                }
                setFlash(
                    $filesRemoved ? 'success' : 'warning',
                    $filesRemoved
                        ? 'Office, portal account, submissions, messages, and attachments permanently deleted.'
                        : 'Office and database records were deleted, but some attachments could not be removed. Contact the system administrator.'
                );
                header('Location: woreda-accounts.php?view=delete');
                exit;
            }
        }
    } elseif ($action === 'create_account') {
        foreach (array_keys($accountForm) as $field) {
            $postedValue = $_POST[$field] ?? '';
            $accountForm[$field] = is_string($postedValue) ? trim($postedValue) : '';
        }

        $officeId = filter_var(
            $accountForm['office_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $office = false;
        if ($officeId !== false) {
            foreach ($offices as $candidateOffice) {
                if ((int) $candidateOffice['id'] === (int) $officeId) {
                    $office = $candidateOffice;
                    break;
                }
            }
        }

        if (!$office) {
            $accountError = 'Select a valid Woreda or town office.';
        } elseif (
            $accountForm['full_name'] === ''
            || mb_strlen($accountForm['full_name']) > 150
            || !filter_var($accountForm['email'], FILTER_VALIDATE_EMAIL)
            || mb_strlen($accountForm['email']) > 120
        ) {
            $accountError = 'Enter a contact name and a valid official email address.';
        } else {
            $existingOfficeAccount = $db->prepare(
                'SELECT user_id FROM woreda_office_users WHERE office_id = :office_id LIMIT 1'
            );
            $existingOfficeAccount->execute([':office_id' => (int) $officeId]);
            $existingOfficeAccountId = $existingOfficeAccount->fetchColumn();
            $existingEmail = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $existingEmail->execute([':email' => $accountForm['email']]);
            if ($existingOfficeAccountId !== false) {
                $accountError = 'This office already has an account. Use the account controls below to reset its password or change its status.';
            } elseif ($existingEmail->fetchColumn() !== false) {
                $accountError = 'This email address is already used by another account. Enter a unique official email address.';
            } else {
                $roleStatement = $db->query("SELECT id FROM roles WHERE role_name = 'woreda_office' LIMIT 1");
                $roleId = (int) $roleStatement->fetchColumn();
                if ($roleId < 1) {
                    throw new RuntimeException('The woreda_office role is missing. Apply the Woreda office portal migration.');
                }

                $username = generateWoredaUsername($db);
                $temporaryPassword = generateWoredaTemporaryPassword();
                try {
                    $db->beginTransaction();
                    $createUser = $db->prepare(
                        "INSERT INTO users (username, email, password_hash, full_name, status)
                         VALUES (:username, :email, :password_hash, :full_name, 'active')"
                    );
                    $createUser->execute([
                        ':username' => $username,
                        ':email' => $accountForm['email'],
                        ':password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
                        ':full_name' => $accountForm['full_name'],
                    ]);
                    $userId = (int) $db->lastInsertId();

                    $assignRole = $db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
                    $assignRole->execute([':user_id' => $userId, ':role_id' => $roleId]);
                    $assignOffice = $db->prepare(
                        'INSERT INTO woreda_office_users (office_id, user_id) VALUES (:office_id, :user_id)'
                    );
                    $assignOffice->execute([':office_id' => (int) $officeId, ':user_id' => $userId]);
                    $db->commit();

                    logAudit('Created Woreda Office Account', 'users', $userId, (string) $office['office_name']);
                    $_SESSION['woreda_portal_credentials_once'] = [
                        'username' => $username,
                        'password' => $temporaryPassword,
                    ];
                    setFlash('success', 'Woreda office account created with an automatically generated 10-character username and an 8-character temporary password. Share the credentials securely.');
                    header('Location: woreda-accounts.php?view=accounts');
                    exit;
                } catch (PDOException $exception) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    if (($exception->errorInfo[1] ?? null) === 1062) {
                        $emailConflict = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                        $emailConflict->execute([':email' => $accountForm['email']]);
                        $officeConflict = $db->prepare(
                            'SELECT user_id FROM woreda_office_users WHERE office_id = :office_id LIMIT 1'
                        );
                        $officeConflict->execute([':office_id' => (int) $officeId]);
                        $usernameConflict = $db->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
                        $usernameConflict->execute([':username' => $username]);
                        if ($emailConflict->fetchColumn() !== false) {
                            $accountError = 'This email address is already used by another account. Enter a unique official email address.';
                        } elseif ($officeConflict->fetchColumn() !== false) {
                            $accountError = 'This office already has an account. Use the account controls below to reset its password or change its status.';
                        } elseif ($usernameConflict->fetchColumn() !== false) {
                            $accountError = 'A generated username was claimed by another request. Please submit again to generate a new one.';
                        } else {
                            $accountError = 'A duplicate account record was detected. Refresh the page and try again.';
                        }
                    } else {
                        throw $exception;
                    }
                }
            }
        }
    } elseif ($action === 'reset_password') {
        $accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($accountId === false) {
            $accountError = 'Select a valid Woreda account.';
        } else {
            $accountStatement = $db->prepare(
                'SELECT u.id, u.username
                 FROM users u
                 JOIN woreda_office_users wou ON wou.user_id = u.id
                 WHERE u.id = :id
                 LIMIT 1'
            );
            $accountStatement->execute([':id' => (int) $accountId]);
            $account = $accountStatement->fetch();
            if (!$account) {
                $accountError = 'That Woreda account could not be found.';
            } else {
                $temporaryPassword = generateWoredaTemporaryPassword();
                $resetPassword = $db->prepare(
                    'UPDATE users
                     SET password_hash = :password_hash, failed_login_attempts = 0, login_lockout_until = NULL
                     WHERE id = :id'
                );
                $resetPassword->execute([
                    ':password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
                    ':id' => (int) $account['id'],
                ]);
                logAudit('Reset Woreda Office Account Password', 'users', (int) $account['id']);
                $_SESSION['woreda_portal_credentials_once'] = [
                    'username' => (string) $account['username'],
                    'password' => $temporaryPassword,
                ];
                setFlash('success', 'A new temporary password has been generated.');
                header('Location: woreda-accounts.php?view=accounts');
                exit;
            }
        }
    } elseif ($action === 'set_account_status') {
        $accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        if ($accountId === false || !in_array($status, ['active', 'inactive'], true)) {
            $accountError = 'Select a valid account and status.';
        } else {
            $findAccount = $db->prepare(
                'SELECT user_id FROM woreda_office_users WHERE user_id = :id LIMIT 1'
            );
            $findAccount->execute([':id' => (int) $accountId]);
            if ($findAccount->fetchColumn() === false) {
                $accountError = 'The Woreda account could not be found.';
            } else {
                $setStatus = $db->prepare('UPDATE users SET status = :status WHERE id = :id');
                $setStatus->execute([':status' => $status, ':id' => (int) $accountId]);
                logAudit('Changed Woreda Office Account Status', 'users', (int) $accountId, $status);
                setFlash('success', 'Woreda office account status updated.');
                header('Location: woreda-accounts.php?view=accounts');
                exit;
            }
        }
    } elseif ($action === 'delete_office_account') {
        $accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($accountId === false) {
            $accountError = 'Select a valid Woreda account.';
        } elseif ((int) $accountId === (int) ($currentUser['id'] ?? 0)) {
            $accountError = 'You cannot delete the account you are currently using.';
        } else {
            try {
                $db->beginTransaction();
                $accountLock = $db->prepare(
                    'SELECT u.id, u.username, u.full_name, o.id AS office_id, o.office_name
                     FROM users u
                     JOIN woreda_office_users wou ON wou.user_id = u.id
                     JOIN woreda_offices o ON o.id = wou.office_id
                     WHERE u.id = :id
                     FOR UPDATE'
                );
                $accountLock->execute([':id' => (int) $accountId]);
                $account = $accountLock->fetch(PDO::FETCH_ASSOC);
                if (!$account) {
                    $db->rollBack();
                    $accountError = 'That Woreda account could not be found.';
                } else {
                    $roleLock = $db->prepare(
                        'SELECT r.role_name
                         FROM user_roles ur
                         JOIN roles r ON r.id = ur.role_id
                         WHERE ur.user_id = :user_id
                         FOR UPDATE'
                    );
                    $roleLock->execute([':user_id' => (int) $account['id']]);
                    $roleNames = array_column($roleLock->fetchAll(PDO::FETCH_ASSOC), 'role_name');
                    $otherRoles = array_filter($roleNames, static fn(string $roleName): bool => $roleName !== 'woreda_office');

                    if ($otherRoles) {
                        $db->rollBack();
                        $accountError = 'This account has other system roles. Remove those role assignments before deleting its Woreda login.';
                    } else {
                        $removeOfficeLink = $db->prepare(
                            'DELETE FROM woreda_office_users
                             WHERE office_id = :office_id AND user_id = :user_id'
                        );
                        $removeOfficeLink->execute([
                            ':office_id' => (int) $account['office_id'],
                            ':user_id' => (int) $account['id'],
                        ]);
                        if ($removeOfficeLink->rowCount() !== 1) {
                            $db->rollBack();
                            $accountError = 'The Woreda account association changed. Refresh the page and try again.';
                        } else {
                            $removeOfficeRole = $db->prepare(
                                "DELETE ur
                                 FROM user_roles ur
                                 JOIN roles r ON r.id = ur.role_id
                                 WHERE ur.user_id = :user_id AND r.role_name = 'woreda_office'"
                            );
                            $removeOfficeRole->execute([':user_id' => (int) $account['id']]);
                            $deactivateAccount = $db->prepare(
                                "UPDATE users SET status = 'inactive' WHERE id = :id"
                            );
                            $deactivateAccount->execute([':id' => (int) $account['id']]);
                            $db->commit();
                            logAudit(
                                'Removed Woreda Office Login',
                                'users',
                                (int) $account['id'],
                                'Removed login for ' . $account['office_name']
                                    . '; retained office profile and historical portal records.'
                            );
                            setFlash(
                                'success',
                                'Woreda login removed and disabled. The office profile, submissions, messages, help requests, and attachments were retained.'
                            );
                            header('Location: woreda-accounts.php?view=accounts');
                            exit;
                        }
                    }
                }
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Woreda account deletion failed: ' . $exception->getMessage());
                $accountError = 'The Woreda account could not be deleted. No office data was removed.';
            }
        }
    } elseif ($action === 'send_office_message') {
        $officeId = filter_var($_POST['office_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $messageType = is_string($_POST['message_type'] ?? null) ? trim($_POST['message_type']) : '';
        $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
        $content = is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '';
        $validOffice = false;
        foreach ($offices as $candidateOffice) {
            if ($officeId !== false && (int) $candidateOffice['id'] === (int) $officeId) {
                $validOffice = true;
                break;
            }
        }
        if (!$validOffice || $messageType === '' || mb_strlen($messageType) > 100 || $title === '' || mb_strlen($title) > 255 || $content === '' || mb_strlen($content) > 30000) {
            $messageError = 'Select an office, enter a message type (up to 100 characters), and provide a title and message (up to 30,000 characters).';
        } else {
            $attachmentPath = null;
            try {
                $attachmentPath = uploadWoredaPortalAttachment($_FILES['attachment'] ?? null);
                $sendMessage = $db->prepare(
                    'INSERT INTO woreda_messages
                        (office_id, message_type, title, content, attachment_path, created_by)
                     VALUES
                        (:office_id, :message_type, :title, :content, :attachment_path, :created_by)'
                );
                $sendMessage->execute([
                    ':office_id' => (int) $officeId,
                    ':message_type' => $messageType,
                    ':title' => $title,
                    ':content' => $content,
                    ':attachment_path' => $attachmentPath,
                    ':created_by' => (int) ($currentUser['id'] ?? 0),
                ]);
                $messageId = (int) $db->lastInsertId();
                logAudit('Sent Woreda Office Guidance', 'woreda_messages', $messageId, $messageType);
                setFlash('success', 'Guidance sent to the selected Woreda office.');
                header('Location: woreda-accounts.php?view=guidance');
                exit;
            } catch (InvalidArgumentException $exception) {
                removeWoredaPortalUpload($attachmentPath);
                $messageError = $exception->getMessage();
            } catch (RuntimeException $exception) {
                removeWoredaPortalUpload($attachmentPath);
                $messageError = $exception->getMessage();
            } catch (PDOException $exception) {
                removeWoredaPortalUpload($attachmentPath);
                error_log('Sending Woreda office guidance failed: ' . $exception->getMessage());
                $messageError = 'The guidance could not be saved. Please try again.';
            }
        }
    } elseif ($action === 'review_submission') {
        $submissionId = filter_var($_POST['submission_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        $feedback = is_string($_POST['admin_feedback'] ?? null) ? trim($_POST['admin_feedback']) : '';
        $validStatuses = ['under_review', 'revision_requested', 'accepted'];
        if ($submissionId === false || !in_array($status, $validStatuses, true) || mb_strlen($feedback) > 10000
            || ($status === 'revision_requested' && $feedback === '')) {
            $reviewError = 'Choose a review status. Include feedback when requesting changes.';
        } else {
            $findSubmission = $db->prepare('SELECT id FROM woreda_submissions WHERE id = :id LIMIT 1');
            $findSubmission->execute([':id' => (int) $submissionId]);
            if ($findSubmission->fetchColumn() === false) {
                $reviewError = 'The submission could not be found.';
            } else {
                $review = $db->prepare(
                    'UPDATE woreda_submissions
                     SET status = :status, admin_feedback = :feedback, reviewed_by = :reviewed_by, reviewed_at = NOW()
                     WHERE id = :id'
                );
                $review->execute([
                    ':status' => $status,
                    ':feedback' => $feedback !== '' ? $feedback : null,
                    ':reviewed_by' => (int) ($currentUser['id'] ?? 0),
                    ':id' => (int) $submissionId,
                ]);
                logAudit('Reviewed Woreda Office Submission', 'woreda_submissions', (int) $submissionId, $status);
                setFlash('success', 'Submission review and feedback saved.');
                header('Location: woreda-accounts.php?view=accounts#submissions');
                exit;
            }
        }
    } elseif ($action === 'review_help_request') {
        $helpRequestId = filter_var($_POST['help_request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        $response = is_string($_POST['admin_response'] ?? null) ? trim($_POST['admin_response']) : '';
        $validStatuses = ['submitted', 'under_review', 'responded', 'closed'];
        if (
            $helpRequestId === false
            || !in_array($status, $validStatuses, true)
            || mb_strlen($response) > 10000
            || ($status === 'responded' && $response === '')
        ) {
            $helpError = 'Choose a valid status and include a response when marking the request as responded.';
        } else {
            $findHelpRequest = $db->prepare('SELECT id FROM woreda_help_requests WHERE id = :id LIMIT 1');
            $findHelpRequest->execute([':id' => (int) $helpRequestId]);
            if ($findHelpRequest->fetchColumn() === false) {
                $helpError = 'The help request could not be found.';
            } else {
                try {
                    if ($response !== '') {
                        $updateHelpRequest = $db->prepare(
                            'UPDATE woreda_help_requests
                             SET status = :status,
                                 admin_response = :response,
                                 responded_by = :responded_by,
                                 responded_at = NOW()
                             WHERE id = :id'
                        );
                        $updateHelpRequest->execute([
                            ':status' => $status,
                            ':response' => $response,
                            ':responded_by' => (int) ($currentUser['id'] ?? 0),
                            ':id' => (int) $helpRequestId,
                        ]);
                    } else {
                        $updateHelpRequest = $db->prepare(
                            'UPDATE woreda_help_requests
                             SET status = :status, admin_response = NULL, responded_by = NULL, responded_at = NULL
                             WHERE id = :id'
                        );
                        $updateHelpRequest->execute([
                            ':status' => $status,
                            ':id' => (int) $helpRequestId,
                        ]);
                    }
                    logAudit('Reviewed Woreda Office Help Request', 'woreda_help_requests', (int) $helpRequestId, $status);
                    setFlash('success', 'Help request status and response saved.');
                    header('Location: woreda-accounts.php?view=help-requests#help-requests');
                    exit;
                } catch (PDOException $exception) {
                    error_log('Reviewing Woreda office help request failed: ' . $exception->getMessage());
                    $helpError = 'The help request could not be updated. Please try again.';
                }
            }
        }
    }
}

$accounts = $db->query(
    'SELECT o.id AS office_id, o.office_name, u.id AS user_id, u.username, u.email, u.full_name, u.status, u.last_login
     FROM woreda_offices o
     LEFT JOIN woreda_office_users wou ON wou.office_id = o.id
     LEFT JOIN users u ON u.id = wou.user_id
     ORDER BY o.id'
)->fetchAll();
$submissions = $db->query(
    'SELECT s.id, s.office_id, s.submission_type, s.title, s.content, s.attachment_path,
            s.status, s.admin_feedback, s.created_at, s.reviewed_at,
            o.office_name, u.full_name AS submitted_by_name, u.username AS submitted_by_username
     FROM woreda_submissions s
     JOIN woreda_offices o ON o.id = s.office_id
     JOIN users u ON u.id = s.submitted_by
     ORDER BY s.created_at DESC, s.id DESC
     LIMIT 100'
)->fetchAll();
$messages = $db->query(
    'SELECT m.id, m.office_id, m.message_type, m.title, m.content, m.attachment_path, m.created_at,
            o.office_name, u.full_name AS author_name
     FROM woreda_messages m
     JOIN woreda_offices o ON o.id = m.office_id
     LEFT JOIN users u ON u.id = m.created_by
     ORDER BY m.created_at DESC, m.id DESC
     LIMIT 50'
)->fetchAll();
$helpRequests = [];
if ($pageView === 'help-requests') {
    $helpRequests = $db->query(
        'SELECT h.id, h.office_id, h.subject, h.message, h.status, h.admin_response,
                h.created_at, h.responded_at, o.office_name, u.full_name AS submitted_by_name
         FROM woreda_help_requests h
         JOIN woreda_offices o ON o.id = h.office_id
         JOIN users u ON u.id = h.submitted_by
         ORDER BY h.created_at DESC, h.id DESC
         LIMIT 100'
    )->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Woreda Office Coordination | KZIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; } .text-prewrap { white-space: pre-wrap; } .woreda-office-delete-select { min-width: 0; }</style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php renderFlash(); ?>
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Woreda office shortcuts">
        <a class="btn btn-outline-primary btn-sm" href="woreda-accounts.php?view=accounts">Office accounts</a>
        <a class="btn btn-outline-primary btn-sm" href="woreda-accounts.php?view=create-office">Create office</a>
        <a class="btn btn-outline-primary btn-sm" href="woreda-accounts.php?view=delete">Delete an office</a>
        <a class="btn btn-outline-primary btn-sm" href="woreda-accounts.php?view=guidance">Send guidance or resources</a>
        <a class="btn btn-outline-primary btn-sm" href="woreda-accounts.php?view=help-requests">Office help requests</a>
    </nav>

    <?php if ($oneTimeCredentials && $oneTimeCredentials['password'] !== ''): ?>
        <div class="alert alert-warning" role="alert">
            <h2 class="h6 fw-bold"><i class="bi bi-key-fill me-1" aria-hidden="true"></i>Generated login credentials — shown once</h2>
            <p class="mb-1">Share these credentials privately. The password is stored as a hash and cannot be recovered; reset it to generate and display another.</p>
            <div><strong>Username:</strong> <code><?= htmlspecialchars($oneTimeCredentials['username'], ENT_QUOTES, 'UTF-8') ?></code></div>
            <div><strong>Password:</strong> <code><?= htmlspecialchars($oneTimeCredentials['password'], ENT_QUOTES, 'UTF-8') ?></code></div>
        </div>
    <?php endif; ?>

    <?php if ($accountError): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($accountError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($messageError): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($messageError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($reviewError): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($reviewError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($helpError): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($helpError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="row g-4">
        <?php if ($pageView === 'create-office'): ?>
        <section class="col-12" aria-labelledby="create-office-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="create-office-heading">Create office for the Woreda page</h2>
                <p class="text-muted">This creates an office profile card on the public Woreda page. Create its login separately under Office accounts.</p>
                <form method="post" action="woreda-accounts.php?view=create-office" class="row g-2 align-items-end">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="add_office">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="new-woreda-office-name">English office name</label>
                        <input class="form-control" id="new-woreda-office-name" name="office_name" value="<?= htmlspecialchars($officeFormName, ENT_QUOTES, 'UTF-8') ?>" maxlength="180" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="new-woreda-office-name-am">Amharic office name</label>
                        <input class="form-control" id="new-woreda-office-name-am" name="office_name_am" value="<?= htmlspecialchars($officeFormNameAm, ENT_QUOTES, 'UTF-8') ?>" maxlength="180" required>
                    </div>
                    <div class="col-md-10">
                        <label class="form-label fw-semibold" for="new-woreda-office-description">About the office</label>
                        <textarea class="form-control" id="new-woreda-office-description" name="office_description" rows="2" maxlength="3000" required><?= htmlspecialchars($officeFormDescription, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-primary w-100" type="submit">
                            <i class="bi bi-building-add me-1" aria-hidden="true"></i>Create office
                        </button>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="new-woreda-office-website">Website <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="new-woreda-office-website" name="office_website" value="<?= htmlspecialchars($officeFormLinks['website'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255" placeholder="https://example.gov.et">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="new-woreda-office-telegram">Telegram <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="new-woreda-office-telegram" name="office_telegram" value="<?= htmlspecialchars($officeFormLinks['telegram'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255" placeholder="https://t.me/office">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="new-woreda-office-facebook">Facebook <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="new-woreda-office-facebook" name="office_facebook" value="<?= htmlspecialchars($officeFormLinks['facebook'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255" placeholder="https://facebook.com/office">
                    </div>
                </form>

                <form method="get" action="woreda-accounts.php" class="row g-2 align-items-end mt-3">
                    <input type="hidden" name="view" value="edit-office">
                    <div class="col-md-9">
                        <label class="form-label fw-semibold" for="edit-office-select">Choose an existing office to edit</label>
                        <select class="form-select" id="edit-office-select" name="office_id" required>
                            <option value="">Select an office</option>
                            <?php foreach ($offices as $office): ?>
                                <option value="<?= (int) $office['id'] ?>">
                                    <?= htmlspecialchars($office['office_name'] . ' — ' . (string) ($office['office_name_am'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-secondary w-100" type="submit">Edit selected office</button>
                    </div>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageView === 'edit-office' && $combinedOfficeId > 0 && is_array($combinedOfficeForm)): ?>
        <section class="col-12" aria-labelledby="edit-office-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1" id="edit-office-heading">Edit office and account</h2>
                        <p class="text-muted mb-0">Save the public profile and its linked login details together.</p>
                    </div>
                    <a class="btn btn-sm btn-outline-secondary" href="woreda-accounts.php?view=create-office">Cancel</a>
                </div>
                <form method="post" action="woreda-accounts.php?view=edit-office&amp;office_id=<?= (int) $combinedOfficeId ?>" class="row g-3">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="update_office_and_account">
                    <input type="hidden" name="office_id" value="<?= (int) $combinedOfficeId ?>">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="edit-office-name">English office name</label>
                        <input class="form-control" id="edit-office-name" name="office_name" value="<?= htmlspecialchars($combinedOfficeForm['office_name'], ENT_QUOTES, 'UTF-8') ?>" maxlength="180" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="edit-office-name-am">Amharic office name</label>
                        <input class="form-control" id="edit-office-name-am" name="office_name_am" value="<?= htmlspecialchars($combinedOfficeForm['office_name_am'], ENT_QUOTES, 'UTF-8') ?>" maxlength="180" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="edit-office-description">About the office</label>
                        <textarea class="form-control" id="edit-office-description" name="office_description" rows="2" maxlength="3000" required><?= htmlspecialchars($combinedOfficeForm['office_description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="edit-office-website">Website <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="edit-office-website" name="office_website" value="<?= htmlspecialchars($combinedOfficeForm['website'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="edit-office-telegram">Telegram <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="edit-office-telegram" name="office_telegram" value="<?= htmlspecialchars($combinedOfficeForm['telegram'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="edit-office-facebook">Facebook <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" id="edit-office-facebook" name="office_facebook" value="<?= htmlspecialchars($combinedOfficeForm['facebook'], ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                    </div>
                    <?php if (is_array($combinedAccountForm)): ?>
                        <div class="col-12"><hr class="my-1"><h3 class="h6 fw-bold mb-0">Linked office account</h3></div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="edit-linked-account-name">Account holder name</label>
                            <input class="form-control" id="edit-linked-account-name" name="full_name" value="<?= htmlspecialchars($combinedAccountForm['full_name'], ENT_QUOTES, 'UTF-8') ?>" maxlength="150" required>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="edit-linked-account-username">Username</label>
                            <input class="form-control" id="edit-linked-account-username" name="username" value="<?= htmlspecialchars($combinedAccountForm['username'], ENT_QUOTES, 'UTF-8') ?>" maxlength="10" pattern="kzwInT[a-z0-9]{4}|[A-Za-z][A-Za-z0-9._-]{0,7}" required>
                            <div class="form-text">New usernames use kzwInT followed by four random letters or digits (10 characters total). Existing usernames can be kept.</div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="edit-linked-account-email">Official email</label>
                            <input type="email" class="form-control" id="edit-linked-account-email" name="email" value="<?= htmlspecialchars($combinedAccountForm['email'], ENT_QUOTES, 'UTF-8') ?>" maxlength="120" required>
                        </div>
                    <?php else: ?>
                        <div class="col-12"><p class="alert alert-info mb-0">This office does not have a login account yet. Create one from Office accounts.</p></div>
                    <?php endif; ?>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1" aria-hidden="true"></i>Save office and account</button>
                    </div>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageView === 'accounts'): ?>
        <section class="col-12" id="office-accounts" aria-labelledby="woreda-accounts-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="woreda-accounts-heading">Office accounts</h2>
                <p class="text-muted">Create and manage one login for each listed Woreda or town office. New usernames use kzwInT followed by four random letters or digits (10 characters total). Temporary passwords are generated automatically and shown once. Office users sign in with their username and password.</p>
                <form method="post" action="woreda-accounts.php?view=accounts" class="row g-3">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="create_account">
                    <div class="col-lg-3">
                        <label class="form-label fw-semibold" for="woreda-office-id">Office</label>
                        <select class="form-select" id="woreda-office-id" name="office_id" required>
                            <option value="">Select an office</option>
                            <?php foreach ($accounts as $account): ?>
                                <?php if (empty($account['user_id'])): ?>
                                    <option value="<?= (int) $account['office_id'] ?>"<?= $accountForm['office_id'] === (string) $account['office_id'] ? ' selected' : '' ?>>
                                        <?= htmlspecialchars($account['office_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label fw-semibold" for="woreda-contact-name">Account holder name</label>
                        <input class="form-control" id="woreda-contact-name" name="full_name" value="<?= htmlspecialchars($accountForm['full_name'], ENT_QUOTES, 'UTF-8') ?>" maxlength="150" required>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label fw-semibold" for="woreda-email">Official email</label>
                        <input type="email" class="form-control" id="woreda-email" name="email" value="<?= htmlspecialchars($accountForm['email'], ENT_QUOTES, 'UTF-8') ?>" maxlength="120" required>
                        <div class="form-text">Use an email address not already assigned to another account.</div>
                    </div>
                    <div class="col-lg-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100" type="submit"<?= count(array_filter($accounts, static fn(array $account): bool => empty($account['user_id']))) === 0 ? ' disabled' : '' ?>>
                            <i class="bi bi-person-plus-fill" aria-hidden="true"></i><span class="visually-hidden">Create account</span>
                        </button>
                    </div>
                </form>

                <div class="table-responsive mt-4">
                    <table class="table align-middle">
                        <thead><tr><th>Office</th><th>Account</th><th>Username</th><th>Email</th><th>Status</th><th>Last login</th><th>Office actions</th></tr></thead>
                        <tbody>
                        <?php $listedAccounts = 0; ?>
                        <?php foreach ($accounts as $account): ?>
                            <?php if (empty($account['user_id'])) { continue; } ?>
                            <?php $listedAccounts++; ?>
                            <tr>
                                <td><?= htmlspecialchars($account['office_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($account['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><code><?= htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                <td><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-<?= $account['status'] === 'active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars(ucfirst($account['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($account['last_login'] ?: 'Never', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div class="d-flex flex-nowrap gap-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="woreda-accounts.php?view=edit-office&amp;office_id=<?= (int) $account['office_id'] ?>">Edit</a>
                                        <form method="post" action="woreda-accounts.php?view=accounts" class="mb-0 flex-shrink-0" onsubmit="return confirm('Reset this account password? The new 8-character password will be shown once.');">
                                            <?= getCSRFInput() ?>
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="account_id" value="<?= (int) $account['user_id'] ?>">
                                            <button class="btn btn-sm btn-outline-primary text-nowrap" type="submit">Reset</button>
                                        </form>
                                        <form method="post" action="woreda-accounts.php?view=accounts" class="mb-0 flex-shrink-0">
                                            <?= getCSRFInput() ?>
                                            <input type="hidden" name="action" value="set_account_status">
                                            <input type="hidden" name="account_id" value="<?= (int) $account['user_id'] ?>">
                                            <input type="hidden" name="status" value="<?= $account['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button class="btn btn-sm btn-outline-<?= $account['status'] === 'active' ? 'danger' : 'success' ?>" type="submit">
                                                <?= $account['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="woreda-accounts.php?view=accounts" class="mb-0 flex-shrink-0" onsubmit="return confirm('Delete this Woreda login and remove its office access? The office profile, submissions, messages, help requests, and attachments will be retained. The account cannot be restored.');">
                                            <?= getCSRFInput() ?>
                                            <input type="hidden" name="action" value="delete_office_account">
                                            <input type="hidden" name="account_id" value="<?= (int) $account['user_id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger text-nowrap" type="submit"<?= (int) $account['user_id'] === (int) ($currentUser['id'] ?? 0) ? ' disabled' : '' ?>>Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($listedAccounts === 0): ?>
                            <tr><td class="text-muted text-center py-4" colspan="7">No office accounts have been created yet. Choose an office above to create a login.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageView === 'delete'): ?>
        <section class="col-12" id="delete-office" aria-labelledby="delete-office-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="delete-office-heading">Delete an office</h2>
                <p class="text-muted">Deleting an office permanently removes its portal account, submissions, messages, and uploaded files.</p>
                <form method="post" action="woreda-accounts.php?view=delete" class="d-flex align-items-end gap-2" onsubmit="return confirm('Permanently delete the selected office, its login account, submissions, messages, and uploaded files? This cannot be undone.');">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="delete_office">
                    <div class="flex-grow-1 woreda-office-delete-select">
                        <label class="form-label fw-semibold" for="delete-woreda-office-id">Select an office</label>
                        <select class="form-select" id="delete-woreda-office-id" name="office_id" required>
                            <option value="">Select an office to delete</option>
                            <?php foreach ($accounts as $account): ?>
                                <option value="<?= (int) $account['office_id'] ?>"><?= htmlspecialchars($account['office_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-outline-danger text-nowrap flex-shrink-0" type="submit"<?= !$accounts ? ' disabled' : '' ?>>
                        <i class="bi bi-trash me-1" aria-hidden="true"></i>Delete selected
                    </button>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageView === 'guidance'): ?>
        <section class="col-12" id="guidance" aria-labelledby="woreda-guidance-heading">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex flex-wrap justify-content-start align-items-baseline gap-2 mb-2">
                    <h2 class="h5 fw-bold mb-0" id="woreda-guidance-heading">Send guidance or resources</h2>
                    <p class="text-muted small mb-0">Enter the message type and send your guidance or resource directly to one office.</p>
                </div>
                <form method="post" action="woreda-accounts.php?view=guidance" enctype="multipart/form-data" class="row g-2">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="send_office_message">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="message-office-id">Recipient office</label>
                        <select class="form-select" id="message-office-id" name="office_id" required>
                            <option value="">Select an office</option>
                            <?php foreach ($offices as $office): ?>
                                <option value="<?= (int) $office['id'] ?>"><?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="message-type">Message type</label>
                        <input class="form-control" id="message-type" name="message_type" value="<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required placeholder="e.g. Checklist or Official Letter">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="message-title">Title</label>
                        <input class="form-control" id="message-title" name="title" maxlength="255" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="message-attachment">Attachment (optional)</label>
                        <input class="form-control" id="message-attachment" name="attachment" type="file" accept=".pdf,.doc,.docx,.xlsx,.zip,.jpg,.jpeg,.png">
                        <div class="form-text">PDF, Word, Excel, ZIP, or image files; maximum <?= (int) (MAX_UPLOAD_SIZE / 1024 / 1024) ?> MB.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="message-content">Message</label>
                        <textarea class="form-control" id="message-content" name="content" rows="3" maxlength="30000" required></textarea>
                    </div>
                    <div class="col-12">
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i>Send to office</button>
                            <details>
                                <summary class="fw-bold">Recently sent (<?= min(8, count($messages)) ?>)</summary>
                                <div class="mt-3">
                                    <?php if (!$messages): ?><p class="text-muted mb-0">No guidance has been sent yet.</p><?php endif; ?>
                                    <?php foreach (array_slice($messages, 0, 8) as $message): ?>
                                        <article class="border rounded-3 p-3 mb-2">
                                            <div class="d-flex justify-content-between gap-2">
                                                <strong><?= htmlspecialchars($message['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span class="badge bg-info text-dark"><?= htmlspecialchars(woredaPortalMessageTypeLabel($message['message_type']), ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <small class="text-muted"><?= htmlspecialchars($message['office_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                                            <p class="text-prewrap small mt-2 mb-1"><?= htmlspecialchars($message['content'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php if ($message['attachment_path']): ?><a href="<?= htmlspecialchars(woredaPortalFileLink('message', (int) $message['id']), ENT_QUOTES, 'UTF-8') ?>">Download attachment</a><?php endif; ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        </div>
                    </div>
                </form>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageView === 'accounts'): ?>
        <section class="col-12" id="submissions" aria-labelledby="woreda-submissions-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="woreda-submissions-heading">Office reports, plans, letters, checklists, and resources</h2>
                <?php if (!$submissions): ?><p class="text-muted mb-0">No office submissions have been received yet.</p><?php endif; ?>
                <?php foreach ($submissions as $submission): ?>
                    <article class="border rounded-3 p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <span class="badge bg-primary"><?= htmlspecialchars(woredaPortalSubmissionTypeLabel($submission['submission_type']), ENT_QUOTES, 'UTF-8') ?></span>
                                <h3 class="h6 fw-bold mt-2 mb-1"><?= htmlspecialchars($submission['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <small class="text-muted"><?= htmlspecialchars($submission['office_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($submission['submitted_by_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($submission['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                            <span class="badge bg-secondary"><?= htmlspecialchars(woredaPortalStatusLabel($submission['status']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <p class="text-prewrap mt-3 mb-2"><?= htmlspecialchars($submission['content'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if ($submission['attachment_path']): ?><a href="<?= htmlspecialchars(woredaPortalFileLink('submission', (int) $submission['id']), ENT_QUOTES, 'UTF-8') ?>">Download submission attachment</a><?php endif; ?>
                        <form method="post" action="woreda-accounts.php?view=accounts#submissions" class="row g-2 mt-3">
                            <?= getCSRFInput() ?>
                            <input type="hidden" name="action" value="review_submission">
                            <input type="hidden" name="submission_id" value="<?= (int) $submission['id'] ?>">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold" for="submission-status-<?= (int) $submission['id'] ?>">Review status</label>
                                <select class="form-select form-select-sm" id="submission-status-<?= (int) $submission['id'] ?>" name="status" required>
                                    <?php foreach (['under_review' => 'Under review', 'revision_requested' => 'Request changes', 'accepted' => 'Accept'] as $statusValue => $statusLabel): ?>
                                        <option value="<?= htmlspecialchars($statusValue, ENT_QUOTES, 'UTF-8') ?>"<?= $submission['status'] === $statusValue ? ' selected' : '' ?>><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="submission-feedback-<?= (int) $submission['id'] ?>">Feedback for office</label>
                                <textarea class="form-control form-control-sm" id="submission-feedback-<?= (int) $submission['id'] ?>" name="admin_feedback" rows="2" maxlength="10000"><?= htmlspecialchars($submission['admin_feedback'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-outline-primary w-100" type="submit">Save review</button></div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageView === 'help-requests'): ?>
        <section class="col-12" id="help-requests" aria-labelledby="woreda-help-requests-heading">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h5 fw-bold" id="woreda-help-requests-heading">Woreda office help requests</h2>
                <?php if (!$helpRequests): ?><p class="text-muted mb-0">No office help requests have been received yet.</p><?php endif; ?>
                <?php foreach ($helpRequests as $request): ?>
                    <article class="border rounded-3 p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <span class="badge bg-secondary"><?= htmlspecialchars(woredaPortalHelpRequestStatusLabel($request['status']), ENT_QUOTES, 'UTF-8') ?></span>
                            <small class="text-muted"><?= htmlspecialchars($request['office_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($request['submitted_by_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($request['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                        <h3 class="h6 fw-bold mt-2"><?= htmlspecialchars($request['subject'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="text-prewrap mb-2"><?= htmlspecialchars($request['message'], ENT_QUOTES, 'UTF-8') ?></p>
                        <form method="post" action="woreda-accounts.php?view=help-requests#help-requests" class="row g-2 mt-3">
                            <?= getCSRFInput() ?>
                            <input type="hidden" name="action" value="review_help_request">
                            <input type="hidden" name="help_request_id" value="<?= (int) $request['id'] ?>">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold" for="help-status-<?= (int) $request['id'] ?>">Status</label>
                                <select class="form-select form-select-sm" id="help-status-<?= (int) $request['id'] ?>" name="status" required>
                                    <?php foreach (['submitted' => 'Sent', 'under_review' => 'Under review', 'responded' => 'Response sent', 'closed' => 'Closed'] as $statusValue => $statusLabel): ?>
                                        <option value="<?= htmlspecialchars($statusValue, ENT_QUOTES, 'UTF-8') ?>"<?= $request['status'] === $statusValue ? ' selected' : '' ?>><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold" for="help-response-<?= (int) $request['id'] ?>">Response to office</label>
                                <textarea class="form-control form-control-sm" id="help-response-<?= (int) $request['id'] ?>" name="admin_response" rows="2" maxlength="10000"><?= htmlspecialchars($request['admin_response'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-outline-primary w-100" type="submit">Save response</button></div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

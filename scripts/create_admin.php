<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/database.php';

function readInput(string $label): string
{
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);

    if ($value === false) {
        throw new RuntimeException('Unable to read input from the terminal.');
    }

    return rtrim($value, "\r\n");
}

try {
    $username = trim(readInput('Username: '));
    $email = trim(readInput('Email: '));
    $fullName = trim(readInput('Full name: '));
    $password = readInput('Password (minimum 12 characters): ');
    $passwordConfirmation = readInput('Confirm password: ');

    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
        throw new InvalidArgumentException('Username must be 3-60 characters and use letters, numbers, dots, underscores, or hyphens.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        throw new InvalidArgumentException('Enter a valid email address (maximum 120 characters).');
    }
    if ($fullName === '' || strlen($fullName) > 120) {
        throw new InvalidArgumentException('Full name is required and must be at most 120 characters.');
    }
    if (strlen($password) < 12 || !hash_equals($password, $passwordConfirmation)) {
        throw new InvalidArgumentException('Passwords must match and be at least 12 characters long.');
    }

    $db = getDB();
    $roleStatement = $db->prepare("SELECT id FROM roles WHERE role_name = :role LIMIT 1");
    $roleStatement->execute([':role' => 'super_admin']);
    $roleId = $roleStatement->fetchColumn();

    if ($roleId === false) {
        throw new RuntimeException('The super_admin role is missing. Import database/seed.sql first.');
    }

    $db->beginTransaction();
    $userStatement = $db->prepare(
        "INSERT INTO users (username, email, password_hash, full_name, status)
         VALUES (:username, :email, :password_hash, :full_name, 'active')"
    );
    $userStatement->execute([
        ':username' => $username,
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':full_name' => $fullName
    ]);

    $roleAssignment = $db->prepare(
        "INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)"
    );
    $roleAssignment->execute([
        ':user_id' => $db->lastInsertId(),
        ':role_id' => $roleId
    ]);
    $db->commit();

    fwrite(STDOUT, "Administrator account created successfully.\n");
} catch (Throwable $exception) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

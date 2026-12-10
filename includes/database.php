<?php
/**
 * Konso Zone Innovation and Technology Office
 * Database Connection via PHP PDO
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log("Database Connection Error: " . $e->getMessage());
                http_response_code(503);
                die("
                    <!DOCTYPE html>
                    <html lang='en'>
                    <head>
                        <meta charset='UTF-8'>
                        <title>Service Unavailable - " . htmlspecialchars(APP_NAME_EN) . "</title>
                        <meta name='viewport' content='width=device-width, initial-scale=1'>
                        <style>
                            body { margin: 0; padding: 1.5rem; background: #f1f5f9; color: #17263c; font-family: Arial, sans-serif; }
                            main { max-width: 40rem; margin: 10vh auto; padding: 2rem; border-top: 5px solid #0d6efd; border-radius: 0.75rem; background: #fff; box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1); text-align: center; }
                            h1 { color: #0d6efd; font-size: 1.4rem; }
                            p { color: #526174; line-height: 1.6; }
                            a { display: inline-block; margin-top: 0.75rem; padding: 0.7rem 1.2rem; border-radius: 0.5rem; background: #0d6efd; color: #fff; text-decoration: none; }
                            @media (max-width: 480px) { body { padding: 1rem; } main { margin: 8vh auto; padding: 1.25rem; } }
                        </style>
                    </head>
                    <body>
                        <main>
                            <h1>" . htmlspecialchars(APP_NAME_EN) . "</h1>
                            <h2>Service temporarily unavailable</h2>
                            <p>The portal cannot connect to its data service right now. Please try again later.</p>
                            <a href='.'>Retry</a>
                        </main>
                    </body>
                    </html>
                ");
            }
        }
        return self::$instance;
    }
}

// Global helper shortcut
function getDB(): PDO {
    $db = Database::getConnection();
    ensureExpertLocalizedNamesSchema($db);
    return $db;
}

function ensureExpertLocalizedNamesSchema(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $columns = $db->query('SHOW COLUMNS FROM experts')->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('full_name_am', $columns, true)) {
        $db->exec('ALTER TABLE experts ADD COLUMN full_name_am VARCHAR(150) NULL AFTER full_name');
    }
    $ensured = true;
}

function ensureExpertAccountSchema(): void
{
    $db = getDB();
    $columns = $db->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('expert_id', $columns, true)) {
        $db->exec(
            'ALTER TABLE users
             ADD COLUMN expert_id INT UNSIGNED NULL AFTER directorate_id,
             ADD INDEX idx_users_expert (expert_id)'
        );
    }

    if (!in_array('expert_position', $columns, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN expert_position VARCHAR(150) NULL AFTER expert_id');
    }

    $userFullNameLength = (int) $db->query(
        "SELECT CHARACTER_MAXIMUM_LENGTH
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND COLUMN_NAME = 'full_name'"
    )->fetchColumn();
    if ($userFullNameLength < 150) {
        $db->exec('ALTER TABLE users MODIFY full_name VARCHAR(150) NOT NULL');
    }

    $accountPositionIndex = $db->query(
        "SELECT INDEX_NAME
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND INDEX_NAME = 'uq_users_directorate_expert_position'
         LIMIT 1"
    )->fetchColumn();
    if ($accountPositionIndex !== false) {
        $db->exec(
            'ALTER TABLE users
             DROP INDEX uq_users_directorate_expert_position'
        );
    }

    $foreignKey = $db->query(
        "SELECT CONSTRAINT_NAME
         FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND CONSTRAINT_NAME = 'fk_users_expert'"
    )->fetchColumn();
    if ($foreignKey === false) {
        try {
            $db->exec(
                'ALTER TABLE users
                 ADD CONSTRAINT fk_users_expert
                 FOREIGN KEY (expert_id) REFERENCES experts (id) ON DELETE SET NULL'
            );
        } catch (PDOException $exception) {
            error_log('Could not add expert account foreign key: ' . $exception->getMessage());
        }
    }

    $expertProfileIndex = $db->query(
        "SELECT INDEX_NAME
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'users'
           AND INDEX_NAME = 'uq_users_expert_profile'
           AND NON_UNIQUE = 0
         LIMIT 1"
    )->fetchColumn();
    if ($expertProfileIndex === false) {
        $duplicateExpertProfiles = (int) $db->query(
            'SELECT COUNT(*)
             FROM (
                 SELECT expert_id
                 FROM users
                 WHERE expert_id IS NOT NULL
                 GROUP BY expert_id
                 HAVING COUNT(*) > 1
             ) duplicate_profiles'
        )->fetchColumn();
        if ($duplicateExpertProfiles > 0) {
            throw new RuntimeException('Multiple user accounts are linked to the same public expert profile. Resolve those links before applying the expert account schema.');
        }
        $db->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_expert_profile (expert_id)');
    }

    $db->exec(
        "CREATE TABLE IF NOT EXISTS expert_position_assignments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            expert_id INT UNSIGNED NULL,
            directorate_id TINYINT UNSIGNED NOT NULL,
            position_name VARCHAR(150) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_expert_position_directorate (directorate_id, position_name),
            INDEX idx_expert_position_profile (expert_id),
            CONSTRAINT fk_expert_position_profile
                FOREIGN KEY (expert_id) REFERENCES experts (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $positionForeignKey = $db->query(
        "SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE, c.IS_NULLABLE
         FROM information_schema.REFERENTIAL_CONSTRAINTS rc
         JOIN information_schema.KEY_COLUMN_USAGE kcu
           ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
          AND kcu.TABLE_NAME = rc.TABLE_NAME
          AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
         JOIN information_schema.COLUMNS c
           ON c.TABLE_SCHEMA = kcu.CONSTRAINT_SCHEMA
          AND c.TABLE_NAME = kcu.TABLE_NAME
          AND c.COLUMN_NAME = kcu.COLUMN_NAME
         WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
           AND rc.TABLE_NAME = 'expert_position_assignments'
           AND kcu.COLUMN_NAME = 'expert_id'
           AND kcu.REFERENCED_TABLE_NAME = 'experts'
         LIMIT 1"
    )->fetch();
    if ($positionForeignKey && ($positionForeignKey['DELETE_RULE'] !== 'SET NULL' || $positionForeignKey['IS_NULLABLE'] !== 'YES')) {
        $constraintName = str_replace('`', '``', (string) $positionForeignKey['CONSTRAINT_NAME']);
        $db->exec('ALTER TABLE expert_position_assignments DROP FOREIGN KEY `' . $constraintName . '`');
        $positionForeignKey = false;
    }
    $positionExpertColumn = $db->query(
        "SELECT IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'expert_position_assignments'
           AND COLUMN_NAME = 'expert_id'"
    )->fetchColumn();
    if ($positionExpertColumn === 'NO') {
        $db->exec('ALTER TABLE expert_position_assignments MODIFY expert_id INT UNSIGNED NULL');
    }
    if (!$positionForeignKey) {
        $db->exec(
            'ALTER TABLE expert_position_assignments
             ADD CONSTRAINT fk_expert_position_profile
             FOREIGN KEY (expert_id) REFERENCES experts (id) ON DELETE SET NULL'
        );
    }

    $accountAssignmentsTable = $db->query(
        "SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'expert_account_position_assignments'"
    )->fetchColumn();
    $accountAssignmentsExist = $accountAssignmentsTable !== false;
    $db->exec(
        "CREATE TABLE IF NOT EXISTS expert_account_position_assignments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            position_assignment_id INT UNSIGNED NOT NULL,
            assignment_type ENUM('primary', 'official', 'delegated') NOT NULL DEFAULT 'delegated',
            has_assignment_letter TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ended_at DATETIME NULL,
            ended_by INT UNSIGNED NULL,
            end_reason VARCHAR(255) NULL,
            active_position_assignment_id INT UNSIGNED
                GENERATED ALWAYS AS (IF(ended_at IS NULL, position_assignment_id, NULL)) STORED,
            UNIQUE KEY uq_active_position_assignment (active_position_assignment_id),
            INDEX idx_account_position_user (user_id, ended_at, assignment_type),
            CONSTRAINT fk_account_position_user
                FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
            CONSTRAINT fk_account_position_assignment
                FOREIGN KEY (position_assignment_id) REFERENCES expert_position_assignments (id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $accountAssignmentColumns = $db->query(
        'SHOW COLUMNS FROM expert_account_position_assignments'
    )->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('assignment_type', $accountAssignmentColumns, true)) {
        $db->exec(
            "ALTER TABLE expert_account_position_assignments
             ADD COLUMN assignment_type ENUM('primary', 'official', 'delegated') NOT NULL DEFAULT 'delegated'
             AFTER position_assignment_id"
        );
        $db->exec(
            "UPDATE expert_account_position_assignments eapa
             JOIN (
                 SELECT user_id, MIN(id) AS primary_assignment_id
                 FROM expert_account_position_assignments
                 GROUP BY user_id
             ) first_assignment ON first_assignment.user_id = eapa.user_id
             SET eapa.assignment_type = IF(
                 eapa.id = first_assignment.primary_assignment_id,
                 'primary',
                 'delegated'
             )"
        );
        $db->exec(
            "UPDATE users u
             JOIN expert_account_position_assignments eapa
               ON eapa.user_id = u.id AND eapa.assignment_type = 'primary'
             JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
             SET u.directorate_id = epa.directorate_id,
                 u.expert_position = epa.position_name
             WHERE u.directorate_id IS NULL OR u.expert_position IS NULL"
        );
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             DROP INDEX idx_account_position_user,
             ADD INDEX idx_account_position_user (user_id, assignment_type)'
        );
    }
    $accountAssignmentColumns = $db->query(
        'SHOW COLUMNS FROM expert_account_position_assignments'
    )->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('ended_at', $accountAssignmentColumns, true)) {
        $db->exec('ALTER TABLE expert_account_position_assignments ADD COLUMN ended_at DATETIME NULL AFTER created_at');
    }
    if (!in_array('ended_by', $accountAssignmentColumns, true)) {
        $db->exec('ALTER TABLE expert_account_position_assignments ADD COLUMN ended_by INT UNSIGNED NULL AFTER ended_at');
    }
    if (!in_array('end_reason', $accountAssignmentColumns, true)) {
        $db->exec('ALTER TABLE expert_account_position_assignments ADD COLUMN end_reason VARCHAR(255) NULL AFTER ended_by');
    }
    if (!in_array('active_position_assignment_id', $accountAssignmentColumns, true)) {
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             ADD COLUMN active_position_assignment_id INT UNSIGNED
                 GENERATED ALWAYS AS (IF(ended_at IS NULL, position_assignment_id, NULL)) STORED
                 AFTER end_reason'
        );
    }
    $accountAssignmentIndexes = $db->query(
        "SELECT DISTINCT INDEX_NAME
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'expert_account_position_assignments'"
    )->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('idx_account_position_slot', $accountAssignmentIndexes, true)) {
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             ADD INDEX idx_account_position_slot (position_assignment_id)'
        );
    }
    if (in_array('uq_account_position_assignment', $accountAssignmentIndexes, true)) {
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             DROP INDEX uq_account_position_assignment'
        );
    }
    if (!in_array('uq_active_position_assignment', $accountAssignmentIndexes, true)) {
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             ADD UNIQUE KEY uq_active_position_assignment (active_position_assignment_id)'
        );
    }
    $accountAssignmentIndexes = $db->query(
        "SELECT DISTINCT INDEX_NAME
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'expert_account_position_assignments'"
    )->fetchAll(PDO::FETCH_COLUMN, 0);
    if (in_array('idx_account_position_user', $accountAssignmentIndexes, true)) {
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             DROP INDEX idx_account_position_user,
             ADD INDEX idx_account_position_user (user_id, ended_at, assignment_type)'
        );
    }
    $assignmentForeignKeys = $db->query(
        "SELECT kcu.COLUMN_NAME, rc.CONSTRAINT_NAME, rc.DELETE_RULE
         FROM information_schema.REFERENTIAL_CONSTRAINTS rc
         JOIN information_schema.KEY_COLUMN_USAGE kcu
           ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
          AND kcu.TABLE_NAME = rc.TABLE_NAME
          AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
         WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
           AND rc.TABLE_NAME = 'expert_account_position_assignments'
           AND kcu.COLUMN_NAME IN ('user_id', 'position_assignment_id')"
    )->fetchAll();
    $assignmentForeignKeysByColumn = [];
    foreach ($assignmentForeignKeys as $assignmentForeignKey) {
        $assignmentForeignKeysByColumn[$assignmentForeignKey['COLUMN_NAME']] = $assignmentForeignKey;
    }
    foreach ([
        'user_id' => ['name' => 'fk_account_position_user', 'references' => 'users (id)'],
        'position_assignment_id' => [
            'name' => 'fk_account_position_assignment',
            'references' => 'expert_position_assignments (id)',
        ],
    ] as $columnName => $foreignKeyDefinition) {
        $foreignKey = $assignmentForeignKeysByColumn[$columnName] ?? null;
        if ($foreignKey && $foreignKey['DELETE_RULE'] !== 'RESTRICT') {
            $constraintName = str_replace('`', '``', (string) $foreignKey['CONSTRAINT_NAME']);
            $db->exec(
                'ALTER TABLE expert_account_position_assignments
                 DROP FOREIGN KEY `' . $constraintName . '`'
            );
            $foreignKey = null;
        }
        if (!$foreignKey) {
            $db->exec(
                'ALTER TABLE expert_account_position_assignments
                 ADD CONSTRAINT `' . $foreignKeyDefinition['name'] . '`
                 FOREIGN KEY (' . $columnName . ') REFERENCES '
                    . $foreignKeyDefinition['references'] . ' ON DELETE RESTRICT'
            );
        }
    }
    $assignmentTypeDefinition = $db->query(
        "SELECT COLUMN_TYPE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'expert_account_position_assignments'
           AND COLUMN_NAME = 'assignment_type'"
    )->fetchColumn();
    if (is_string($assignmentTypeDefinition) && strpos($assignmentTypeDefinition, "'official'") === false) {
        $db->exec(
            "ALTER TABLE expert_account_position_assignments
             MODIFY assignment_type ENUM('primary', 'official', 'delegated') NOT NULL DEFAULT 'delegated'"
        );
    }
    $accountAssignmentColumns = $db->query(
        'SHOW COLUMNS FROM expert_account_position_assignments'
    )->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('has_assignment_letter', $accountAssignmentColumns, true)) {
        $db->exec(
            'ALTER TABLE expert_account_position_assignments
             ADD COLUMN has_assignment_letter TINYINT(1) NOT NULL DEFAULT 0 AFTER assignment_type'
        );
        $db->exec(
            "UPDATE expert_account_position_assignments
             SET has_assignment_letter = 1
             WHERE assignment_type = 'delegated'"
        );
    }

    if (!$accountAssignmentsExist) {
        $db->exec(
            "INSERT IGNORE INTO expert_account_position_assignments (user_id, position_assignment_id)
             SELECT u.id, epa.id
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             JOIN expert_position_assignments epa
               ON epa.directorate_id = u.directorate_id
              AND epa.position_name = u.expert_position
             WHERE r.role_name = 'expert_contributor'"
        );
        $db->exec(
            "UPDATE expert_account_position_assignments eapa
             JOIN (
                 SELECT user_id, MIN(id) AS primary_assignment_id
                 FROM expert_account_position_assignments
                 GROUP BY user_id
             ) first_assignment ON first_assignment.user_id = eapa.user_id
             SET eapa.assignment_type = IF(
                 eapa.id = first_assignment.primary_assignment_id,
                 'primary',
                 'delegated'
             )"
        );
        $db->exec(
            "UPDATE users u
             JOIN expert_account_position_assignments eapa
               ON eapa.user_id = u.id AND eapa.assignment_type = 'primary'
             JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
             SET u.directorate_id = epa.directorate_id,
                 u.expert_position = epa.position_name
             WHERE u.directorate_id IS NULL OR u.expert_position IS NULL"
        );
    }

    $serviceRequestColumns = $db->query('SHOW COLUMNS FROM service_requests')->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('assigned_expert_account_id', $serviceRequestColumns, true)) {
        $db->exec(
            'ALTER TABLE service_requests
             ADD COLUMN assigned_expert_account_id INT UNSIGNED NULL AFTER assigned_expert_id,
             ADD INDEX idx_request_expert_account (assigned_expert_account_id)'
        );
    }
    $requestAccountForeignKey = $db->query(
        "SELECT CONSTRAINT_NAME
         FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE()
           AND TABLE_NAME = 'service_requests'
           AND CONSTRAINT_NAME = 'fk_request_expert_account'
           AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    )->fetchColumn();
    if ($requestAccountForeignKey === false) {
        $db->exec(
            'ALTER TABLE service_requests
             ADD CONSTRAINT fk_request_expert_account
             FOREIGN KEY (assigned_expert_account_id) REFERENCES users (id) ON DELETE SET NULL'
        );
    }
    $db->exec(
        "UPDATE service_requests sr
         SET sr.assigned_expert_account_id = (
             SELECT MIN(u.id)
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE u.expert_id = sr.assigned_expert_id
               AND r.role_name = 'expert_contributor'
         )
         WHERE sr.assigned_expert_account_id IS NULL
           AND sr.assigned_expert_id IS NOT NULL"
    );

    $db->exec(
        "CREATE TABLE IF NOT EXISTS directorate_leadership_assignments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            directorate_id TINYINT UNSIGNED NOT NULL,
            assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ended_at DATETIME NULL,
            ended_by INT UNSIGNED NULL,
            end_reason VARCHAR(255) NULL,
            active_directorate_id TINYINT UNSIGNED
                GENERATED ALWAYS AS (IF(ended_at IS NULL, directorate_id, NULL)) STORED,
            UNIQUE KEY uq_active_directorate_leader (active_directorate_id),
            INDEX idx_directorate_leader_user (user_id, ended_at),
            CONSTRAINT fk_directorate_leader_user
                FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $db->exec(
        "INSERT INTO directorate_leadership_assignments (user_id, directorate_id)
         SELECT DISTINCT u.id, u.directorate_id
         FROM users u
         JOIN user_roles ur ON ur.user_id = u.id
         JOIN roles r ON r.id = ur.role_id
         WHERE r.role_name = 'directorate_officer'
           AND u.status = 'active'
           AND u.directorate_id IS NOT NULL
           AND NOT EXISTS (
               SELECT 1
               FROM directorate_leadership_assignments dla
               WHERE dla.user_id = u.id
                 AND dla.ended_at IS NULL
           )"
    );
}

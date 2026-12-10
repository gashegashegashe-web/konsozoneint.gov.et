<?php
/**
 * Settings & Organization Profile Management
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    verifyCSRFOrDie();

    $headName = sanitize($_POST['head_name'] ?? '');
    $headTitle = sanitize($_POST['head_title'] ?? '');
    $headMessage = sanitize($_POST['head_message'] ?? '');
    $vision = sanitize($_POST['vision'] ?? '');
    $mission = sanitize($_POST['mission'] ?? '');
    $strategic = sanitize($_POST['strategic_objectives'] ?? '');
    $coreValues = sanitize($_POST['core_values'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $phonePrimary = sanitize($_POST['phone_primary'] ?? '');
    $phoneSecondary = sanitize($_POST['phone_secondary'] ?? '');
    $emailOfficial = sanitize($_POST['email_official'] ?? '');
    $workingHours = sanitize($_POST['working_hours'] ?? '');

    $stmt = $db->prepare("
        UPDATE organization_profile SET
            head_name = :head_name,
            head_title = :head_title,
            head_message = :head_message,
            vision = :vision,
            mission = :mission,
            strategic_objectives = :strategic,
            core_values = :core_values,
            address = :address,
            phone_primary = :phone_primary,
            phone_secondary = :phone_secondary,
            email_official = :email_official,
            working_hours = :working_hours
        WHERE id = 1
    ");
    $stmt->execute([
        ':head_name' => $headName,
        ':head_title' => $headTitle,
        ':head_message' => $headMessage,
        ':vision' => $vision,
        ':mission' => $mission,
        ':strategic' => $strategic,
        ':core_values' => $coreValues,
        ':address' => $address,
        ':phone_primary' => $phonePrimary,
        ':phone_secondary' => $phoneSecondary,
        ':email_official' => $emailOfficial,
        ':working_hours' => $workingHours
    ]);

    logAudit('Updated Organization Profile', 'organization_profile', 1);
    setFlash('success', 'Organization profile, leadership message, and contact information updated successfully.');
    header('Location: settings.php');
    exit;
}

$profile = getOrgProfile();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Settings | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }</style>
</head>
<body class="p-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<div class="container">
    <?php renderFlash(); ?>

    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
        <form action="settings.php" method="POST">
            <?= getCSRFInput() ?>
            <input type="hidden" name="action" value="update_profile">

            <!-- Leadership Information -->
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-person-badge text-primary me-2"></i> Office Head & Message</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Office Head Name</label>
                    <input type="text" name="head_name" class="form-control" value="<?= htmlspecialchars($profile['head_name'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Official Title</label>
                    <input type="text" name="head_title" class="form-control" value="<?= htmlspecialchars($profile['head_title'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Official Message to Public & Stakeholders</label>
                    <textarea name="head_message" class="form-control" rows="4"><?= htmlspecialchars($profile['head_message'] ?? '') ?></textarea>
                </div>
            </div>

            <hr class="my-4">

            <!-- Strategic Framework -->
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-compass text-success me-2"></i> Vision, Mission & Values</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Vision Statement</label>
                    <textarea name="vision" class="form-control" rows="3"><?= htmlspecialchars($profile['vision'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Mission Statement</label>
                    <textarea name="mission" class="form-control" rows="3"><?= htmlspecialchars($profile['mission'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Strategic Objectives</label>
                    <textarea name="strategic_objectives" class="form-control" rows="3"><?= htmlspecialchars($profile['strategic_objectives'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Core Values</label>
                    <textarea name="core_values" class="form-control" rows="3"><?= htmlspecialchars($profile['core_values'] ?? '') ?></textarea>
                </div>
            </div>

            <hr class="my-4">

            <!-- Contact & Location -->
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-geo-alt text-danger me-2"></i> Contact Details & Office Location</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Physical Address</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($profile['address'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Official Email</label>
                    <input type="email" name="email_official" class="form-control" value="<?= htmlspecialchars($profile['email_official'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Primary Phone</label>
                    <input type="text" name="phone_primary" class="form-control" value="<?= htmlspecialchars($profile['phone_primary'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Secondary Phone</label>
                    <input type="text" name="phone_secondary" class="form-control" value="<?= htmlspecialchars($profile['phone_secondary'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Working Hours</label>
                    <input type="text" name="working_hours" class="form-control" value="<?= htmlspecialchars($profile['working_hours'] ?? '') ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow">
                Save & Update Website Settings
            </button>
        </form>
    </div>

</div>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

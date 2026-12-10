<?php
/**
 * Technology & Innovation Administration (CRUD)
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();

// Handle Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM technologies WHERE id = :id");
        $stmt->execute([':id' => $id]);
        logAudit('Deleted Technology', 'technologies', $id);
        setFlash('success', 'Technology innovation deleted successfully.');
        header('Location: technologies.php');
        exit;
    }

    if ($action === 'save') {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $catId = (int)$_POST['category_id'];
        $title = sanitize($_POST['title']);
        $intro = sanitize($_POST['short_introduction']);
        $problem = sanitize($_POST['problem_addressed']);
        $solution = sanitize($_POST['proposed_solution']);
        $specs = sanitize($_POST['technical_specifications'] ?? '');
        $materials = sanitize($_POST['materials_equipment'] ?? '');
        $process = sanitize($_POST['development_process'] ?? '');
        $benefits = sanitize($_POST['benefits_applications'] ?? '');
        $team = sanitize($_POST['innovator_or_team'] ?? '');
        $devDate = !empty($_POST['development_date']) ? $_POST['development_date'] : null;
        $status = sanitize($_POST['status'] ?? 'published');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-')) . '-' . rand(100, 999);

        if ($id) {
            $stmt = $db->prepare("
                UPDATE technologies SET 
                    category_id = :cat, title = :title, short_introduction = :intro,
                    problem_addressed = :problem, proposed_solution = :solution,
                    technical_specifications = :specs, materials_equipment = :materials,
                    development_process = :process, benefits_applications = :benefits,
                    innovator_or_team = :team, development_date = :dev_date,
                    status = :status, is_featured = :feat
                WHERE id = :id
            ");
            $stmt->execute([
                ':cat' => $catId, ':title' => $title, ':intro' => $intro,
                ':problem' => $problem, ':solution' => $solution,
                ':specs' => $specs, ':materials' => $materials,
                ':process' => $process, ':benefits' => $benefits,
                ':team' => $team, ':dev_date' => $devDate,
                ':status' => $status, ':feat' => $isFeatured, ':id' => $id
            ]);
            logAudit('Updated Technology', 'technologies', $id, "Updated title: $title");
            setFlash('success', 'Technology details updated successfully.');
        } else {
            $stmt = $db->prepare("
                INSERT INTO technologies (
                    category_id, title, slug, short_introduction,
                    problem_addressed, proposed_solution, technical_specifications,
                    materials_equipment, development_process, benefits_applications,
                    innovator_or_team, development_date, status, is_featured, created_by
                ) VALUES (
                    :cat, :title, :slug, :intro,
                    :problem, :solution, :specs,
                    :materials, :process, :benefits,
                    :team, :dev_date, :status, :feat, :uid
                )
            ");
            $stmt->execute([
                ':cat' => $catId, ':title' => $title, ':slug' => $slug, ':intro' => $intro,
                ':problem' => $problem, ':solution' => $solution, ':specs' => $specs,
                ':materials' => $materials, ':process' => $process, ':benefits' => $benefits,
                ':team' => $team, ':dev_date' => $devDate, ':status' => $status, ':feat' => $isFeatured,
                ':uid' => $_SESSION['user_id']
            ]);
            logAudit('Created Technology', 'technologies', (int)$db->lastInsertId(), "Created title: $title");
            setFlash('success', 'New technology entry published successfully.');
        }
        header('Location: technologies.php');
        exit;
    }
}

// Fetch technologies
$technologies = $db->query("
    SELECT t.*, c.name as category_name 
    FROM technologies t 
    JOIN technology_categories c ON t.category_id = c.id 
    ORDER BY t.created_at DESC
")->fetchAll();

$categories = $db->query("SELECT * FROM technology_categories ORDER BY name ASC")->fetchAll();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editItem = null;
if ($editId > 0) {
    $stmt = $db->prepare("SELECT * FROM technologies WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editItem = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Technologies | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }</style>
</head>
<body class="p-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<div class="container-fluid">
    <?php renderFlash(); ?>

    <div class="row g-4">
        <!-- List Table -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-3">Technology Entries (<?= count($technologies) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Team / Innovator</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($technologies)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No technology entries have been added yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($technologies as $t): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($t['title']) ?></strong>
                                            <?php if ($t['is_featured']): ?>
                                                <span class="badge bg-warning text-dark ms-1">Featured</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-primary border"><?= htmlspecialchars($t['category_name']) ?></span></td>
                                        <td><small class="text-muted"><?= htmlspecialchars($t['innovator_or_team'] ?? 'KZIT') ?></small></td>
                                        <td><span class="badge bg-success"><?= htmlspecialchars($t['status']) ?></span></td>
                                        <td>
                                            <a href="technologies.php?edit=<?= $t['id'] ?>#techForm" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                            <form action="technologies.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this technology?');">
                                                <?= getCSRFInput() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add / Edit Form -->
        <div class="col-12" id="techForm">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-navy mb-3">
                    <i class="bi bi-cpu-fill text-primary me-2"></i>
                    <?= $editItem ? 'Edit Technology #' . $editItem['id'] : 'Register New Innovation' ?>
                </h5>

                <form action="technologies.php" method="POST">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="save">
                    <?php if ($editItem): ?>
                        <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Technology Title *</label>
                        <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($editItem['title'] ?? '') ?>" placeholder="e.g. Solar Terrace Irrigation Pump">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($editItem && $editItem['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Short Introduction *</label>
                        <textarea name="short_introduction" class="form-control" rows="2" required placeholder="A brief summary..."><?= htmlspecialchars($editItem['short_introduction'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-danger">Problem Addressed *</label>
                        <textarea name="problem_addressed" class="form-control" rows="2" required placeholder="Describe the community/agricultural problem..."><?= htmlspecialchars($editItem['problem_addressed'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-success">Proposed Solution *</label>
                        <textarea name="proposed_solution" class="form-control" rows="2" required placeholder="Describe the technology solution..."><?= htmlspecialchars($editItem['proposed_solution'] ?? '') ?></textarea>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Technical Specs</label>
                            <input type="text" name="technical_specifications" class="form-control" value="<?= htmlspecialchars($editItem['technical_specifications'] ?? '') ?>" placeholder="Power, capacity, head...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Innovator / Team</label>
                            <input type="text" name="innovator_or_team" class="form-control" value="<?= htmlspecialchars($editItem['innovator_or_team'] ?? '') ?>" placeholder="Team name...">
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="featCheck" <?= (!empty($editItem['is_featured'])) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="featCheck">Display on Homepage as Featured Technology</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-bold rounded-pill px-4">
                            <?= $editItem ? 'Save Changes' : 'Publish Technology' ?>
                        </button>
                        <?php if ($editItem): ?>
                            <a href="technologies.php" class="btn btn-outline-secondary rounded-pill px-3">Cancel Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

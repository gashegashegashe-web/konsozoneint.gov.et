<?php
/**
 * PAGE 3: TECHNOLOGY AND INNOVATION
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Technologies & Innovations";
$db = getDB();

$categories = $db->query("SELECT * FROM technology_categories ORDER BY sort_order ASC")->fetchAll();

// Handle category filter query parameter if present
$selectedCategory = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "SELECT t.*, c.name as category_name, c.icon_class 
        FROM technologies t 
        JOIN technology_categories c ON t.category_id = c.id 
        WHERE t.status = 'published'";
$params = [];

if ($selectedCategory > 0) {
    $sql .= " AND t.category_id = :cat_id";
    $params[':cat_id'] = $selectedCategory;
}

if (!empty($searchQuery)) {
    $sql .= " AND (t.title LIKE :search_title OR t.short_introduction LIKE :search_intro OR t.problem_addressed LIKE :search_problem)";
    $searchPattern = '%' . $searchQuery . '%';
    $params[':search_title'] = $searchPattern;
    $params[':search_intro'] = $searchPattern;
    $params[':search_problem'] = $searchPattern;
}

$sql .= " ORDER BY t.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$technologies = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Page Header -->
<div class="bg-navy py-5 text-white">
    <div class="container py-3">
        <span class="badge bg-warning text-dark fw-bold mb-2 text-uppercase">Grassroots & Modern Tech</span>
        <h1 class="display-6 fw-bold mb-2">Technologies and Innovations</h1>
        <p class="text-light-50 mb-0">Showcasing grassroots inventions, engineering prototypes, and digital solutions developed in Konso Zone.</p>
    </div>
</div>

<div class="container py-5">
    <!-- Search & Filter Controls -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-5 bg-white">
        <form method="GET" action="technology.php" class="row g-3 align-items-center">
            <div class="col-lg-5 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" id="techSearchInput" class="form-control bg-light border-start-0" placeholder="Search technologies, problems, materials..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
            </div>
            <div class="col-lg-5 col-md-6">
                <select name="cat" class="form-select bg-light" onchange="this.form.submit()">
                    <option value="0">All 13 Technology Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($selectedCategory == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-12 d-grid">
                <button type="submit" class="btn btn-primary fw-bold">Filter</button>
            </div>
        </form>

        <!-- Category Pills for quick selection -->
        <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
            <a href="technology.php" class="btn btn-sm <?= ($selectedCategory == 0) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill">All</a>
            <?php foreach ($categories as $cat): ?>
                <a href="technology.php?cat=<?= $cat['id'] ?>" class="btn btn-sm <?= ($selectedCategory == $cat['id']) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill">
                    <i class="bi <?= htmlspecialchars($cat['icon_class'] ?? 'bi-cpu') ?> me-1"></i> <?= htmlspecialchars($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Technology Cards Grid -->
    <div class="row g-4">
        <?php if (empty($technologies)): ?>
            <div class="col-12 text-center py-5">
                <div class="icon-box-lg bg-light text-muted mx-auto mb-3"><i class="bi bi-cpu fs-1"></i></div>
                <h5 class="fw-bold text-navy">No technologies found</h5>
                <p class="text-muted">Try resetting search keywords or category filters.</p>
                <a href="technology.php" class="btn btn-outline-primary rounded-pill px-4">Reset Filters</a>
            </div>
        <?php else: ?>
            <?php foreach ($technologies as $tech): ?>
                <div class="col-lg-4 col-md-6 tech-search-item">
                    <div class="card card-hover h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
                            <span class="badge badge-subtle-primary tech-cat">
                                <i class="bi <?= htmlspecialchars($tech['icon_class'] ?? 'bi-cpu') ?> me-1"></i>
                                <?= htmlspecialchars($tech['category_name']) ?>
                            </span>
                            <?php if ($tech['is_featured']): ?>
                                <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i> Featured</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body p-4 d-flex flex-column">
                            <h5 class="fw-bold text-navy mb-2 tech-title"><?= htmlspecialchars($tech['title']) ?></h5>
                            <p class="text-muted small mb-3 tech-desc"><?= htmlspecialchars($tech['short_introduction']) ?></p>
                            
                            <div class="bg-light p-3 rounded-3 small mb-3">
                                <div class="mb-1 text-danger">
                                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Problem:</strong> 
                                    <?= htmlspecialchars(substr($tech['problem_addressed'], 0, 80)) ?>...
                                </div>
                                <div class="text-success">
                                    <strong><i class="bi bi-check-circle-fill me-1"></i> Solution:</strong> 
                                    <?= htmlspecialchars(substr($tech['proposed_solution'], 0, 80)) ?>...
                                </div>
                            </div>

                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="bi bi-person me-1"></i> <?= htmlspecialchars($tech['innovator_or_team'] ?? 'Innovation Team') ?>
                                </small>
                                <a href="technology_details.php?id=<?= $tech['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                    View Full Specs &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Technology Details Page
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$techId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = getDB();

$stmt = $db->prepare("
    SELECT t.*, c.name as category_name, c.icon_class 
    FROM technologies t 
    JOIN technology_categories c ON t.category_id = c.id 
    WHERE t.id = :id AND t.status = 'published'
    LIMIT 1
");
$stmt->execute([':id' => $techId]);
$tech = $stmt->fetch();

if (!$tech) {
    header('Location: research.php');
    exit;
}

$pageTitle = $tech['title'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="bg-navy py-5 text-white">
    <div class="container py-3">
        <a href="research.php" class="text-light-50 text-decoration-none small mb-2 d-inline-block">
            &larr; Back to Research and Innovation
        </a>
        <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge bg-primary"><i class="bi <?= htmlspecialchars($tech['icon_class'] ?? 'bi-cpu') ?> me-1"></i> <?= htmlspecialchars($tech['category_name']) ?></span>
            <?php if ($tech['development_date']): ?>
                <span class="badge bg-secondary"><i class="bi bi-calendar3 me-1"></i> <?= htmlspecialchars($tech['development_date']) ?></span>
            <?php endif; ?>
        </div>
        <h1 class="display-6 fw-bold mb-2"><?= htmlspecialchars($tech['title']) ?></h1>
        <p class="text-light-50 lead fs-6 mb-0"><?= htmlspecialchars($tech['short_introduction']) ?></p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-lg-8">
            <!-- Problem & Proposed Solution -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card h-100 p-4 border-0 shadow-sm rounded-4 border-top border-danger border-4 bg-white">
                        <h5 class="fw-bold text-danger mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i> Problem Addressed</h5>
                        <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($tech['problem_addressed'])) ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 p-4 border-0 shadow-sm rounded-4 border-top border-success border-4 bg-white">
                        <h5 class="fw-bold text-success mb-2"><i class="bi bi-check-circle-fill me-2"></i> Proposed Solution</h5>
                        <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($tech['proposed_solution'])) ?></p>
                    </div>
                </div>
            </div>

            <!-- Technical Specifications -->
            <?php if (!empty($tech['technical_specifications'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-sliders text-primary me-2"></i> Technical Specifications</h5>
                    <div class="bg-light p-3 rounded-3 font-monospace small text-dark">
                        <?= nl2br(htmlspecialchars($tech['technical_specifications'])) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Materials & Equipment Used -->
            <?php if (!empty($tech['materials_equipment'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-tools text-warning me-2"></i> Materials and Equipment Used</h5>
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($tech['materials_equipment'])) ?></p>
                </div>
            <?php endif; ?>

            <!-- Development Process -->
            <?php if (!empty($tech['development_process'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-diagram-3 text-info me-2"></i> Development & Implementation Process</h5>
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($tech['development_process'])) ?></p>
                </div>
            <?php endif; ?>

            <!-- Benefits & Community Applications -->
            <?php if (!empty($tech['benefits_applications'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-heart-pulse text-danger me-2"></i> Benefits and Applications</h5>
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($tech['benefits_applications'])) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar Details -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-info-circle text-primary me-2"></i> Project Metadata</h5>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                        <span class="text-muted">Category:</span>
                        <strong class="text-dark"><?= htmlspecialchars($tech['category_name']) ?></strong>
                    </li>
                    <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                        <span class="text-muted">Innovator/Team:</span>
                        <strong class="text-dark"><?= htmlspecialchars($tech['innovator_or_team'] ?? 'KZIT Engineering Unit') ?></strong>
                    </li>
                    <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                        <span class="text-muted">Development Date:</span>
                        <strong class="text-dark"><?= htmlspecialchars($tech['development_date'] ?? 'Documented') ?></strong>
                    </li>
                    <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                        <span class="text-muted">Status:</span>
                        <span class="badge bg-success">Verified & Published</span>
                    </li>
                </ul>

                <hr class="my-3">

                <button class="btn btn-outline-primary w-100 btn-sm mb-2" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Technical Factsheet
                </button>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-light">
                <h6 class="fw-bold text-navy mb-2">Want to Adopt or Adapt this Tech?</h6>
                <p class="small text-muted mb-3">Our engineers offer technical consultation, blue-print sharing, and community training.</p>
                <a href="<?= BASE_URL ?>service_request.php" class="btn btn-primary btn-sm rounded-pill w-100 fw-bold">
                    Inquire via Service Request
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

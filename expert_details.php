<?php
/**
 * Expert Profile Details Page
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$expertId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = getDB();

$stmt = $db->prepare(
    "SELECT * FROM experts
     WHERE id = :id
       AND (
         status = 'active'
         AND (start_date IS NULL OR start_date <= CURRENT_DATE)
         AND (end_date IS NULL OR end_date >= CURRENT_DATE)
         OR status = 'on_leave'
       )
     LIMIT 1"
);
$stmt->execute([':id' => $expertId]);
$expert = $stmt->fetch();

if (!$expert) {
    header('Location: experts.php');
    exit;
}

$termStart = $expert['start_date'] ? new DateTimeImmutable($expert['start_date']) : null;
$termEnd = $expert['end_date'] ? new DateTimeImmutable($expert['end_date']) : new DateTimeImmutable('today');
$termDuration = $termStart ? $termStart->diff($termEnd) : null;
$termDurationParts = [];
if ($termDuration !== null) {
    if ($termDuration->y > 0) {
        $termDurationParts[] = $termDuration->y . ' year' . ($termDuration->y === 1 ? '' : 's');
    }
    if ($termDuration->m > 0) {
        $termDurationParts[] = $termDuration->m . ' month' . ($termDuration->m === 1 ? '' : 's');
    }
}
$termDurationText = $termDurationParts !== [] ? implode(', ', $termDurationParts) : 'Less than 1 month';
$termFromText = $termStart ? $termStart->format('F j, Y') : '';
$termToText = $expert['end_date']
    ? (new DateTimeImmutable($expert['end_date']))->format('F j, Y')
    : 'Present';

$expertName = expertDisplayName($expert);
$pageTitle = $expertName . " - Professional Profile";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner with-us-route-banner">
    <div class="container py-3">
        <a href="experts.php" class="text-light-50 text-decoration-none small mb-2 d-inline-block">
            &larr; Back to Experts & Professional Team
        </a>
        <div class="row">
            <div class="col-12">
                <h1 class="display-6 fw-bold mb-1"><?= htmlspecialchars($expertName) ?></h1>
                <p class="text-warning fw-semibold mb-1 fs-5"><?= htmlspecialchars($expert['job_title']) ?></p>
                <p class="text-light-50 small mb-0"><i class="bi bi-building me-1"></i> <?= htmlspecialchars($expert['department']) ?></p>
                <?php if (($expert['status'] ?? 'active') === 'on_leave'): ?>
                    <span class="badge text-bg-warning mt-3">On Leave</span>
                    <p class="text-light-50 small mt-2 mb-0">
                        <?php if ($termFromText !== ''): ?>
                            Position date: From <?= htmlspecialchars($termFromText, ENT_QUOTES, 'UTF-8') ?> to <?= htmlspecialchars($termToText, ENT_QUOTES, 'UTF-8') ?>.<br>
                        <?php endif; ?>
                        Worked in this position for <?= htmlspecialchars($termDurationText, ENT_QUOTES, 'UTF-8') ?>.
                        <?= (int) $expert['work_experience_years'] ?>+ years of total professional experience.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-lg-8">
            <!-- Biography -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i> Professional Biography</h5>
                <p class="text-secondary leading-relaxed mb-0">
                    <?= nl2br(htmlspecialchars($expert['professional_biography'])) ?>
                </p>
            </div>

            <!-- Technical Skills & Specialization -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 bg-white">
                        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-cpu-fill text-primary me-2"></i> Technical Skills</h6>
                        <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($expert['technical_skills'])) ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 bg-white">
                        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-award-fill text-warning me-2"></i> Specialization</h6>
                        <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($expert['specialization'])) ?></p>
                    </div>
                </div>
            </div>

            <!-- Major Projects & Certifications -->
            <?php if (!empty($expert['major_projects'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-folder-check text-success me-2"></i> Major Projects & Contributions</h5>
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($expert['major_projects'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($expert['research_interests'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-search-heart text-info me-2"></i> Research Interests</h5>
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($expert['research_interests'])) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar Credentials -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-patch-check-fill text-primary me-2"></i> Qualifications</h5>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item px-0 py-2">
                        <span class="text-muted d-block">Education:</span>
                        <strong class="text-dark"><?= htmlspecialchars($expert['educational_qualification']) ?></strong>
                    </li>
                    <li class="list-group-item px-0 py-2">
                        <span class="text-muted d-block">Professional Experience:</span>
                        <strong class="text-dark"><?= $expert['work_experience_years'] ?>+ Years</strong>
                    </li>
                    <?php if (!empty($expert['certifications'])): ?>
                        <li class="list-group-item px-0 py-2">
                            <span class="text-muted d-block">Certifications:</span>
                            <span class="text-dark"><?= htmlspecialchars($expert['certifications']) ?></span>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <?php if (!empty($expert['official_email'])): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-light">
                    <h6 class="fw-bold text-navy mb-2"><i class="bi bi-envelope text-primary me-2"></i> Official Contact</h6>
                    <p class="small text-muted mb-2">For institutional consultations and technical projects:</p>
                    <a href="mailto:<?= htmlspecialchars($expert['official_email']) ?>" class="small fw-bold text-primary text-break">
                        <?= htmlspecialchars($expert['official_email']) ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

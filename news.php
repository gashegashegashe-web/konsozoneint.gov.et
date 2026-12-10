<?php
/**
 * PAGE 7: NEWS AND ACTIVITIES
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "News & Activities";
$db = getDB();

$selectedType = $_GET['type'] ?? '';
$types = ['Office Activity', 'Exhibition', 'Competition', 'Training', 'Workshop', 'Research', 'Community', 'Official Announcement'];

$sql = "SELECT * FROM news WHERE status = 'published' AND author_id IS NOT NULL";
$params = [];
if (!empty($selectedType) && in_array($selectedType, $types)) {
    $sql .= " AND news_type = :ntype";
    $params[':ntype'] = $selectedType;
}
$sql .= " ORDER BY publication_date DESC, created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$newsItems = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Banner -->
<div class="bg-navy py-5 text-white">
    <div class="container py-3">
        <span class="badge bg-warning text-dark fw-bold mb-2 text-uppercase">Information Dispatch</span>
        <h1 class="display-6 fw-bold mb-2">News and Office Activities</h1>
        <p class="text-light-50 mb-0">Official bulletins, exhibitions, training schedules, and institutional announcements from Konso Zone.</p>
    </div>
</div>

<div class="container py-5">
    <!-- Filter Pills -->
    <div class="d-flex flex-wrap gap-2 justify-content-center mb-5">
        <a href="news.php" class="btn btn-sm <?= empty($selectedType) ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill px-3 py-2 fw-semibold">
            All Updates
        </a>
        <?php foreach ($types as $t): ?>
            <a href="news.php?type=<?= urlencode($t) ?>" class="btn btn-sm <?= ($selectedType === $t) ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill px-3 py-2 fw-semibold">
                <?= htmlspecialchars($t) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <?php foreach ($newsItems as $item): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card card-hover h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white d-flex flex-column">
                    <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                        <span class="badge bg-primary"><?= htmlspecialchars($item['news_type']) ?></span>
                        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i> <?= htmlspecialchars($item['publication_date']) ?></small>
                    </div>
                    <div class="card-body p-4 d-flex flex-column">
                        <h5 class="fw-bold text-navy mb-2"><?= htmlspecialchars($item['title']) ?></h5>
                        <p class="text-muted small mb-3"><?= htmlspecialchars($item['summary']) ?></p>
                        
                        <div class="bg-light p-3 rounded-3 small text-secondary mb-3 mt-auto">
                            <?= nl2br(htmlspecialchars(substr($item['content'], 0, 150))) ?>...
                        </div>

                        <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="bi bi-eye me-1"></i> <?= $item['views_count'] ?> views</small>
                            <span class="text-primary small fw-bold">Official Release</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

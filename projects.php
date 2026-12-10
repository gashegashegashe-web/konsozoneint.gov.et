<?php
/**
 * PAGE 6: PROJECTS AND ACHIEVEMENTS
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Projects & Achievements";
$db = getDB();

$selectedType = $_GET['type'] ?? '';
$types = ['Institutional', 'Community-based', 'Student Innovation', 'R&D'];
$selectedType = is_string($selectedType) && in_array($selectedType, $types, true) ? $selectedType : '';

$sql = 'SELECT id, title, content, category, media_path, media_type, created_at
        FROM project_posts
        WHERE status = :status';
$params = [];
if ($selectedType !== '') {
    $sql .= ' AND category = :category';
    $params[':category'] = $selectedType;
}
$params[':status'] = 'published';
$sql .= ' ORDER BY created_at DESC, id DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$projectPosts = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Banner -->
<div class="page-banner with-us-route-banner projects-page-hero">
    <div class="container py-3 text-center">
        <h1 class="display-6 fw-bold mb-2 mx-auto">Projects and Achievements</h1>
        <p class="mb-0">Explore the office’s recorded initiatives, objectives, implementation progress, results, and project partners.</p>
    </div>
</div>

<div class="container py-5">
    <div class="with-us-filter-list" aria-label="Filter projects by type">
        <a href="projects.php" class="with-us-filter-pill<?= empty($selectedType) ? ' active' : '' ?>">
            All Project Types
        </a>
        <?php foreach ($types as $t): ?>
            <a href="projects.php?type=<?= urlencode($t) ?>" class="with-us-filter-pill<?= ($selectedType === $t) ? ' active' : '' ?>">
                <?= htmlspecialchars($t) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="row g-4<?= !$projectPosts ? ' justify-content-center' : '' ?>">
        <?php foreach ($projectPosts as $post): ?>
            <div class="col-md-6 col-xl-4">
                <article id="project-<?= (int) $post['id'] ?>" class="with-us-project-card h-100">
                    <?php $mediaUrl = BASE_URL . ltrim((string) $post['media_path'], '/'); ?>
                    <?php if ($post['media_type'] === 'video'): ?>
                        <video class="project-post-media" controls preload="metadata">
                            <source src="<?= htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8') ?>">
                            Your browser does not support video playback.
                        </video>
                    <?php else: ?>
                        <img class="project-post-media" src="<?= htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <?php endif; ?>
                    <div class="with-us-project-meta">
                        <span class="badge badge-subtle-primary"><?= htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <h2 class="h3"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= nl2br(htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8')) ?></p>
                </article>
            </div>
        <?php endforeach; ?>
        <?php if (!$projectPosts): ?>
            <div class="col-12 col-lg-8">
                <div class="with-us-empty text-center">
                    <i class="bi bi-kanban" aria-hidden="true"></i>
                    <h2>No projects are currently available</h2>
                    <p>Please check back later for project updates.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

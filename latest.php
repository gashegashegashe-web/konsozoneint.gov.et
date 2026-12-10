<?php
/**
 * LATEST PORTAL (NEWS, GALLERY, ANNOUNCEMENTS, VACANCIES)
 * Konso Zone Innovation and Technology Office
 * In line with Ministry of Innovation and Technology (MInT) Portal Information Architecture.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$requestedTab = $_GET['tab'] ?? '';
$requestedTab = is_string($requestedTab) ? $requestedTab : '';
$validTabs = ['news', 'gallery', 'announcement', 'vacancy'];
$currentTab = is_string($requestedTab) && in_array($requestedTab, $validTabs, true) ? $requestedTab : '';
$pageTitle = $currentTab === 'gallery'
    ? 'Media Gallery'
    : ($currentTab === '' ? 'Latest Updates' : 'Latest - ' . ucfirst($currentTab));
$db = getDB();

// Fetch administrator-published Latest posts
$latestPosts = $db->query(
    "SELECT * FROM news
     WHERE status = 'published' AND author_id IS NOT NULL
     ORDER BY publication_date DESC, created_at DESC"
)->fetchAll();
$newsList = array_values(array_filter(
    $latestPosts,
    static fn (array $post): bool => !in_array($post['news_type'], ['Official Announcement', 'Vacancy'], true)
));
$vacancyList = array_values(array_filter(
    $latestPosts,
    static fn (array $post): bool => $post['news_type'] === 'Vacancy'
));
$galleryCategories = [
    'Technology Demonstration',
    'Innovation Exhibition',
    'Training Activity',
    'Expert Activity',
    'Project Implementation',
    'Community Technology',
];
$requestedGalleryCategory = $_GET['cat'] ?? '';
$selectedGalleryCategory = is_string($requestedGalleryCategory)
    && in_array($requestedGalleryCategory, $galleryCategories, true)
        ? $requestedGalleryCategory
        : '';
$galleryQueryParams = [];
$gallerySql = 'SELECT * FROM gallery WHERE author_id IS NOT NULL';
if ($currentTab === 'gallery' && $selectedGalleryCategory !== '') {
    $gallerySql .= ' AND category = :category';
    $galleryQueryParams[':category'] = $selectedGalleryCategory;
}
$gallerySql .= ' ORDER BY created_at DESC, id DESC';
$galleryStatement = $db->prepare($gallerySql);
$galleryStatement->execute($galleryQueryParams);
$galleryList = $galleryStatement->fetchAll();
$announcements = array_values(array_filter(
    $latestPosts,
    static fn (array $post): bool => $post['news_type'] === 'Official Announcement'
));
$galleryTabPosts = $currentTab === 'gallery' ? $galleryList : [];
$galleryGroups = [];
if ($currentTab === 'gallery') {
    if ($galleryTabPosts) {
        $galleryImageSql = 'SELECT gi.gallery_id, gi.media_path
                            FROM gallery_images gi
                            INNER JOIN gallery g ON g.id = gi.gallery_id
                            WHERE g.author_id IS NOT NULL';
        if ($selectedGalleryCategory !== '') {
            $galleryImageSql .= ' AND g.category = :category';
        }
        $galleryImageSql .= ' ORDER BY g.created_at DESC, g.id DESC, gi.sort_order ASC, gi.id ASC';
        $galleryImageStatement = $db->prepare($galleryImageSql);
        $galleryImageStatement->execute($galleryQueryParams);
        $galleryImagesByPost = [];
        foreach ($galleryImageStatement->fetchAll() as $galleryImage) {
            $galleryImagesByPost[(int) $galleryImage['gallery_id']][] = $galleryImage['media_path'];
        }

        foreach ($galleryTabPosts as $galleryPost) {
            $galleryId = (int) $galleryPost['id'];
            $imagePaths = $galleryImagesByPost[$galleryId] ?? [$galleryPost['media_path']];
            $imageCount = count($imagePaths);
            $photos = [];
            foreach ($imagePaths as $imageIndex => $imagePath) {
                $photos[] = [
                    'media_path' => $imagePath,
                    'photo_number' => $imageIndex + 1,
                    'photo_count' => $imageCount,
                ];
            }
            $galleryGroups[] = [
                'id' => $galleryId,
                'title' => $galleryPost['title'],
                'category' => $galleryPost['category'],
                'caption' => $galleryPost['caption'],
                'event_date' => $galleryPost['event_date'],
                'photos' => $photos,
            ];
        }
    }
}

$latestPage = [
    'news' => [
        'title' => 'News and Office Activities',
        'description' => 'Official bulletins, exhibitions, training schedules, and institutional announcements from Konso Zone.',
        'emptyIcon' => 'bi-newspaper',
        'emptyTitle' => 'No news posts have been published yet',
        'emptyDescription' => 'News and office activity updates will appear here after they are published by an administrator.',
    ],
    'gallery' => [
        'title' => 'Media Gallery',
        'description' => 'Documenting technology demonstrations, exhibitions, trainings, and field deployments across Konso Zone.',
        'emptyIcon' => 'bi-images',
        'emptyTitle' => 'No gallery posts have been published yet',
        'emptyDescription' => 'Photos and videos will appear here after they are published by an administrator.',
    ],
    'announcement' => [
        'title' => 'Office Announcements',
        'description' => 'Official notices and announcements published by the Konso Zone Innovation Technology Office.',
        'emptyIcon' => 'bi-megaphone',
        'emptyTitle' => 'No announcements have been published yet',
        'emptyDescription' => 'Official announcements will appear here after they are published by an administrator.',
    ],
    'vacancy' => [
        'title' => 'Job Vacancies and Internships',
        'description' => 'Employment and internship notices from the office.',
        'emptyIcon' => 'bi-briefcase',
        'emptyTitle' => 'No vacancies are currently published',
        'emptyDescription' => 'Vacancy notices will appear here when published by the office.',
    ],
];
$latestHeroTitle = $currentTab === '' ? 'Latest Updates' : $latestPage[$currentTab]['title'];
$latestHeroDescription = $currentTab === ''
    ? 'News, announcements, and gallery posts published by the office.'
    : $latestPage[$currentTab]['description'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="page-banner latest-page-hero">
    <div class="container py-5">
        <div class="latest-hero-content<?= $currentTab === 'gallery' ? ' latest-gallery-hero-content' : '' ?>">
            <?php if ($currentTab === ''): ?>
                <span class="latest-hero-eyebrow">Office Updates</span>
            <?php endif; ?>
            <h1 class="display-6 fw-bold mb-2"><?= htmlspecialchars($latestHeroTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="mb-0"><?= htmlspecialchars($latestHeroDescription, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($currentTab !== 'gallery'): ?>
            <nav class="latest-hero-nav" aria-label="Latest content categories">
                <?php foreach (['news' => 'News', 'gallery' => 'Gallery', 'announcement' => 'Announcement', 'vacancy' => 'Vacancy'] as $tab => $label): ?>
                    <a class="latest-hero-link<?= $currentTab === $tab ? ' is-active' : '' ?>" href="<?= BASE_URL ?>latest.php?tab=<?= rawurlencode($tab) ?>"<?= $currentTab === $tab ? ' aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php endif; ?>
        </div>
    </div>
    <span class="latest-hero-orb latest-hero-orb-one" aria-hidden="true"></span>
    <span class="latest-hero-orb latest-hero-orb-two" aria-hidden="true"></span>
</section>

<main class="container py-5">
    <?php if ($currentTab === ''): ?>
        <?php if (!$latestPosts && !$galleryList): ?>
            <div class="latest-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                <h2>No posts have been published yet</h2>
                <p>News, announcements, and gallery posts will appear here after an administrator publishes them.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($latestPosts as $item): ?>
                    <div class="col-lg-4 col-md-6">
                        <article class="card card-hover h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                            <?php if (!empty($item['featured_video'])): ?>
                                <video class="w-100" controls preload="metadata" aria-label="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>">
                                    <source src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_video'], '/'), ENT_QUOTES, 'UTF-8') ?>">
                                    Your browser does not support video playback.
                                </video>
                            <?php elseif (!empty($item['featured_image']) && $item['news_type'] !== 'Official Announcement'): ?>
                                <img class="img-fluid" src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <?php endif; ?>
                            <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                                <span class="badge bg-primary"><?= htmlspecialchars($item['news_type'], ENT_QUOTES, 'UTF-8') ?></span>
                                <time class="text-muted small" datetime="<?= htmlspecialchars($item['publication_date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['publication_date'], ENT_QUOTES, 'UTF-8') ?></time>
                            </div>
                            <div class="card-body p-4">
                                <h2 class="h5 fw-bold mb-2 text-navy"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <?php if (!empty($item['news_type']) && $item['news_type'] === 'Official Announcement' && !empty($item['featured_image'])): ?>
                                    <img class="img-fluid rounded-3 mb-3" src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                <?php endif; ?>
                                <?php if ($item['news_type'] === 'Vacancy' && !empty($item['content'])): ?>
                                    <h3 class="h6 fw-bold text-navy">Responsibilities</h3>
                                    <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($item['content'], ENT_QUOTES, 'UTF-8')) ?></p>
                                <?php else: ?>
                                    <?php $itemText = $item['news_type'] === 'Official Announcement' && !empty($item['content']) ? $item['content'] : $item['summary']; ?>
                                    <?php if ($itemText !== ''): ?>
                                    <p class="text-muted small mb-0"><?= htmlspecialchars($itemText, ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($galleryList as $item): ?>
                    <div class="col-lg-4 col-md-6">
                        <article class="card card-hover h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                            <img class="gallery-image" src="<?= BASE_URL . htmlspecialchars(ltrim($item['media_path'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <div class="card-body p-4">
                                <span class="badge bg-light text-dark mb-2"><?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?></span>
                                <h2 class="h5 fw-bold mb-2 text-navy"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="text-muted small mb-0"><?= htmlspecialchars($item['caption'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- TAB 1: NEWS -->
    <?php if ($currentTab === 'news'): ?>
        <div class="row g-4">
            <?php foreach ($newsList as $item): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card card-hover h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white d-flex flex-column">
                        <?php if (!empty($item['featured_video'])): ?>
                            <video class="w-100" controls preload="metadata" aria-label="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>">
                                <source src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_video'], '/'), ENT_QUOTES, 'UTF-8') ?>">
                                Your browser does not support video playback.
                            </video>
                        <?php elseif (!empty($item['featured_image'])): ?>
                            <img class="img-fluid" src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <?php endif; ?>
                        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                            <span class="badge bg-primary"><?= htmlspecialchars($item['news_type'], ENT_QUOTES, 'UTF-8') ?></span>
                            <small class="text-muted"><i class="bi bi-calendar3 me-1"></i> <?= htmlspecialchars($item['publication_date']) ?></small>
                        </div>
                        <div class="card-body p-4 d-flex flex-column">
                            <h5 class="fw-bold mb-2 text-navy"><?= htmlspecialchars($item['title']) ?></h5>
                            <div class="bg-light p-3 rounded-3 small text-secondary mb-3 mt-auto">
                                <h6 class="fw-bold text-navy">Content</h6>
                                <?php $newsContent = $item['content'] !== '' ? $item['content'] : $item['summary']; ?>
                                <?= nl2br(htmlspecialchars(mb_substr($newsContent, 0, 240), ENT_QUOTES, 'UTF-8')) ?><?= mb_strlen($newsContent) > 240 ? '...' : '' ?>
                            </div>
                            <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                                <small class="text-muted"><i class="bi bi-eye me-1"></i> <?= $item['views_count'] ?> views</small>
                                <span class="text-primary small fw-bold">Official Bulletin</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$newsList): ?>
                <div class="col-12">
                    <div class="latest-empty">
                        <i class="bi <?= htmlspecialchars($latestPage['news']['emptyIcon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        <h2><?= htmlspecialchars($latestPage['news']['emptyTitle'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars($latestPage['news']['emptyDescription'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- TAB 2: GALLERY -->
    <?php if ($currentTab === 'gallery'): ?>
        <?php if ($galleryGroups): ?>
            <div class="d-flex flex-column gap-5">
                <?php foreach ($galleryGroups as $galleryGroup): ?>
                    <section class="latest-gallery-group" aria-labelledby="gallery-post-<?= (int) $galleryGroup['id'] ?>">
                        <div class="latest-gallery-group-heading mb-4">
                            <span class="badge bg-light text-dark mb-2"><?= htmlspecialchars($galleryGroup['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="latest-gallery-title fw-bold text-navy" id="gallery-post-<?= (int) $galleryGroup['id'] ?>"><?= htmlspecialchars($galleryGroup['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <?php if (!empty($galleryGroup['caption'])): ?>
                                <p class="text-muted small mb-0"><?= htmlspecialchars($galleryGroup['caption'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <?php if (!empty($galleryGroup['event_date'])): ?>
                                <small class="d-block text-secondary mt-2"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i><?= htmlspecialchars($galleryGroup['event_date'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-4">
                            <?php foreach ($galleryGroup['photos'] as $photo): ?>
                                <div class="col">
                                    <article class="card card-hover h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                                        <img class="gallery-image" src="<?= BASE_URL . htmlspecialchars(ltrim($photo['media_path'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($galleryGroup['title'] . ($photo['photo_count'] > 1 ? ' - photo ' . $photo['photo_number'] : ''), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="latest-empty">
                <i class="bi <?= htmlspecialchars($latestPage['gallery']['emptyIcon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                <h2><?= htmlspecialchars($latestPage['gallery']['emptyTitle'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($latestPage['gallery']['emptyDescription'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- TAB 3: ANNOUNCEMENTS -->
    <?php if ($currentTab === 'announcement'): ?>
        <div class="row g-4">
            <?php if ($announcements): ?>
                <?php foreach ($announcements as $announcement): ?>
                    <div class="col-12">
                        <article class="card border-0 shadow-sm rounded-4 p-4 bg-white latest-announcement-card">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-primary"><?= htmlspecialchars($announcement['news_type'], ENT_QUOTES, 'UTF-8') ?></span>
                                <time class="text-muted small" datetime="<?= htmlspecialchars($announcement['publication_date']) ?>"><?= htmlspecialchars($announcement['publication_date']) ?></time>
                            </div>
                            <h2 class="h4 fw-bold mb-2 text-navy"><?= htmlspecialchars($announcement['title']) ?></h2>
                            <?php if (!empty($announcement['featured_image'])): ?>
                                <img class="img-fluid rounded-3 mb-3" src="<?= BASE_URL . htmlspecialchars(ltrim($announcement['featured_image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <?php endif; ?>
                            <?php if (!empty($announcement['content'])): ?>
                                <div class="text-secondary"><?= nl2br(htmlspecialchars($announcement['content'], ENT_QUOTES, 'UTF-8')) ?></div>
                            <?php elseif (!empty($announcement['summary'])): ?>
                                <p class="text-secondary small mb-0"><?= htmlspecialchars($announcement['summary'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </article>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="latest-empty">
                        <i class="bi <?= htmlspecialchars($latestPage['announcement']['emptyIcon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        <h2><?= htmlspecialchars($latestPage['announcement']['emptyTitle'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars($latestPage['announcement']['emptyDescription'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($currentTab === 'vacancy'): ?>
        <div class="row g-4">
            <?php foreach ($vacancyList as $vacancy): ?>
                <div class="col-12">
                    <article class="card border-0 shadow-sm rounded-4 p-4 bg-white latest-announcement-card" id="vacancy-<?= (int) $vacancy['id'] ?>">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="badge bg-success"><?= htmlspecialchars($vacancy['news_type'], ENT_QUOTES, 'UTF-8') ?></span>
                            <time class="text-muted small" datetime="<?= htmlspecialchars($vacancy['publication_date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($vacancy['publication_date'], ENT_QUOTES, 'UTF-8') ?></time>
                        </div>
                        <h2 class="h4 fw-bold mb-2 text-navy"><?= htmlspecialchars($vacancy['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <?php if ($vacancy['news_type'] === 'Vacancy'): ?>
                            <dl class="row g-2 small vacancy-details mb-3">
                                <div class="col-md-6"><dt>Organization</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_organization_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Position ID</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_position_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Directorate</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_directorate'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Salary</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_salary'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Employment type</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_employment_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Contact phone</dt><dd><a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', (string) ($vacancy['vacancy_contact_phone'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($vacancy['vacancy_contact_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a></dd></div>
                                <div class="col-md-6"><dt>Educational level</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_education_level'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Field of study</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_field_of_study'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Application period</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_application_period'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Place / duty station</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_duty_station'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                <div class="col-md-6"><dt>Experience requirement</dt><dd><?= htmlspecialchars((string) ($vacancy['vacancy_experience'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd></div>
                            </dl>
                            <?php if (!empty($vacancy['vacancy_document_path'])): ?>
                                <a class="btn btn-outline-primary btn-sm mb-3" href="<?= BASE_URL . htmlspecialchars(ltrim($vacancy['vacancy_document_path'], '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                    <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i> Download vacancy PDF
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($vacancy['content'])): ?>
                                <section class="p-3 bg-light rounded-3 mb-3">
                                    <h3 class="h6 fw-bold text-navy mb-2">Responsibilities</h3>
                                    <div class="text-secondary small"><?= nl2br(htmlspecialchars($vacancy['content'], ENT_QUOTES, 'UTF-8')) ?></div>
                                </section>
                            <?php endif; ?>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
            <?php if (!$vacancyList): ?>
                <div class="col-12">
                    <div class="latest-empty">
                        <i class="bi <?= htmlspecialchars($latestPage['vacancy']['emptyIcon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        <h2><?= htmlspecialchars($latestPage['vacancy']['emptyTitle'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars($latestPage['vacancy']['emptyDescription'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Public homepage for the Konso Zone Innovation Technology Office.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home - Official Portal';
$db = getDB();
$profile = getOrgProfile();
$newsList = $db->query(
    "SELECT id, title, summary, news_type, publication_date, featured_image, featured_video
     FROM news
     WHERE status = 'published'
       AND author_id IS NOT NULL
       AND news_type NOT IN ('Official Announcement', 'Vacancy')
     ORDER BY publication_date DESC, created_at DESC
     LIMIT 3"
)->fetchAll();
$announcements = $db->query(
    "SELECT id, title, summary, content, publication_date, featured_image
     FROM news
     WHERE status = 'published' AND news_type = 'Official Announcement' AND author_id IS NOT NULL
     ORDER BY publication_date DESC, created_at DESC
     LIMIT 3"
)->fetchAll();
$vacancies = $db->query(
    "SELECT id, title, content, publication_date,
            vacancy_organization_title, vacancy_position_id, vacancy_directorate,
            vacancy_salary, vacancy_employment_type, vacancy_contact_phone,
            vacancy_document_path, vacancy_education_level, vacancy_field_of_study,
            vacancy_application_period, vacancy_duty_station, vacancy_experience
     FROM news
     WHERE status = 'published' AND news_type = 'Vacancy' AND author_id IS NOT NULL
     ORDER BY publication_date DESC, created_at DESC
     LIMIT 3"
)->fetchAll();
$galleryItems = $db->query(
    "SELECT id, title, category, media_path, caption, event_date
     FROM gallery
     WHERE author_id IS NOT NULL
     ORDER BY created_at DESC, id DESC
     LIMIT 1"
)->fetchAll();
$galleryImagesByPost = [];
if ($galleryItems) {
    $galleryImageStatement = $db->prepare(
        "SELECT gi.gallery_id, gi.media_path
         FROM gallery_images gi
         INNER JOIN gallery g ON g.id = gi.gallery_id
         WHERE g.author_id IS NOT NULL AND g.id = :gallery_id
         ORDER BY gi.sort_order ASC, gi.id ASC"
    );
    $galleryImageStatement->execute([':gallery_id' => (int) $galleryItems[0]['id']]);
    $galleryImageRows = $galleryImageStatement->fetchAll();
    foreach ($galleryImageRows as $galleryImage) {
        $galleryImagesByPost[(int) $galleryImage['gallery_id']][] = $galleryImage['media_path'];
    }
}
$homeGalleryPost = $galleryItems[0] ?? null;
$homeGalleryPhotos = [];
if ($homeGalleryPost !== null) {
    $galleryId = (int) $homeGalleryPost['id'];
    $imagePaths = $galleryImagesByPost[$galleryId] ?? [$homeGalleryPost['media_path']];
    $imageCount = count($imagePaths);
    foreach ($imagePaths as $imageIndex => $imagePath) {
        $homeGalleryPhotos[] = [
            'media_path' => $imagePath,
            'photo_number' => $imageIndex + 1,
            'photo_count' => $imageCount,
        ];
    }
}
$homeGallerySlides = array_chunk($homeGalleryPhotos, 5);
$homeFeeds = array_filter([
    'news' => ['label' => 'News', 'items' => $newsList],
    'announcements' => ['label' => 'Announcements', 'items' => $announcements],
    'vacancies' => ['label' => 'Vacancies', 'items' => $vacancies],
], static fn (array $feed): bool => count($feed['items']) > 0);
$activeHomeFeed = array_key_first($homeFeeds);
$featuredServices = $db->query(
    "SELECT id, category_group, title, short_description, icon_class
     FROM services
     WHERE status = 'active' AND is_featured = 1
     ORDER BY sort_order ASC, title ASC
     LIMIT 6"
)->fetchAll();
$featuredTechnologies = $db->query(
    "SELECT t.id, t.title, t.short_introduction, t.innovator_or_team,
            c.name AS category_name, c.icon_class
     FROM technologies t
     JOIN technology_categories c ON c.id = t.category_id
     WHERE t.status = 'published' AND t.is_featured = 1
     ORDER BY t.created_at DESC, t.id DESC
     LIMIT 3"
)->fetchAll();
$activeServiceIds = array_column(
    $db->query("SELECT id, slug FROM services WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC),
    'id',
    'slug'
);
$homeServiceCardDefinitions = [
    ['slug' => 'computer-hardware-maintenance-troubleshooting', 'label' => 'Computer & Hardware Maintenance', 'icon' => 'bi-pc-display'],
    ['slug' => 'electronics-equipment-specification-evaluation', 'label' => 'Equipment Spec & Evaluation', 'icon' => 'bi-clipboard-check'],
    ['slug' => 'website-and-web-application-development', 'label' => 'Website & Web App Development', 'icon' => 'bi-globe2'],
    ['slug' => 'networking-infrastructure-design-installation', 'label' => 'Network Design & Security', 'icon' => 'bi-diagram-3'],
    ['slug' => 'local-inventor-support-prototyping', 'label' => 'Innovator & Prototype Support', 'icon' => 'bi-lightbulb'],
    ['slug' => 'software-application-development-support', 'label' => 'Software & App Development', 'icon' => 'bi-code-slash'],
    ['slug' => 'digital-literacy-ict-skills-training', 'label' => 'Digital Literacy & ICT Training', 'icon' => 'bi-mortarboard'],
    ['slug' => 'student-apprenticeship-industrial-training', 'label' => 'Student Apprenticeship', 'icon' => 'bi-briefcase'],
    ['slug' => 'digital-service-access-use-guidance', 'label' => 'Digital Service Access', 'icon' => 'bi-headset'],
];
$homeServiceCards = [];
foreach ($homeServiceCardDefinitions as $serviceCard) {
    if (isset($activeServiceIds[$serviceCard['slug']])) {
        $serviceCard['href'] = BASE_URL . 'service_request.php?service_id=' . (int)$activeServiceIds[$serviceCard['slug']];
        $homeServiceCards[] = $serviceCard;
    }
}
$homeQuickLinks = [
    ['label' => 'Request a Service', 'href' => BASE_URL . 'service_request.php', 'icon' => 'bi-tools'],
    ['label' => 'Research Proposal', 'href' => BASE_URL . 'research.php?open=proposal', 'icon' => 'bi-file-earmark-text'],
    ['label' => 'Zone Departments', 'href' => BASE_URL . 'zone-departments.php', 'icon' => 'bi-diagram-3'],
    ['label' => 'Sectors at Woreda', 'href' => BASE_URL . 'woreda-offices.php', 'icon' => 'bi-buildings'],
    ['label' => 'Collaboration Inquiry', 'href' => BASE_URL . 'research.php?tab=collaboration&open=contact', 'icon' => 'bi-people'],
    ['label' => 'Contact Us', 'href' => BASE_URL . 'contact.php#contact-form', 'icon' => 'bi-envelope'],
];
$homeQuickLinkCards = array_merge($homeServiceCards, $homeQuickLinks);
$experts = $db->query(
    "SELECT id, full_name, full_name_am, job_title, educational_qualification, photo_path
     FROM experts
     WHERE status = 'active'
       AND (start_date IS NULL OR start_date <= CURRENT_DATE)
       AND (end_date IS NULL OR end_date >= CURRENT_DATE)
     ORDER BY sort_order ASC, job_title ASC, full_name ASC"
)->fetchAll();
$directorates = [
    [
        'code' => 'DIR-SWD-01',
        'title' => 'Software and Web Development and Administration Directorate',
        'description' => 'Supports software systems, web platforms, digital administration, communication, and information technology services.',
        'lead' => 'Website, Software and IT Professionals',
        'url' => BASE_URL . 'directorates.php?unit=software-development',
    ],
    [
        'code' => 'DIR-ICT-02',
        'title' => 'ICT Infrastructure Development and Management Directorate',
        'description' => 'Plans and manages communication infrastructure, ICT networks, computer equipment, and technical support.',
        'lead' => 'Video Conferencing, ICT, Network and Repair Professionals',
        'url' => BASE_URL . 'directorates.php?unit=ict-infrastructure',
    ],
    [
        'code' => 'DIR-STI-03',
        'title' => 'Science and Technology Innovation Support, Monitoring and Capacity Building Directorate',
        'description' => 'Supports innovation, technology transfer, monitoring, and institutional and human capacity development.',
        'lead' => 'Technology Transfer and Capacity Building Specialists',
        'url' => BASE_URL . 'directorates.php?unit=innovation-support',
    ],
];

$homeHeroSlides = [
    [
        'image' => 'images/Home Hero/Civil Servant Literacy Training Session.jpg',
        'overview' => 'Building Digital Skills for Public Service',
        'description' => 'Practical technology training for civil servants.',
    ],
    [
        'image' => 'images/Home Hero/Hard wore repair.jpg',
        'overview' => 'Hands-On Computer Repair',
        'description' => 'Practical hardware repair helps extend the life of computers and keep essential digital tools working.',
    ],
    [
        'image' => 'images/alignment/kebele suport.jpg',
        'overview' => 'A Local Hub for Innovation and Technology',
        'description' => 'The office connects institutions and community members with technology guidance, training, and innovation support.',
    ],
    [
        'image' => 'images/Home Hero/software instalation.jpg',
        'overview' => 'Preparing Computers with Essential Software',
        'description' => 'Software installation supports reliable day-to-day computer use and access to digital services.',
    ],
    [
        'image' => 'images/Home Hero/student aparantship practice.jpg',
        'overview' => 'Learning Through Technology Apprenticeship',
        'description' => 'Students gain practical experience by applying classroom knowledge to real-world technology tasks.',
    ],
];
$slides = [];
foreach ($homeHeroSlides as $heroSlide) {
    $slides[] = [
        'overview' => $heroSlide['overview'],
        'description' => $heroSlide['description'],
        'image' => BASE_URL . str_replace('%2F', '/', rawurlencode($heroSlide['image'])),
    ];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main>
    <section class="home-hero" aria-label="Office photo slideshow">
        <div class="home-slide-stage">
            <?php foreach ($slides as $index => $slide): ?>
                <article class="home-slide<?= $index === 0 ? ' is-active' : '' ?>"<?= $index === 0 ? '' : ' hidden' ?> data-home-slide="<?= $index ?>" data-home-caption="<?= htmlspecialchars($slide['overview'], ENT_QUOTES, 'UTF-8') ?>" data-home-slide-description="<?= htmlspecialchars($slide['description'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                    <img class="home-slide-image<?= $slide['overview'] === 'Hands-On Computer Repair' ? ' home-slide-image--centered' : '' ?><?= $slide['overview'] === 'A Local Hub for Innovation and Technology' ? ' home-slide-image--contain' : '' ?>" src="<?= htmlspecialchars($slide['image']) ?>" alt=""<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
                </article>
            <?php endforeach; ?>
            <?php if (count($slides) > 1): ?>
                <div class="home-slide-controls" role="group" aria-label="Photo slideshow controls">
                    <button class="home-slide-arrow" type="button" data-home-previous aria-label="Previous photo">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button class="home-slide-arrow" type="button" data-home-next aria-label="Next photo">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <div class="container home-slide-inner">
            <div class="home-slide-caption">
                <h1 data-home-overview><?= htmlspecialchars($slides[0]['overview'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p data-home-description><?= htmlspecialchars($slides[0]['description'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </section>

    <section class="home-institutional home-directorates section-space">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-9">
                    <div class="home-institutional-copy">
                        <h2 class="home-impact-heading">Innovation and Technology for Konso Zone</h2>
                        <p>The Konso Zone Innovation Technology Office works with public institutions and communities across Konso Zone to apply science and technology to local needs. Its work spans ICT infrastructure and technical support, software and digital services, innovation and technology transfer, applied research, and digital-skills development.</p>
                        <p>For public institutions, support may include guidance on computer equipment and networks, troubleshooting, website and software development, and practical ICT training. Requests are reviewed with the relevant institution so the Office can identify an appropriate response; the scope and timing depend on the need, available capacity, and coordination required.</p>
                        <p>The Office also encourages locally relevant innovation by helping connect ideas and institutional needs with technical knowledge, applied research, and technology-transfer opportunities. Inventors can request guidance on documenting an invention and exploring patent pathways in coordination with the Ethiopian Intellectual Property Authority (EIPA) or other qualified support; patentability decisions and grants remain with the competent authority. Training and capacity-building activities help staff and community members build confidence using digital tools and services.</p>
                        <p>Institutions can request help preparing or reviewing electronic-equipment specifications and technical evaluations. For health facilities, the Office can review requests and coordinate appropriate radiation-safety assessment for X-ray, fluoroscopy, and CT equipment with qualified, authorized professionals and relevant authorities. Ultrasound equipment can be referred for performance assessment; ultrasound uses sound waves, not ionizing radiation. The Office does not issue regulatory approvals or replace required inspections or certifications.</p>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="home-directorates-brand">
                        <div class="home-directorates-brand-main">
                            <img class="home-directorates-emblem" src="<?= BASE_URL ?>images/logo/mission-vision-emblem.webp" alt="" width="250" height="320" loading="lazy">
                            <span class="home-directorates-brand-wordmark">KZInT</span>
                        </div>
                        <span class="home-directorates-brand-amharic" lang="am">ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት</span>
                    </div>
                    <div class="home-directorates-content">
                        <div class="home-directorates-heading">
                            <h2>Office Directorates</h2>
                        </div>
                        <ul class="home-directorate-list">
                            <?php foreach ($directorates as $directorate): ?>
                                <li>
                                    <a href="<?= htmlspecialchars($directorate['url'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span><?= htmlspecialchars($directorate['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="home-catalog home-help section-space">
        <div class="container">
            <div class="home-section-heading">
                <h2>How the Office Can Help</h2>
                <p>Browse ICT and digital services, electronic-equipment specification and evaluation, patent-pathway guidance, radiation-safety assessment coordination, student apprenticeship and industrial training, renewable-energy consultation, and digital-skills training. Scope and timing are confirmed after each request is reviewed.</p>
            </div>

            <div class="row g-4">
                <?php foreach ($featuredServices as $service): ?>
                    <div class="col-lg-4">
                        <article class="institution-card home-catalog-card">
                            <h3><i class="bi <?= htmlspecialchars($service['icon_class'] ?? 'bi-gear') ?> me-2" aria-hidden="true"></i><?= htmlspecialchars($service['title']) ?></h3>
                            <p><?= htmlspecialchars($service['short_description']) ?></p>
                            <a class="small fw-bold" href="<?= BASE_URL ?>service_request.php?service_id=<?= (int)$service['id'] ?>">Request service <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </section>

    <?php if ($featuredTechnologies): ?>
        <section class="home-catalog section-space" aria-labelledby="home-featured-technologies-heading">
            <div class="container">
                <div class="home-latest-heading">
                    <div>
                        <span class="home-kicker">Featured Innovations</span>
                        <h2 id="home-featured-technologies-heading">Technology and Innovation</h2>
                        <p>Explore technologies and innovations published by the Office.</p>
                    </div>
                    <a class="btn btn-outline-primary rounded-pill px-4 fw-bold" href="<?= BASE_URL ?>research.php">Explore Research and Innovation</a>
                </div>

                <div class="row g-4">
                    <?php foreach ($featuredTechnologies as $technology): ?>
                        <div class="col-md-6 col-lg-4">
                            <article class="institution-card home-catalog-card">
                                <span class="badge bg-light text-primary border mb-3">
                                    <i class="bi <?= htmlspecialchars($technology['icon_class'] ?? 'bi-cpu', ENT_QUOTES, 'UTF-8') ?> me-1" aria-hidden="true"></i>
                                    <?= htmlspecialchars($technology['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <h3><?= htmlspecialchars($technology['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($technology['short_introduction'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if (!empty($technology['innovator_or_team'])): ?>
                                    <p class="small text-muted">Team: <?= htmlspecialchars($technology['innovator_or_team'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <a class="small fw-bold mt-auto" href="<?= BASE_URL ?>technology_details.php?id=<?= (int) $technology['id'] ?>">View technology details <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($homeFeeds): ?>
    <section class="home-latest section-space" aria-labelledby="home-latest-heading">
        <div class="container">
            <div class="home-latest-heading">
                <div>
                    <span class="home-kicker">Bulletin and Opportunities</span>
                    <h2 id="home-latest-heading">Latest from Konso Zone</h2>
                    <p>See recent news, announcements, and vacancies published by the office. Visit Latest for more updates.</p>
                </div>
                <div class="home-feed-tabs" role="tablist" aria-label="Latest updates">
                    <?php foreach ($homeFeeds as $feedKey => $feed): ?>
                        <button class="<?= $feedKey === $activeHomeFeed ? 'is-active' : '' ?>" id="home-feed-tab-<?= htmlspecialchars($feedKey, ENT_QUOTES, 'UTF-8') ?>" type="button" role="tab" aria-controls="home-feed-panel-<?= htmlspecialchars($feedKey, ENT_QUOTES, 'UTF-8') ?>" aria-selected="<?= $feedKey === $activeHomeFeed ? 'true' : 'false' ?>" data-home-feed-tab="<?= htmlspecialchars($feedKey, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($feed['label'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php foreach ($homeFeeds as $feedKey => $feed): ?>
                <div class="home-feed-panel<?= $feedKey === $activeHomeFeed ? ' is-active' : '' ?>" id="home-feed-panel-<?= htmlspecialchars($feedKey, ENT_QUOTES, 'UTF-8') ?>" role="tabpanel" aria-labelledby="home-feed-tab-<?= htmlspecialchars($feedKey, ENT_QUOTES, 'UTF-8') ?>" data-home-feed-panel="<?= htmlspecialchars($feedKey, ENT_QUOTES, 'UTF-8') ?>"<?= $feedKey !== $activeHomeFeed ? ' hidden' : '' ?>>
                    <div class="row g-4">
                        <?php foreach ($feed['items'] as $item): ?>
                            <div class="col-md-4">
                                <article class="home-news-card">
                                    <?php if ($feedKey === 'vacancies'): ?>
                                        <div class="home-news-meta">
                                            <span>Vacancy</span>
                                            <time datetime="<?= htmlspecialchars($item['publication_date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['publication_date'], ENT_QUOTES, 'UTF-8') ?></time>
                                        </div>
                                        <h3><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <?php if (!empty($item['vacancy_organization_title'])): ?>
                                            <p><strong>Organization:</strong> <?= htmlspecialchars($item['vacancy_organization_title'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($item['content'])): ?>
                                            <div class="home-vacancy-responsibilities">
                                                <strong>Responsibilities</strong>
                                                <p><?= nl2br(htmlspecialchars($item['content'], ENT_QUOTES, 'UTF-8')) ?></p>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['vacancy_position_id'])): ?>
                                            <dl class="home-vacancy-details">
                                                <dt>Position ID</dt><dd><?= htmlspecialchars($item['vacancy_position_id'], ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Directorate</dt><dd><?= htmlspecialchars((string) ($item['vacancy_directorate'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Salary</dt><dd><?= htmlspecialchars((string) ($item['vacancy_salary'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Employment</dt><dd><?= htmlspecialchars((string) ($item['vacancy_employment_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Education</dt><dd><?= htmlspecialchars((string) ($item['vacancy_education_level'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Field</dt><dd><?= htmlspecialchars((string) ($item['vacancy_field_of_study'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Period</dt><dd><?= htmlspecialchars((string) ($item['vacancy_application_period'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Place</dt><dd><?= htmlspecialchars((string) ($item['vacancy_duty_station'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Experience</dt><dd><?= htmlspecialchars((string) ($item['vacancy_experience'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                                                <dt>Contact</dt><dd><a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', (string) ($item['vacancy_contact_phone'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($item['vacancy_contact_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a></dd>
                                            </dl>
                                        <?php endif; ?>
                                        <?php if (!empty($item['vacancy_document_path'])): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL . htmlspecialchars(ltrim($item['vacancy_document_path'], '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Download vacancy PDF</a>
                                        <?php endif; ?>
                                        <a class="d-inline-block mt-2 small fw-bold" href="<?= BASE_URL ?>latest.php?tab=vacancy#vacancy-<?= (int) $item['id'] ?>">View full vacancy details</a>
                                    <?php else: ?>
                                        <?php if ($feedKey === 'news' && !empty($item['featured_video'])): ?>
                                            <video class="w-100 rounded-3 mb-3" controls preload="metadata" aria-label="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>">
                                                <source src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_video'], '/'), ENT_QUOTES, 'UTF-8') ?>">
                                                Your browser does not support video playback.
                                            </video>
                                        <?php elseif (!empty($item['featured_image'])): ?>
                                            <img class="img-fluid rounded-3 mb-3" src="<?= BASE_URL . htmlspecialchars(ltrim($item['featured_image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                        <?php endif; ?>
                                        <div class="home-news-meta">
                                            <span><?= htmlspecialchars($feedKey === 'announcements' ? 'Official Announcement' : ($feedKey === 'vacancies' ? 'Vacancy' : $item['news_type']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <time datetime="<?= htmlspecialchars($item['publication_date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['publication_date'], ENT_QUOTES, 'UTF-8') ?></time>
                                        </div>
                                        <h3><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <?php $feedText = $feedKey === 'announcements' && !empty($item['content']) ? $item['content'] : $item['summary']; ?>
                                        <?php if ($feedText !== ''): ?>
                                            <p><?= htmlspecialchars($feedText, ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($homeGalleryPhotos && $homeGalleryPost !== null): ?>
        <section class="home-gallery section-space" aria-labelledby="home-gallery-heading">
            <div class="container">
                <div class="home-gallery-heading">
                    <div>
                        <h2 id="home-gallery-heading"><?= htmlspecialchars($homeGalleryPost['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <a class="btn btn-outline-primary rounded-pill px-4 fw-bold" href="<?= BASE_URL ?>latest.php?tab=gallery">View All Gallery Posts</a>
                </div>

                <div class="home-gallery-grid" role="region" aria-roledescription="carousel" aria-label="Photos from the latest gallery post" data-home-gallery-carousel tabindex="0">
                    <div class="home-gallery-viewport">
                        <div class="home-gallery-track" data-home-gallery-track>
                            <?php foreach ($homeGallerySlides as $slideIndex => $gallerySlide): ?>
                                <div class="home-gallery-slide" role="group" aria-roledescription="slide" aria-label="<?= $slideIndex + 1 ?> of <?= count($homeGallerySlides) ?>" aria-hidden="<?= $slideIndex === 0 ? 'false' : 'true' ?>">
                                    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3">
                                        <?php foreach ($gallerySlide as $galleryPhoto): ?>
                                            <div class="col">
                                                <article class="home-gallery-card h-100">
                                                    <img
                                                        class="home-gallery-image"
                                                        src="<?= BASE_URL . htmlspecialchars(ltrim($galleryPhoto['media_path'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                                        alt="<?= htmlspecialchars($homeGalleryPost['title'] . ' - photo ' . $galleryPhoto['photo_number'] . ' of ' . $galleryPhoto['photo_count'], ENT_QUOTES, 'UTF-8') ?>"
                                                        loading="lazy"
                                                    >
                                                </article>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="home-form-links section-space" aria-labelledby="home-form-links-heading">
        <div class="container">
            <div class="home-latest-heading">
                <div>
                    <h2 id="home-form-links-heading">Quick Links</h2>
                    <p>Choose a popular service or open another public form.</p>
                </div>
            </div>
            <nav class="row row-cols-1 row-cols-sm-2 row-cols-lg-5 g-3 mt-2" aria-label="Services and public forms">
                <?php foreach ($homeQuickLinkCards as $quickLink): ?>
                    <div class="col">
                        <a class="home-quick-card" href="<?= htmlspecialchars($quickLink['href'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="home-quick-card__icon">
                                <i class="bi <?= htmlspecialchars($quickLink['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                            </span>
                            <span class="home-quick-card__label"><?= htmlspecialchars($quickLink['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </nav>
        </div>
    </section>

    <?php if ($experts): ?>
        <section class="home-experts section-space">
            <div class="container">
                <div class="home-latest-heading">
                    <div>
                        <h2>Meet Our Expert Team</h2>
                    </div>
                    <a class="btn btn-outline-primary rounded-pill px-4 fw-bold" href="<?= BASE_URL ?>experts.php">All Experts <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>
                <div id="homeExpertCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="7000" aria-label="Current expert team">
                    <?php if (count($experts) > 1): ?>
                        <div class="carousel-indicators">
                            <?php foreach ($experts as $index => $expert): ?>
                                <button type="button" data-bs-target="#homeExpertCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?> aria-label="Show expert <?= $index + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="carousel-inner">
                        <?php foreach ($experts as $index => $expert): ?>
                            <?php
                            $visibleExperts = [$expert];
                            if (count($experts) > 1) {
                                $visibleExperts[] = $experts[($index + 1) % count($experts)];
                            }
                            ?>
                            <div class="carousel-item<?= $index === 0 ? ' active' : '' ?>">
                                <div class="row g-3 home-expert-pair">
                                    <?php foreach ($visibleExperts as $visibleExpert): ?>
                                        <?php
                                        $visibleExpertName = expertDisplayName($visibleExpert);
                                        $expertPhoto = trim((string) ($visibleExpert['photo_path'] ?? ''));
                                        $expertPhotoUrl = preg_match('#^https?://#i', $expertPhoto) === 1
                                            ? $expertPhoto
                                            : ($expertPhoto !== '' ? BASE_URL . ltrim($expertPhoto, '/') : '');
                                        ?>
                                        <div class="col-12 col-md-6">
                                            <a class="institution-card home-expert-card text-decoration-none" href="<?= BASE_URL ?>experts.php">
                                                <div class="home-expert-photo">
                                                    <?php if ($expertPhotoUrl !== ''): ?>
                                                        <img class="rounded-circle img-fluid" src="<?= htmlspecialchars($expertPhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($visibleExpertName, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php else: ?>
                                                        <span class="home-expert-photo-placeholder rounded-circle bg-light text-primary" aria-hidden="true"><i class="bi bi-person"></i></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="home-expert-copy">
                                                    <span class="home-kicker">Current Professional Team</span>
                                                    <h3><?= htmlspecialchars($visibleExpertName, ENT_QUOTES, 'UTF-8') ?></h3>
                                                    <p><?= htmlspecialchars($visibleExpert['job_title'], ENT_QUOTES, 'UTF-8') ?></p>
                                                    <span class="small text-muted"><?= htmlspecialchars($visibleExpert['educational_qualification'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="d-block small fw-bold mt-2">View experts <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></span>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($experts) > 1): ?>
                        <button class="carousel-control-prev" style="width: 44px; height: 44px; top: 50%; bottom: auto; transform: translateY(-50%); background-color: rgba(7, 30, 61, 0.78); border-radius: 50%;" type="button" data-bs-target="#homeExpertCarousel" data-bs-slide="prev" aria-label="Previous expert">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        </button>
                        <button class="carousel-control-next" style="width: 44px; height: 44px; top: 50%; bottom: auto; transform: translateY(-50%); background-color: rgba(7, 30, 61, 0.78); border-radius: 50%;" type="button" data-bs-target="#homeExpertCarousel" data-bs-slide="next" aria-label="Next expert">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

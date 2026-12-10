<?php
/**
 * PAGE 5: EXPERTS AND PROFESSIONAL TEAM
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Experts & Professional Team";
$db = getDB();

$positions = $db->query(
    "SELECT DISTINCT job_title
     FROM experts
     WHERE (
            status = 'active'
            AND (start_date IS NULL OR start_date <= CURRENT_DATE)
            AND (end_date IS NULL OR end_date >= CURRENT_DATE)
        )
        OR (status = 'active' AND end_date < CURRENT_DATE)
        OR status = 'on_leave'
        OR (status = 'inactive' AND end_date IS NOT NULL)
     ORDER BY job_title ASC"
)->fetchAll(PDO::FETCH_COLUMN);
$requestedPosition = $_GET['position'] ?? ($_GET['cat'] ?? '');
$selectedPosition = is_string($requestedPosition) && in_array($requestedPosition, $positions, true)
    ? $requestedPosition
    : '';

$sql = "SELECT * FROM experts
        WHERE ((
          status = 'active'
          AND (start_date IS NULL OR start_date <= CURRENT_DATE)
          AND (end_date IS NULL OR end_date >= CURRENT_DATE)
        )
        OR (status = 'active' AND end_date < CURRENT_DATE)
        OR status = 'on_leave'
        OR (status = 'inactive' AND end_date IS NOT NULL))";
$params = [];
if ($selectedPosition !== '') {
    $sql .= " AND job_title = :position";
    $params[':position'] = $selectedPosition;
}
$sql .= " ORDER BY sort_order ASC, full_name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$experts = $stmt->fetchAll();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Banner -->
<section class="about-page-hero about-page-hero-experts">
    <div class="experts-hero-placeholder" aria-hidden="true">
        <i class="bi bi-person-badge"></i>
    </div>
    <div class="container">
        <div class="about-hero-content">
            <h1>Our Experts and Professional Team</h1>
            <p>Engineers, developers, network specialists, and technical trainers advancing innovation in Konso Zone.</p>
        </div>
    </div>
</section>

<main class="container py-5 about-experts-page" id="experts-list">
    <div class="about-overview-heading">
        <h2 class="section-title">People Advancing Local Innovation</h2>
        <p class="text-muted">Meet the professionals supporting technology, research, and community development.</p>
    </div>
    <form class="row g-3 align-items-end mb-4" method="get" action="<?= BASE_URL ?>experts.php">
        <div class="col-md-8">
            <label class="form-label fw-semibold" for="expert-position-filter">Filter by position</label>
            <select class="form-select" id="expert-position-filter" name="position">
                <option value="">All positions</option>
                <?php foreach ($positions as $position): ?>
                    <option value="<?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedPosition === $position ? 'selected' : '' ?>><?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto">
            <button class="btn btn-primary" type="submit">Filter experts</button>
            <?php if ($selectedPosition !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>experts.php">Clear</a>
            <?php endif; ?>
        </div>
    </form>
    <div class="expert-profile-list">
        <?php foreach ($experts as $exp): ?>
            <?php
            $expertName = expertDisplayName($exp);
            $expertPhoto = trim((string) ($exp['photo_path'] ?? ''));
            $expertBio = trim((string) ($exp['professional_biography'] ?? ''));
            $expertSpecialization = trim((string) ($exp['specialization'] ?? ''));
            $expertSkills = trim((string) ($exp['technical_skills'] ?? ''));
            $expertResearchInterests = trim((string) ($exp['research_interests'] ?? ''));
            $expertPhotoIsRemote = preg_match('#^https?://#i', $expertPhoto) === 1;
            $expertPhotoPath = $expertPhoto === '' || $expertPhotoIsRemote
                ? false
                : realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $expertPhoto), DIRECTORY_SEPARATOR));
            $projectRoot = rtrim(realpath(__DIR__), '/\\') . DIRECTORY_SEPARATOR;
            $expertPhotoExists = $expertPhotoIsRemote
                || ($expertPhotoPath !== false
                    && strpos($expertPhotoPath, $projectRoot) === 0
                    && is_file($expertPhotoPath));
            $expertPhotoUrl = $expertPhotoIsRemote
                ? $expertPhoto
                : ($expertPhotoExists ? BASE_URL . ltrim($expertPhoto, '/') : '');
            $expertStatus = $exp['status'] ?? 'active';
            if ($exp['end_date'] !== null && $exp['end_date'] < date('Y-m-d')) {
                $expertStatus = 'inactive';
            }
            $termStart = $exp['start_date'] ? new DateTimeImmutable($exp['start_date']) : null;
            $termEnd = $exp['end_date'] ? new DateTimeImmutable($exp['end_date']) : new DateTimeImmutable('today');
            $termDuration = $termStart ? $termStart->diff($termEnd) : null;
            $termDurationText = '';
            $termFromText = $termStart ? $termStart->format('F j, Y') : '';
            $termToText = $exp['end_date']
                ? (new DateTimeImmutable($exp['end_date']))->format('F j, Y')
                : 'Present';
            if ($termDuration !== null) {
                $termDurationParts = [];
                if ($termDuration->y > 0) {
                    $termDurationParts[] = $termDuration->y . ' year' . ($termDuration->y === 1 ? '' : 's');
                }
                if ($termDuration->m > 0) {
                    $termDurationParts[] = $termDuration->m . ' month' . ($termDuration->m === 1 ? '' : 's');
                }
                $termDurationText = $termDurationParts !== []
                    ? implode(', ', $termDurationParts)
                    : 'Less than 1 month';
            }
            ?>
            <?php $isFormerExpert = $expertStatus === 'inactive'; ?>
            <article class="expert-profile-card">
                <div class="row g-4 align-items-start">
                    <div class="col-md-4 expert-profile-identity">
                        <?php if ($expertPhotoUrl !== ''): ?>
                            <img class="expert-profile-photo" src="<?= htmlspecialchars($expertPhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($expertName, ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <div class="expert-profile-photo-placeholder" role="img" aria-label="Profile photo placeholder for <?= htmlspecialchars($expertName, ENT_QUOTES, 'UTF-8') ?>">
                                <i class="bi bi-person-square" aria-hidden="true"></i>
                                <span>Profile image not available</span>
                            </div>
                        <?php endif; ?>
                        <h2 class="expert-profile-name"><?= htmlspecialchars($expertName, ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <div class="col-md-8 expert-profile-content">
                        <h3 class="expert-profile-position"><?= htmlspecialchars($exp['job_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if ($isFormerExpert || $expertStatus === 'on_leave'): ?>
                            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                                <span class="badge <?= $isFormerExpert ? 'text-bg-secondary' : 'text-bg-warning' ?>"><?= $isFormerExpert ? 'Former' : 'On Leave' ?></span>
                                <?php if ($termFromText !== ''): ?>
                                    <span class="small text-muted"><?= $isFormerExpert ? 'Worked from' : 'Position date: From' ?> <?= htmlspecialchars($termFromText, ENT_QUOTES, 'UTF-8') ?> to <?= htmlspecialchars($termToText, ENT_QUOTES, 'UTF-8') ?>.</span>
                                <?php endif; ?>
                                <?php if ($termDurationText !== ''): ?>
                                    <span class="small text-muted">Worked in this position for <?= htmlspecialchars($termDurationText, ENT_QUOTES, 'UTF-8') ?>.</span>
                                <?php endif; ?>
                                <span class="small text-muted"><?= (int) $exp['work_experience_years'] ?>+ years of professional experience.</span>
                            </div>
                            <p class="expert-profile-biography">
                                <?= htmlspecialchars($expertName, ENT_QUOTES, 'UTF-8') ?> worked in the position of <?= htmlspecialchars($exp['job_title'], ENT_QUOTES, 'UTF-8') ?> under <?= htmlspecialchars($exp['department'], ENT_QUOTES, 'UTF-8') ?>.
                                <?= nl2br(htmlspecialchars($exp['professional_biography'], ENT_QUOTES, 'UTF-8')) ?>
                            </p>
                            <p class="expert-profile-qualification small text-muted mb-3"><?= htmlspecialchars($exp['educational_qualification'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php else: ?>
                            <p class="expert-profile-biography<?= $expertBio === '' ? ' expert-profile-placeholder-copy' : '' ?>">
                                <?= $expertBio !== ''
                                    ? nl2br(htmlspecialchars($expertBio, ENT_QUOTES, 'UTF-8'))
                                    : 'Biography placeholder: add this expert’s professional profile from the administration area.' ?>
                            </p>
                            <?php if ($expertSpecialization !== '' || $expertSkills !== '' || $expertResearchInterests !== ''): ?>
                                <div class="expert-profile-detail">
                                    <p><?= htmlspecialchars(
                                        implode(' ', array_filter([
                                            rtrim($expertSpecialization, ". \t\n\r\0\x0B") !== ''
                                                ? rtrim($expertSpecialization, ". \t\n\r\0\x0B") . '.'
                                                : '',
                                            rtrim($expertSkills, ". \t\n\r\0\x0B") !== ''
                                                ? rtrim($expertSkills, ". \t\n\r\0\x0B") . '.'
                                                : '',
                                            rtrim($expertResearchInterests, ". \t\n\r\0\x0B") !== ''
                                                ? rtrim($expertResearchInterests, ". \t\n\r\0\x0B") . '.'
                                                : '',
                                        ])),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?></p>
                                </div>
                            <?php endif; ?>
                            <p class="expert-profile-qualification small text-muted mb-3"><?= htmlspecialchars($exp['educational_qualification'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$experts): ?>
            <div class="col-12">
                <div class="with-us-empty">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <h2>No experts match this selection</h2>
                    <p>Try another position or browse the active expert list.</p>
                    <a class="btn btn-outline-primary rounded-pill px-4 fw-bold mt-3" href="<?= BASE_URL ?>experts.php">View all experts</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

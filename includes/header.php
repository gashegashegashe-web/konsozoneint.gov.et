<?php
/**
 * Public Header Component
 * Konso Zone Innovation Technology Office
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
$profile = getOrgProfile();
$siteVisitorCount = null;
$requestScript = strtolower(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));
if (strpos($requestScript, '/admin/') === false) {
    try {
        $visitorDb = getDB();
        if (PHP_SAPI !== 'cli' && empty($_SESSION['site_visit_counted'])) {
            $visitorDb->exec(
                'INSERT INTO site_visitor_counter (id, visitor_count) VALUES (1, 1)
                 ON DUPLICATE KEY UPDATE visitor_count = visitor_count + 1'
            );
            $_SESSION['site_visit_counted'] = true;
        }
        $siteVisitorCount = (int) $visitorDb->query(
            'SELECT visitor_count FROM site_visitor_counter WHERE id = 1'
        )->fetchColumn();
    } catch (PDOException $exception) {
        error_log('Site visitor counter unavailable: ' . $exception->getMessage());
    }
}
$officePhone = trim((string) ($profile['phone_primary'] ?? ''));
$officePhoneLink = preg_replace('/[^0-9+]/', '', $officePhone);
$officeEmail = trim((string) ($profile['email_official'] ?? ''));

$pageTitle = isset($pageTitle) ? $pageTitle : APP_NAME_EN;
$documentTitle = siteLanguage() === 'am'
    ? siteTranslatePlain($pageTitle) . ' | ' . APP_NAME_AM
    : str_replace('&', 'and', $pageTitle . ' | ' . APP_NAME_EN);
$pageScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$pageDescriptions = [
    'index.php' => 'Official services, technology support, innovation programs, and digital skills initiatives from Konso Zone.',
    'about.php' => 'Learn about the Konso Zone Innovation Technology Office, its mandate, and institutional priorities.',
    'history.php' => 'Read about the establishment and development of the Konso Zone Innovation Technology Office.',
    'mission_vision.php' => 'Explore the office mission, vision, and values guiding local science, innovation, and digital development.',
    'mint_alignment.php' => 'See how local innovation and technology priorities align with regional and national strategies.',
    'directorates.php' => 'Find directorates, experts, and responsibilities for technology, innovation, training, and institutional support.',
    'experts.php' => 'Meet the professional team supporting information technology, innovation, planning, and digital skills in Konso Zone.',
    'services.php' => 'Browse ICT support, innovation guidance, training, equipment assessment, and other office services.',
    'service_request.php' => 'Submit a service request to the responsible directorate and track its progress with a tracking code.',
    'projects.php' => 'Discover technology, innovation, and development projects supported by the office.',
    'research.php' => 'Learn about research, development, innovation, and collaboration activities at the office.',
    'latest.php' => 'Read the latest office news, announcements, vacancies, and gallery updates.',
    'news.php' => 'Read news and activity updates from the Konso Zone Innovation Technology Office.',
    'vacancies.php' => 'Find current job vacancies and internship opportunities published by the office.',
    'contact.php' => 'Contact the Konso Zone Innovation Technology Office for information and support.',
    'with-us.php' => 'Explore collaboration opportunities with the Konso Zone Innovation Technology Office.',
    'digital-id.php' => 'Find guidance and support information for digital identity and related online services.',
    'five-million-ethiopian-coders.php' => 'Learn about digital skills and coding opportunities through the Five Million Ethiopian Coders initiative.',
    'mesob.php' => 'Explore the MESOB digital innovation and public service initiative.',
];
$pageDescription = isset($pageDescription) && is_string($pageDescription) && trim($pageDescription) !== ''
    ? trim($pageDescription)
    : ($pageDescriptions[$pageScript] ?? 'Explore ' . strip_tags((string) $pageTitle) . ' at ' . APP_NAME_EN . ', serving Konso Zone.');
$canonicalParams = [];
foreach (['id', 'unit', 'group', 'tab'] as $parameterName) {
    $parameterValue = $_GET[$parameterName] ?? null;
    if (is_string($parameterValue) && trim($parameterValue) !== '') {
        $canonicalParams[$parameterName] = trim($parameterValue);
    } elseif (is_int($parameterValue)) {
        $canonicalParams[$parameterName] = $parameterValue;
    }
}
$canonicalPath = $pageScript === 'index.php' ? '' : $pageScript;
$languageUrls = [];
foreach (['en', 'am'] as $languageCode) {
    $languageParams = $canonicalParams;
    $languageParams['lang'] = $languageCode;
    $languageUrls[$languageCode] = BASE_URL . $canonicalPath . '?' . http_build_query($languageParams);
}
$canonicalParams['lang'] = siteLanguage();
$canonicalUrl = BASE_URL . $canonicalPath . '?' . http_build_query($canonicalParams);
?>
<!DOCTYPE html>
<html lang="<?= siteLanguage() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($documentTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="alternate" hreflang="en" href="<?= htmlspecialchars($languageUrls['en'], ENT_QUOTES, 'UTF-8') ?>">
    <link rel="alternate" hreflang="am" href="<?= htmlspecialchars($languageUrls['am'], ENT_QUOTES, 'UTF-8') ?>">
    <link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($languageUrls['en'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= htmlspecialchars(APP_SHORT_NAME, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($documentTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:locale" content="<?= siteLanguage() === 'am' ? 'am_ET' : 'en_ET' ?>">
    <meta name="twitter:card" content="summary">
    
    <!-- Bootstrap 5.3 CSS -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
    <div class="site-topbar text-white">
        <div class="container-fluid px-3 px-xl-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center flex-wrap gap-2 gap-lg-3">
                <span class="text-3d-amharic fw-bold">ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት</span>
                <span class="site-topbar-divider d-none d-lg-inline" aria-hidden="true"></span>
                <?php if ($officePhone !== ''): ?>
                    <a href="tel:<?= htmlspecialchars($officePhoneLink, ENT_QUOTES, 'UTF-8') ?>" class="site-topbar-phone text-white text-decoration-none">
                        <i class="bi bi-telephone me-2" aria-hidden="true"></i>Tell: <?= htmlspecialchars($officePhone, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-3 site-topbar-tools">
                <a class="site-topbar-search-icon" href="<?= BASE_URL ?>search.php?lang=<?= rawurlencode(siteLanguage()) ?>" aria-label="Search the public site">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </a>
                <div class="site-topbar-socials d-flex align-items-center gap-3" aria-label="Social links">
                    <a href="<?= htmlspecialchars(OFFICE_FACEBOOK_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="<?= htmlspecialchars(OFFICE_TELEGRAM_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Telegram"><i class="bi bi-telegram"></i></a>
                    <a href="https://wa.me/251111265737" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <?php if ($officePhone !== ''): ?>
                        <a href="tel:<?= htmlspecialchars($officePhoneLink, ENT_QUOTES, 'UTF-8') ?>" aria-label="Call the office"><i class="bi bi-telephone-fill"></i></a>
                    <?php endif; ?>
                </div>
                <span class="site-topbar-divider d-none d-md-inline" aria-hidden="true"></span>
                <div class="site-language-badge" role="group" aria-label="Choose page language">
                    <a class="site-language-option<?= siteLanguage() === 'en' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(siteLanguageUrl('en'), ENT_QUOTES, 'UTF-8') ?>" hreflang="en" lang="en"<?= siteLanguage() === 'en' ? ' aria-current="true"' : '' ?>>EN</a>
                    <a class="site-language-option<?= siteLanguage() === 'am' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(siteLanguageUrl('am'), ENT_QUOTES, 'UTF-8') ?>" hreflang="am" lang="am"<?= siteLanguage() === 'am' ? ' aria-current="true"' : '' ?>>አማ</a>
                </div>
            </div>
        </div>
    </div>

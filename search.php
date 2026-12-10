<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Search the Public Site';
$requestedQuery = $_GET['q'] ?? '';
$searchQuery = is_string($requestedQuery) ? trim($requestedQuery) : '';
$searchQuery = mb_substr($searchQuery, 0, 120);
$searchTerms = $searchQuery === ''
    ? []
    : preg_split('/\s+/u', mb_strtolower($searchQuery), -1, PREG_SPLIT_NO_EMPTY);

$publicPages = [
    ['path' => 'index.php', 'title' => 'Home', 'description' => 'Office services, technology support, innovations, digital skills and public information for Konso Zone.', 'keywords' => 'home ICT digital transformation community'],
    ['path' => 'about.php', 'title' => 'About Us', 'description' => 'Office mandate, institutional priorities, structure and responsibilities.', 'keywords' => 'about organization mandate responsibilities'],
    ['path' => 'history.php', 'title' => 'Office History', 'description' => 'Establishment and development of the Konso Zone Innovation Technology Office.', 'keywords' => 'history background establishment'],
    ['path' => 'mission_vision.php', 'title' => 'Mission and Vision', 'description' => 'Office mission, vision, values and strategic direction.', 'keywords' => 'mission vision values objectives'],
    ['path' => 'mint_alignment.php', 'title' => 'MInT Alignment', 'description' => 'Regional and national innovation and technology strategy alignment.', 'keywords' => 'MInT strategy national regional policy'],
    ['path' => 'directorates.php', 'title' => 'Directorates', 'description' => 'Directorate responsibilities, teams and technology services.', 'keywords' => 'directorate team software network infrastructure'],
    ['path' => 'experts.php', 'title' => 'Experts', 'description' => 'Professional team supporting technology, research, planning and digital skills.', 'keywords' => 'experts professionals staff'],
    ['path' => 'services.php', 'title' => 'Services', 'description' => 'ICT support, equipment evaluation, renewable energy, innovation, training and institutional assistance.', 'keywords' => 'computer network software website repair equipment radiation safety solar training service'],
    ['path' => 'service_request.php', 'title' => 'Request a Service', 'description' => 'Submit an institutional service request and track its progress.', 'keywords' => 'request support submit tracking code'],
    ['path' => 'projects.php', 'title' => 'Projects and Achievements', 'description' => 'Technology, innovation and development projects supported by the Office.', 'keywords' => 'projects achievements development'],
    ['path' => 'research.php', 'title' => 'Research and Innovation', 'description' => 'Research, development, innovation, collaboration and technology transfer.', 'keywords' => 'research proposal paper innovation invention collaboration'],
    ['path' => 'technology.php', 'title' => 'Technology and Innovation', 'description' => 'Technology solutions and innovations for local development.', 'keywords' => 'technology innovation solutions'],
    ['path' => 'news.php', 'title' => 'News', 'description' => 'Public news and activity updates from the Office.', 'keywords' => 'news updates announcements'],
    ['path' => 'latest.php', 'title' => 'Latest Updates', 'description' => 'Latest news, announcements, vacancies and gallery updates.', 'keywords' => 'latest updates gallery vacancy announcement'],
    ['path' => 'vacancies.php', 'title' => 'Vacancies', 'description' => 'Current employment and internship opportunities.', 'keywords' => 'vacancy jobs employment internship'],
    ['path' => 'gallery.php', 'title' => 'Gallery', 'description' => 'Public photos and media from Office programs and activities.', 'keywords' => 'gallery photos images media'],
    ['path' => 'contact.php', 'title' => 'Contact Us', 'description' => 'Office contact information and public inquiry form.', 'keywords' => 'contact phone email location address'],
    ['path' => 'with-us.php', 'title' => 'Work With Us', 'description' => 'Collaboration opportunities with public institutions, researchers and partners.', 'keywords' => 'collaboration partner partnership sectors'],
    ['path' => 'woreda-offices.php', 'title' => 'Woreda Offices', 'description' => 'Innovation and technology offices serving towns and woredas in Konso Zone.', 'keywords' => 'woreda office town Karat Kena Kolme'],
    ['path' => 'zone-departments.php', 'title' => 'Zone Departments', 'description' => 'Public departments and their functions across Konso Zone.', 'keywords' => 'zone departments administration education health agriculture'],
    ['path' => 'digital-id.php', 'title' => 'Digital ID', 'description' => 'Public guidance for digital identity and related online services.', 'keywords' => 'digital identity Fayda ID'],
    ['path' => 'five-million-ethiopian-coders.php', 'title' => 'Five Million Ethiopian Coders', 'description' => 'Coding education and digital skills opportunities.', 'keywords' => 'coding programming digital skills training'],
    ['path' => 'mesob.php', 'title' => 'MESOB', 'description' => 'Information about the MESOB digital innovation and public service initiative.', 'keywords' => 'MESOB innovation digital public service'],
];

$searchResults = [];
if ($searchTerms !== []) {
    foreach ($publicPages as $publicPage) {
        $searchableText = mb_strtolower(implode(' ', [
            $publicPage['title'],
            $publicPage['description'],
            $publicPage['keywords'],
        ]));
        $matchesEveryTerm = true;
        $score = 0;
        foreach ($searchTerms as $term) {
            if (mb_strpos($searchableText, $term) === false) {
                $matchesEveryTerm = false;
                break;
            }
            $score += mb_strpos(mb_strtolower($publicPage['title']), $term) !== false ? 3 : 1;
        }
        if ($matchesEveryTerm) {
            $publicPage['score'] = $score;
            $searchResults[] = $publicPage;
        }
    }

    usort($searchResults, static function (array $first, array $second): int {
        return $second['score'] <=> $first['score'];
    });
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="container py-5 public-site-search">
    <header class="mb-4">
        <h1 class="section-title">Search the Public Site</h1>
        <p class="text-muted">Find information on public pages, services and initiatives.</p>
    </header>

    <form class="public-site-search-form mb-4" method="get" action="<?= BASE_URL ?>search.php" role="search">
        <label class="visually-hidden" for="publicSearchQuery">Search public pages</label>
        <input class="form-control" id="publicSearchQuery" name="q" type="search" maxlength="120" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>" placeholder="Try services, training, research or digital ID" required>
        <input type="hidden" name="lang" value="<?= siteLanguage() ?>">
        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i> Search</button>
    </form>

    <?php if ($searchQuery !== ''): ?>
        <p class="small text-muted" role="status">
            <?= count($searchResults) ?> result<?= count($searchResults) === 1 ? '' : 's' ?> for “<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>”
        </p>
        <?php if ($searchResults): ?>
            <div class="public-site-search-results">
                <?php foreach ($searchResults as $result): ?>
                    <?php
                    $resultUrl = BASE_URL . $result['path'];
                    $resultUrl .= (strpos($resultUrl, '?') === false ? '?' : '&') . 'lang=' . rawurlencode(siteLanguage());
                    ?>
                    <article class="public-site-search-result">
                        <h2><a href="<?= htmlspecialchars($resultUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($result['title'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                        <p><?= htmlspecialchars($result['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-light border" role="status">No public pages matched your search. Try a broader term.</div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

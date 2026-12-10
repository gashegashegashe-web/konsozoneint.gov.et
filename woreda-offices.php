<?php
/**
 * Konso Zone woreda-level Innovation and Technology offices.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/woreda_portal.php';

$pageTitle = 'Woreda Offices';
$officeProfiles = [
    [
        'office_key' => 'karat-town',
        'name' => 'Karat Town Administrative Innovation and Technology Office',
        'name_am' => 'ካራት ከተማ አስተዳደር ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
        'type' => 'Administrative Town',
        'icon' => 'bi-building',
        'description' => 'Coordinates digital administration, innovation support, ICT services, and technology-based public-service improvement for Karat Town and the municipal sector offices.',
        'focus' => ['Digital public services', 'Municipal ICT support', 'Local innovation'],
        'mandate' => 'Supports town offices and service units with dependable ICT, appropriate technology adoption, digital systems, technical problem-solving, and innovation coordination.',
        'responsibilities' => ['Municipal information technology support', 'Town digital-service planning', 'Technical equipment assessment', 'Coordination with zonal and regional institutions'],
        'facebook' => null,
        'telegram' => null
    ],
    [
        'office_key' => 'karat-zuria',
        'name' => 'Karat Zuria Woreda Innovation and Technology Office',
        'name_am' => 'ካራት ዙሪያ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
        'icon' => 'bi-diagram-3',
        'description' => 'Supports woreda institutions and rural communities through ICT infrastructure, digital systems, applied research, innovation support, and technology transfer.',
        'focus' => ['Community ICT access', 'Applied innovation', 'Institutional digitalization'],
        'mandate' => 'Serves as the woreda-level link for Konso Zone technology priorities, public-service digitalization, local problem-solving, research coordination, and youth and community innovation.',
        'responsibilities' => ['Woreda ICT infrastructure support', 'Digital systems and software guidance', 'Innovation and technology transfer', 'Research and community technology coordination'],
        'facebook' => 'https://www.facebook.com/profile.php?id=61596765226934',
        'telegram' => 'https://t.me/kzInTD'
    ],
    [
        'office_key' => 'kena',
        'name' => 'Kena Woreda Innovation and Technology Office',
        'name_am' => 'ከነ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
        'type' => 'Woreda',
        'icon' => 'bi-cpu',
        'description' => 'Provides coordinated technology guidance and digital service support to public institutions, schools, health facilities, and communities in Kena Woreda.',
        'focus' => ['Technical support', 'Digital capacity', 'Innovation initiatives'],
        'mandate' => 'Strengthens Kena Woreda institutional technology capacity through ICT assistance, digital-skills development, appropriate innovation, and inter-office coordination.',
        'responsibilities' => ['Institutional ICT assistance', 'School and community digital support', 'Local innovation coordination', 'Technical training and awareness'],
        'facebook' => null,
        'telegram' => null
    ],
    [
        'office_key' => 'zegen-zuria',
        'name' => 'Zegen Zuria Woreda Innovation and Technology Office',
        'name_am' => 'ዘጌን ዙሪያ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
        'type' => 'Woreda',
        'icon' => 'bi-laptop',
        'description' => 'Promotes appropriate technology, ICT expansion, digital-skills development, and practical innovation across Zegen Zuria Woreda institutions and communities.',
        'focus' => ['ICT development', 'Skills training', 'Technology adoption'],
        'mandate' => 'Adapts zonal innovation and technology priorities to Zegen Zuria needs, supports digital inclusion, improves ICT access, and coordinates practical technology solutions.',
        'responsibilities' => ['ICT connectivity and equipment support', 'Digital-skills and youth training', 'Innovation and technology adaptation', 'Institutional service improvement'],
        'facebook' => null,
        'telegram' => null
    ],
    [
        'office_key' => 'kolme',
        'name' => 'Kolme Woreda Innovation and Technology Office',
        'name_am' => 'ኮልሜ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
        'type' => 'Woreda',
        'icon' => 'bi-lightbulb',
        'description' => 'Connects Kolme Woreda institutions, schools, youth, and communities with ICT support, local innovation, technology transfer, and technical problem-solving.',
        'focus' => ['Youth innovation', 'Institutional support', 'Community technology'],
        'mandate' => 'Develops local technology capacity in Kolme Woreda, supports service offices, identifies community technology needs, and links practical ideas to zonal support.',
        'responsibilities' => ['Community and youth technology support', 'Institutional ICT troubleshooting', 'Digital learning and training', 'Local research and innovation linkage'],
        'facebook' => null,
        'telegram' => null
    ]
];
$officeProfilesByKey = [];
foreach ($officeProfiles as $officeProfile) {
    $officeProfilesByKey[$officeProfile['office_key']] = $officeProfile;
}

$officeRows = getDB()->query(
    'SELECT office_key, office_name, office_name_am, office_description,
            office_website, office_telegram, office_facebook
     FROM woreda_offices
     ORDER BY id'
)->fetchAll();
$woredaOffices = [];
foreach ($officeRows as $officeRow) {
    $officeKey = (string) $officeRow['office_key'];
    $officeNameAm = trim((string) ($officeRow['office_name_am'] ?? ''));
    $officeDescription = trim((string) ($officeRow['office_description'] ?? ''));
    $officeWebsite = trim((string) ($officeRow['office_website'] ?? ''));
    $officeTelegram = trim((string) ($officeRow['office_telegram'] ?? ''));
    $officeFacebook = trim((string) ($officeRow['office_facebook'] ?? ''));
    if (isset($officeProfilesByKey[$officeKey])) {
        $office = $officeProfilesByKey[$officeKey];
        $office['name'] = (string) $officeRow['office_name'];
        if ($officeNameAm !== '') {
            $office['name_am'] = $officeNameAm;
        }
        if ($officeDescription !== '') {
            $office['description'] = $officeDescription;
        }
        $office['website'] = isValidWoredaPortalUrl($officeWebsite) ? $officeWebsite : null;
        $office['telegram'] = isValidWoredaPortalUrl($officeTelegram) ? $officeTelegram : null;
        $office['facebook'] = isValidWoredaPortalUrl($officeFacebook) ? $officeFacebook : null;
    } else {
        $officeName = (string) $officeRow['office_name'];
        $office = [
            'office_key' => $officeKey,
            'name' => $officeName,
            'name_am' => $officeNameAm,
            'type' => stripos($officeName, 'town') !== false ? 'Administrative Town' : 'Woreda',
            'icon' => 'bi-building',
            'description' => $officeDescription !== ''
                ? $officeDescription
                : 'Supports public institutions and communities through ICT services, digital systems, appropriate innovation, and technology coordination.',
            'focus' => ['ICT support', 'Digital services', 'Local innovation'],
            'mandate' => 'Coordinates local technology needs, supports institutional digitalization, and connects community initiatives with zonal and regional assistance.',
            'responsibilities' => ['Institutional ICT support', 'Digital-skills and technology guidance', 'Local innovation coordination', 'Coordination with zonal and regional institutions'],
            'website' => isValidWoredaPortalUrl($officeWebsite) ? $officeWebsite : null,
            'facebook' => isValidWoredaPortalUrl($officeFacebook) ? $officeFacebook : null,
            'telegram' => isValidWoredaPortalUrl($officeTelegram) ? $officeTelegram : null,
        ];
    }

    $woredaOffices[] = $office;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="sector-page woreda-offices-page">
    <section class="sector-page-hero">
        <div class="container">
            <span class="sector-kicker"><i class="bi bi-buildings me-2"></i>Woreda-Level Network</span>
            <h1>Innovation and Technology Offices</h1>
            <p>Explore the Innovation and Technology offices serving Karat Town and the woreda administrations across Konso Zone.</p>
            <a class="btn btn-light rounded-pill px-4 py-2 mt-4 fw-bold" href="<?= BASE_URL ?>admin/login.php?portal=woreda">
                <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Woreda Sectors Login
            </a>
        </div>
    </section>

    <section class="sector-directory section-space" aria-labelledby="woreda-office-list">
        <div class="container">
            <div class="woreda-office-overview" id="woreda-overview">
                <div>
                    <h2>How the Offices Work Together</h2>
                </div>
                <p>Innovation and Technology offices at woreda and town level translate zonal priorities into practical support for public institutions, schools, health facilities, youth groups, and communities. They identify local technology needs, support digital systems and ICT equipment, promote appropriate innovation, and coordinate technical training and technology transfer.</p>
            </div>
            <div class="woreda-office-services" aria-label="Shared office services">
                <article><i class="bi bi-router"></i><h3>ICT Connectivity</h3><p>Networks, connectivity, computers, and institutional technical support.</p></article>
                <article><i class="bi bi-window-stack"></i><h3>Digital Services</h3><p>Software guidance, websites, databases, and e-service improvement.</p></article>
                <article><i class="bi bi-mortarboard"></i><h3>Skills and Training</h3><p>Digital literacy, professional skills, youth training, and awareness.</p></article>
                <article><i class="bi bi-lightbulb"></i><h3>Innovation Support</h3><p>Local problem identification, idea development, research, and technology transfer.</p></article>
            </div>
            <div class="sector-intro">
                <div>
                    <h2 id="woreda-office-list">Woreda and Town Offices</h2>
                </div>
                <div class="sector-search-wrap">
                    <label class="visually-hidden" for="woredaOfficeSearch">Search woreda offices</label>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input id="woredaOfficeSearch" type="search" placeholder="Search office or location" autocomplete="off">
                </div>
            </div>

            <div class="woreda-office-grid" id="woredaOfficeGrid">
                <?php foreach ($woredaOffices as $index => $office): ?>
                    <article class="woreda-office-card" data-office-search="<?= strtolower(htmlspecialchars($office['name'] . ' ' . $office['name_am'] . ' ' . $office['type'])) ?>">
                        <h3><?= htmlspecialchars($office['name']) ?></h3>
                        <?php if ($office['name_am'] !== ''): ?>
                            <p class="woreda-office-am"><?= htmlspecialchars($office['name_am']) ?></p>
                        <?php endif; ?>
                        <p><?= htmlspecialchars($office['description']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="sector-empty" id="woredaOfficeEmpty"<?= $woredaOffices ? ' hidden' : '' ?>>
                <?= $woredaOffices ? 'No woreda office matches your search.' : 'No offices are currently listed.' ?>
            </p>
        </div>
    </section>

    <section class="woreda-office-gallery section-space" aria-labelledby="woreda-office-gallery-heading">
        <div class="container">
            <div class="home-section-heading">
                <h2 id="woreda-office-gallery-heading">Woreda Office Technology Support</h2>
                <p>Representative activities in digital support, institutional assistance, training, and community technology initiatives.</p>
            </div>
            <div class="woreda-gallery-grid">
                <?php
                $gallery = [
                    ['office suport.jpg', 'Institutional technology support'],
                    ['kebele suport.jpg', 'Community and kebele support'],
                    ['school.jpg', 'School and digital learning support'],
                    ['Health.jpg', 'Health-sector technology collaboration']
                ];
                ?>
                <?php foreach ($gallery as $image): ?>
                    <figure class="woreda-gallery-card">
                        <img src="<?= BASE_URL ?>images/alignment/<?= rawurlencode($image[0]) ?>" alt="<?= htmlspecialchars($image[1]) ?>" loading="lazy">
                        <figcaption><?= htmlspecialchars($image[1]) ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<script>
var woredaSearch = document.getElementById('woredaOfficeSearch');
woredaSearch.addEventListener('input', function() {
    var term = woredaSearch.value.trim().toLowerCase();
    var visible = 0;
    var emptyMessage = document.getElementById('woredaOfficeEmpty');
    document.querySelectorAll('[data-office-search]').forEach(function(card) {
        var matches = card.dataset.officeSearch.includes(term);
        card.hidden = !matches;
        if (matches) visible++;
    });
    emptyMessage.textContent = term ? 'No woreda office matches your search.' : 'No offices are currently listed.';
    emptyMessage.hidden = visible !== 0;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

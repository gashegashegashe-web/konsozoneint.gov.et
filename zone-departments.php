<?php
/**
 * Konso Zone government sector department directory.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Zone Departments';
$departments = [
    ['name' => 'Administration and Security Department', 'name_am' => 'አስተዳደርና ደህንነት መምሪያ', 'category' => 'Administration', 'icon' => 'bi-shield-check', 'description' => 'Coordinates public administration, leadership support, peace and security, and institutional accountability.'],
    ['name' => 'Finance Department', 'name_am' => 'ፋይናንስ መምሪያ', 'category' => 'Administration', 'icon' => 'bi-cash-stack', 'description' => 'Plans and manages public financial resources, accounts, payments, and financial reporting.'],
    ['name' => 'Revenue Department', 'name_am' => 'ገቢ መምሪያ', 'category' => 'Administration', 'icon' => 'bi-receipt', 'description' => 'Administers tax and revenue collection, taxpayer services, and local revenue mobilization.'],
    ['name' => 'Plan and Economic Development Department', 'name_am' => 'ዕቅድና ኢኮኖሚ ልማት መምሪያ', 'category' => 'Planning', 'icon' => 'bi-graph-up-arrow', 'description' => 'Coordinates strategic planning, monitoring, evaluation, budgeting, and economic development.'],
    ['name' => 'Education Department', 'name_am' => 'ትምህርት መምሪያ', 'category' => 'Social', 'icon' => 'bi-mortarboard', 'description' => 'Supports schools, teacher development, access to education, learning quality, and TVET coordination.'],
    ['name' => 'Health Department', 'name_am' => 'ጤና መምሪያ', 'category' => 'Social', 'icon' => 'bi-hospital', 'description' => 'Leads public-health programs, health facilities, disease prevention, maternal care, and health information.'],
    ['name' => 'Agriculture Department', 'name_am' => 'ግብርና መምሪያ', 'category' => 'Economic', 'icon' => 'bi-tree', 'description' => 'Supports crop production, livestock and fisheries, extension services, natural-resource development, and food security.'],
    ['name' => 'Livestock and Fisheries Resource Department', 'name_am' => 'የእንስሳትና የዓሳ ሀብት መምሪያ', 'category' => 'Economic', 'icon' => 'bi-feather', 'description' => 'Provides animal-health, breeding, production, market, pastoral, and fisheries development services.'],
    ['name' => 'Water and Energy Department', 'name_am' => 'ውሃና ኃይል መምሪያ', 'category' => 'Infrastructure', 'icon' => 'bi-droplet', 'description' => 'Develops potable water, irrigation, sanitation, renewable-energy, and water-resource programs.'],
    ['name' => 'Road and Transport Department', 'name_am' => 'መንገድና ትራንስፖርት መምሪያ', 'category' => 'Infrastructure', 'icon' => 'bi-sign-turn-right', 'description' => 'Coordinates road construction and maintenance, transport services, road safety, and transport regulation.'],
    ['name' => 'Urban Development and Housing Department', 'name_am' => 'ከተማ ልማትና መኖሪያ መምሪያ', 'category' => 'Infrastructure', 'icon' => 'bi-buildings', 'description' => 'Supports urban planning, land use, housing, infrastructure, public works, and orderly settlement development.'],
    ['name' => 'Trade and Market Development Department', 'name_am' => 'ንግድና ገበያ ልማት መምሪያ', 'category' => 'Economic', 'icon' => 'bi-shop', 'description' => 'Promotes fair trade, market access, consumer protection, prices, cooperatives, and business growth.'],
    ['name' => 'Industry and Investment Department', 'name_am' => 'ኢንዱስትሪና ኢንቨስትመንት መምሪያ', 'category' => 'Economic', 'icon' => 'bi-building-gear', 'description' => 'Supports industrial investment, micro and small enterprise development, and productive manufacturing.'],
    ['name' => 'Innovation and Technology Department', 'name_am' => 'ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት', 'category' => 'Development', 'icon' => 'bi-lightbulb', 'description' => 'Coordinates innovation, ICT, research, digital transformation, technology transfer, and technical capacity development.'],
    ['name' => 'Culture and Tourism Department', 'name_am' => 'ባህልና ቱሪዝም መምሪያ', 'category' => 'Social', 'icon' => 'bi-globe2', 'description' => 'Preserves cultural heritage, supports cultural development, and promotes responsible tourism and local destinations.'],
    ['name' => 'Women and Social Affairs Department', 'name_am' => 'ሴቶችና ማህበራዊ ጉዳይ መምሪያ', 'category' => 'Social', 'icon' => 'bi-people', 'description' => 'Promotes gender equality, women and children protection, social inclusion, and community welfare.'],
    ['name' => 'Youth and Sports Department', 'name_am' => 'ወጣቶችና ስፖርት መምሪያ', 'category' => 'Social', 'icon' => 'bi-trophy', 'description' => 'Supports youth participation, skills, employment, creativity, sports, and volunteer opportunities.'],
    ['name' => 'Labor and Skills Department', 'name_am' => 'ሰራተኛና ክህሎት መምሪያ', 'category' => 'Economic', 'icon' => 'bi-person-workspace', 'description' => 'Coordinates employment, labor relations, occupational standards, TVET, skills certification, and workplace safety.'],
    ['name' => 'Environment and Climate Change Department', 'name_am' => 'አካባቢና የአየር ንብረት ለውጥ መምሪያ', 'category' => 'Development', 'icon' => 'bi-cloud-sun', 'description' => 'Supports environmental protection, climate resilience, pollution control, conservation, and green development.'],
    ['name' => 'Land Administration Department', 'name_am' => 'መሬት አስተዳደር መምሪያ', 'category' => 'Administration', 'icon' => 'bi-map', 'description' => 'Manages land registration, use planning, land information, surveying coordination, and responsible land administration.'],
    ['name' => 'Civil Service and Human Resource Development Department', 'name_am' => 'ሲቪል ሰርቪስና ሰው ሃብት ልማት መምሪያ', 'category' => 'Administration', 'icon' => 'bi-person-badge', 'description' => 'Coordinates public-sector staffing, performance, organizational development, training, and employee administration.'],
    ['name' => 'Communication Affairs Department', 'name_am' => 'ግንኙነት ጉዳይ መምሪያ', 'category' => 'Administration', 'icon' => 'bi-megaphone', 'description' => 'Publishes public information, coordinates media relations, and supports transparent institutional communication.']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="sector-page zone-departments-page">
    <section class="sector-page-hero">
        <div class="container">
            <span class="sector-kicker"><i class="bi bi-grid-3x3-gap me-2"></i>Konso Zone Public Institutions</span>
            <h1>Zone Departments and Sectors</h1>
            <p>Explore the principal government sectors supporting administration, economic growth, infrastructure, social services, and local development across Konso Zone.</p>
        </div>
    </section>

    <section class="sector-directory section-space" aria-labelledby="department-directory">
        <div class="container">
            <div class="sector-intro sector-intro-stack">
                <div>
                    <h2 id="department-directory">Konso Zone Sector Departments</h2>
                </div>
                <div class="department-controls">
                    <div class="sector-search-wrap">
                        <label class="visually-hidden" for="departmentSearch">Search departments</label>
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input id="departmentSearch" type="search" placeholder="Search department" autocomplete="off">
                    </div>
                </div>
            </div>

            <div class="department-grid" id="departmentGrid">
                <?php foreach ($departments as $department): ?>
                    <article class="department-card" data-category="<?= htmlspecialchars($department['category']) ?>" data-department-search="<?= strtolower(htmlspecialchars($department['name'] . ' ' . $department['name_am'] . ' ' . $department['description'])) ?>">
                        <h3><?= htmlspecialchars($department['name']) ?></h3>
                        <p class="department-am"><?= htmlspecialchars($department['name_am']) ?></p>
                        <p><?= htmlspecialchars($department['description']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="sector-empty" id="departmentEmpty" hidden>No zone department matches your search.</p>
        </div>
    </section>
</main>

<script>
(function() {
    var search = document.getElementById('departmentSearch');
    var emptyMessage = document.getElementById('departmentEmpty');

    search.addEventListener('input', function() {
        var term = search.value.trim().toLowerCase();
        var visible = 0;
        document.querySelectorAll('[data-department-search]').forEach(function(card) {
            var matches = card.dataset.departmentSearch.includes(term);
            card.hidden = !matches;
            if (matches) visible++;
        });
        emptyMessage.hidden = visible !== 0;
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

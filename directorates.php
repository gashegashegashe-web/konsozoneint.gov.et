<?php
/**
 * DIRECTORATES PAGE
 * Konso Zone Innovation and Technology Office
 * In line with Ministry of Innovation and Technology (MInT) Sector Organization.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Directorates & Sectors";
$profile = getOrgProfile();
$directoratePositions = require __DIR__ . '/includes/directorate_positions.php';

$directorates = [
    [
        'id' => 1,
        'name' => 'Software and Web Development and Administration Directorate',
        'name_am' => 'የሶፍትዌርና ድረ ገጽ ልማትና አስተዳደር ዳይሬክቶሬት',
        'code' => 'DIR-SWD-01',
        'desc' => 'Supports software systems, web platforms, digital administration, communication, and information technology services.',
        'mandates' => [],
        'experts' => [
            ['name' => $directoratePositions['Software and Web Development and Administration Directorate'][0], 'name_am' => 'ዌብሳይት አድሚኒስተር ባለሙያ III'],
            ['name' => $directoratePositions['Software and Web Development and Administration Directorate'][1], 'name_am' => 'ሶፍትዌር ዴቨሎፐር ባለሙያ III'],
            ['name' => $directoratePositions['Software and Web Development and Administration Directorate'][2], 'name_am' => 'የመገናኛና ኢንፎርሜሽን ቴክኖሎጂ ባለሙያ III']
        ],
        'icon' => 'bi-code-slash'
    ],
    [
        'id' => 2,
        'name' => 'ICT Infrastructure Development and Management Directorate',
        'name_am' => 'የኢኮቴ መሠረተ ልማት ዝርጋታና አስተዳደር ዳይሬክቶሬት',
        'code' => 'DIR-ICT-02',
        'desc' => 'Plans and manages communication infrastructure, ICT networks, computer equipment, and technical support.',
        'mandates' => [],
        'experts' => [
            ['name' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][0], 'name_am' => 'የቪድዮ ኮንፍራስ ባለሙያ III'],
            ['name' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][1], 'name_am' => 'የመገናኛና ኢንፎርሜሽን ቴክኖሎጂ ባለሙያ III'],
            ['name' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][2], 'name_am' => 'የኔትወርክ አስተዳዳሪ III'],
            ['name' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][3], 'name_am' => 'ኮምፒዩተር ጥገና ባለሙያ III']
        ],
        'icon' => 'bi-diagram-3-fill'
    ],
    [
        'id' => 3,
        'name' => 'Science and Technology Innovation Support, Monitoring and Capacity Building Directorate',
        'name_am' => 'የሳይንስና ቴክኖሎጅ ፈጠራ ስራዎች ድጋፍ ክትትልና አቅም ግንባታ ዳይሬክቶሬት',
        'code' => 'DIR-STI-03',
        'desc' => 'Supports innovation, technology transfer, monitoring, and institutional and human capacity development.',
        'mandates' => [],
        'experts' => [
            [
                'name' => $directoratePositions['Science and Technology Innovation Support, Monitoring and Capacity Building Directorate'][0],
                'name_am' => 'የአእምሮአዊ ንብረት ቴክኖሎጂ ሽግግር ማበረታቻ፣ ምክርና ድጋፍ ባለሙያ III',
                'responsibilities' => "Promotes intellectual property protection, technology transfer, and the utilization and commercialization of innovative technologies in alignment with Ethiopia's national innovation and technology development policies and strategies. Provides professional advice and technical support to researchers, inventors, innovators, entrepreneurs, educational institutions, and other stakeholders on identifying, documenting, protecting, and utilizing intellectual property. Facilitates the identification and adoption of appropriate technologies, promotes the development and improvement of indigenous technologies, strengthens collaboration between research institutions and industries, and supports the transformation of innovative ideas and research outputs into practical products, services, and solutions that contribute to regional and national economic and social development.",
            ],
            [
                'name' => $directoratePositions['Science and Technology Innovation Support, Monitoring and Capacity Building Directorate'][1],
                'name_am' => 'የሳይንስና ቴክኖሎጂ የሰው ኃይልና ተቋማት አቅም ግንባታ ባለሙያ III',
                'responsibilities' => "Strengthens the human resource capabilities and institutional performance of organizations engaged in science, technology, research, and innovation activities in accordance with Ethiopia's national development priorities and the strategic directions of the Ministry of Innovation and Technology. Identifies human resource and institutional capacity gaps, coordinates and supports professional training and skills development programs, facilitates technology and knowledge transfer, and promotes technical competencies among professionals and institutions. Provides professional and technical support to regional, zonal, and woreda-level innovation and technology institutions, encourages collaboration with universities, TVET institutions, research centers, and professional associations, and supports the establishment of an enabling environment for research, innovation, technology development, and sustainable institutional transformation.",
            ]
        ],
        'icon' => 'bi-mortarboard-fill'
    ],
];

$directorateUnits = [
    'software-development' => [
        'title' => 'Software and Web Development and Administration Directorate',
        'directorateId' => 1,
    ],
    'ict-infrastructure' => [
        'title' => 'ICT Infrastructure Development and Management Directorate',
        'directorateId' => 2,
    ],
    'innovation-support' => [
        'title' => 'Science and Technology Innovation Support, Monitoring and Capacity Building Directorate',
        'directorateId' => 3,
    ],
];

$requestedUnit = $_GET['unit'] ?? '';
$selectedUnit = is_string($requestedUnit) && isset($directorateUnits[$requestedUnit])
    ? $directorateUnits[$requestedUnit]
    : null;
$isSoftwareDevelopment = $selectedUnit !== null
    && $selectedUnit['directorateId'] === 1;
$isIctInfrastructure = $selectedUnit !== null
    && $selectedUnit['directorateId'] === 2;
$isInnovationSupport = $selectedUnit !== null
    && $selectedUnit['directorateId'] === 3;
$isFeaturedDirectorate = $isSoftwareDevelopment
    || $isIctInfrastructure
    || $isInnovationSupport;
$isDetailedDirectorate = $selectedUnit !== null;

$visibleDirectorates = $directorates;
if ($selectedUnit !== null) {
    $visibleDirectorates = array_values(array_filter(
        $directorates,
        static fn (array $directorate): bool => $directorate['id'] === $selectedUnit['directorateId']
    ));
}

$directorateOutcomes = [
    1 => [
        ['bi-building-check', 'Improved institutional digital services'],
        ['bi-globe-americas', 'Reliable and updated institutional website'],
        ['bi-code-square', 'Locally developed software applications'],
        ['bi-database-check', 'Improved information management'],
        ['bi-reception-4', 'Reliable ICT infrastructure and communication'],
        ['bi-graph-up-arrow', 'Increased digital capacity and innovation'],
    ],
    2 => [
        ['bi-router-fill', 'Stable and secure communication networks'],
        ['bi-laptop', 'Reliable institutional ICT equipment'],
        ['bi-camera-video', 'Effective remote meetings and communication'],
        ['bi-tools', 'Timely technical support and maintenance'],
        ['bi-shield-check', 'Improved network security and availability'],
        ['bi-person-workspace', 'Greater ICT knowledge and staff capacity'],
    ],
    3 => [
        ['bi-lightbulb-fill', 'Increased local innovation and technology use'],
        ['bi-arrow-left-right', 'Better technology transfer and adaptation'],
        ['bi-award-fill', 'Stronger intellectual property awareness'],
        ['bi-graph-up', 'Evidence-based innovation monitoring'],
        ['bi-mortarboard-fill', 'Expanded professional and institutional capacity'],
        ['bi-puzzle-fill', 'Sustainable research and innovation partnerships'],
    ],
];

$pageTitle = $selectedUnit['title'] ?? 'Core Operational Directorates';
$softwareHeroSlides = [
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Software development',
        'headline' => 'Software that serves people',
        'description' => 'Practical digital tools for better public services.',
        'alt' => 'Software professionals collaborating on digital solutions',
    ],
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'Web development',
        'headline' => 'Web experiences for everyone',
        'description' => 'Accessible platforms that connect people to information.',
        'alt' => 'Developer designing a modern web platform',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Secure systems and data',
        'headline' => 'Secure systems. Reliable data.',
        'description' => 'Trusted infrastructure for connected services.',
        'alt' => 'Enterprise server infrastructure for data systems',
    ],
    [
        'image' => 'software-hero-innovation.webp',
        'theme' => 'Digital transformation and innovation',
        'headline' => 'Innovation that moves us forward',
        'description' => 'Modern technology for smarter public services.',
        'alt' => 'Technology professional developing digital innovation solutions',
    ],
];
$ictHeroSlides = [
    [
        'image' => 'software-hero-network.webp',
        'theme' => 'Network infrastructure',
        'headline' => 'Connected, dependable networks',
        'description' => 'Reliable links for people, systems, and services.',
        'alt' => 'Close-up of network hardware and circuit infrastructure',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Servers and systems',
        'headline' => 'Infrastructure built to perform',
        'description' => 'Well-managed servers and devices keep work moving.',
        'alt' => 'Enterprise server infrastructure supporting digital systems',
    ],
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Technical support',
        'headline' => 'Support that keeps teams moving',
        'description' => 'Practical ICT help for people and equipment.',
        'alt' => 'Technology professionals collaborating around their computers',
    ],
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'Digital communications',
        'headline' => 'Better connections, clearer communication',
        'description' => 'Technology brings staff and services closer.',
        'alt' => 'Computer workstation used for web and digital communication',
    ],
];
$innovationHeroSlides = [
    [
        'image' => 'software-hero-innovation.webp',
        'theme' => 'Local innovation',
        'headline' => 'Local innovation, lasting impact',
        'description' => 'Support ideas that become useful local solutions.',
        'alt' => 'Technology professional developing an innovative solution',
    ],
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Capacity building',
        'headline' => 'Stronger skills. Stronger institutions.',
        'description' => 'Build the skills that help people and institutions grow.',
        'alt' => 'Professionals collaborating and building technical skills',
    ],
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'Technology transfer',
        'headline' => 'Research into real solutions',
        'description' => 'Connect research, technology, and community needs.',
        'alt' => 'Technology professional working with digital tools',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Monitoring and evaluation',
        'headline' => 'Measure progress. Strengthen results.',
        'description' => 'Use evidence to guide better innovation programs.',
        'alt' => 'Digital infrastructure supporting information monitoring',
    ],
];
$headOfficeHeroSlides = [
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Executive leadership',
        'headline' => 'Leadership that keeps us moving',
        'description' => 'Focused direction for effective public services.',
        'alt' => 'Professionals working together in a leadership team',
    ],
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'Office coordination',
        'headline' => 'One office. Shared purpose.',
        'description' => 'Coordinate teams, plans, and partners with clarity.',
        'alt' => 'Digital workstation supporting office coordination',
    ],
    [
        'image' => 'software-hero-innovation.webp',
        'theme' => 'Planning and accountability',
        'headline' => 'Decisions backed by evidence',
        'description' => 'Support transparent plans and accountable results.',
        'alt' => 'Professional working with technology in a modern workplace',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Public service delivery',
        'headline' => 'Public service, delivered well',
        'description' => 'Keep work responsive, timely, and people-centered.',
        'alt' => 'Reliable information systems supporting public service',
    ],
];
$humanResourcesHeroSlides = [
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Workforce development',
        'headline' => 'People power progress',
        'description' => 'Build skills and grow a capable public workforce.',
        'alt' => 'Professionals collaborating to develop their skills',
    ],
    [
        'image' => 'software-hero-innovation.webp',
        'theme' => 'Learning and growth',
        'headline' => 'Learning for lasting impact',
        'description' => 'Support continuous growth and stronger public service.',
        'alt' => 'Professional using technology to support learning and growth',
    ],
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'People-centered service',
        'headline' => 'Fair, people-centered service',
        'description' => 'Promote responsive and consistent HR support.',
        'alt' => 'Digital workplace tools supporting people-centered service',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Workforce planning',
        'headline' => 'Plan with people in mind',
        'description' => 'Use reliable workforce information to guide decisions.',
        'alt' => 'Information systems supporting workforce planning',
    ],
];
$planningBudgetHeroSlides = [
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Development planning',
        'headline' => 'Plan for meaningful progress',
        'description' => 'Align local priorities with clear development goals.',
        'alt' => 'Professionals collaborating on development priorities',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Budget preparation',
        'headline' => 'Budget with purpose',
        'description' => 'Connect resources to measurable public outcomes.',
        'alt' => 'Reliable information systems supporting budget preparation',
    ],
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'Monitoring and evaluation',
        'headline' => 'Measure what matters',
        'description' => 'Track progress and strengthen delivery with evidence.',
        'alt' => 'Digital tools supporting development monitoring and evaluation',
    ],
    [
        'image' => 'software-hero-innovation.webp',
        'theme' => 'Accountable resource use',
        'headline' => 'Resources. Results. Accountability.',
        'description' => 'Support transparent plans and responsible investment.',
        'alt' => 'Technology professional reviewing information for planning',
    ],
];
$recordsArchivesHeroSlides = [
    [
        'image' => 'software-hero-web.webp',
        'theme' => 'Records management',
        'headline' => 'Every record, in its place',
        'description' => 'Organize official documents for dependable access.',
        'alt' => 'Digital workstation used to organize official records',
    ],
    [
        'image' => 'software-hero-database.webp',
        'theme' => 'Archive preservation',
        'headline' => 'Preserve our institutional memory',
        'description' => 'Protect important records for the future.',
        'alt' => 'Secure information infrastructure for preserving records',
    ],
    [
        'image' => 'software-hero-development.webp',
        'theme' => 'Information access',
        'headline' => 'The right information, on time',
        'description' => 'Make authorized records easier to find and use.',
        'alt' => 'Professionals collaborating to access and use information',
    ],
    [
        'image' => 'software-hero-network.webp',
        'theme' => 'Secure records lifecycle',
        'headline' => 'Secure records. Trusted service.',
        'description' => 'Manage records safely through every stage.',
        'alt' => 'Secure network infrastructure supporting records management',
    ],
];
$featuredHeroSlides = $isSoftwareDevelopment
    ? $softwareHeroSlides
    : ($isIctInfrastructure
        ? $ictHeroSlides
        : ($isInnovationSupport ? $innovationHeroSlides : []));
if (!$isFeaturedDirectorate) {
    $featuredHeroSlides = [];
}
$directorateHeroImageSets = [
    1 => [
        ['path' => 'images/Home Hero/software instalation.jpg', 'alt' => 'Software installation and configuration'],
        ['path' => 'images/Home Hero/student aparantship practice.jpg', 'alt' => 'Student apprenticeship and practical technology training'],
        ['path' => 'images/intiative/ethiocoders1.png', 'alt' => 'Ethiopian coding initiative'],
        ['path' => 'images/intiative/ethiocoders5.png', 'alt' => 'Digital skills development initiative'],
    ],
    2 => [
        ['path' => 'images/Home Hero/Hard wore repair.jpg', 'alt' => 'Computer hardware repair and technical support'],
        ['path' => 'images/Home Hero/software instalation.jpg', 'alt' => 'Software installation and configuration'],
        ['path' => 'images/alignment/office suport.jpg', 'alt' => 'ICT support for a public office'],
        ['path' => 'images/alignment/kebele suport.jpg', 'alt' => 'ICT support for local community services'],
    ],
    3 => [
        ['path' => 'images/Home Hero/student aparantship practice.jpg', 'alt' => 'Student apprenticeship and practical technology training'],
        ['path' => 'images/Home Hero/Civil Servant Literacy Training Session.jpg', 'alt' => 'Civil servants taking part in skills training'],
        ['path' => 'images/intiative/ethiocoders5.png', 'alt' => 'Digital skills development initiative'],
        ['path' => 'images/intiative/mesob3.png', 'alt' => 'Local digital innovation initiative'],
    ],
];
foreach ($featuredHeroSlides as $slideIndex => &$slide) {
    $heroImage = $directorateHeroImageSets[$selectedUnit['directorateId']][$slideIndex];
    $slide['image'] = $heroImage['path'];
    $slide['alt'] = $heroImage['alt'];
}
unset($slide);
$featuredHeroCarouselId = $isSoftwareDevelopment
    ? 'softwareHeroCarousel'
    : ($isIctInfrastructure
        ? 'ictHeroCarousel'
        : ($isInnovationSupport ? 'innovationHeroCarousel' : 'directorateHeroCarousel'));
$directorateServiceGroups = [
    1 => 'ICT & Digital Services',
    2 => 'ICT & Digital Services',
    3 => 'Innovation & Technology Development',
];
$featuredHeroServicesUrl = $selectedUnit !== null
    ? BASE_URL . 'services.php?group=' . rawurlencode(
        $directorateServiceGroups[$selectedUnit['directorateId']]
    )
    : '';
$featuredHeroRequestUrl = BASE_URL . 'service_request.php';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<?php if ($isFeaturedDirectorate): ?>
<div class="py-5 text-white page-banner directorates-page-banner<?= $isDetailedDirectorate ? ' software-directorate-hero' : '' ?><?= $isFeaturedDirectorate ? ' directorate-featured-hero' : '' ?>">
    <div class="directorate-hero-art">
        <div id="<?= $featuredHeroCarouselId ?>" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5500" data-bs-pause="hover" data-bs-touch="true" aria-label="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> image slideshow">
            <div class="carousel-indicators">
                <?php foreach ($featuredHeroSlides as $slideIndex => $slide): ?>
                <button type="button" data-bs-target="#<?= $featuredHeroCarouselId ?>" data-bs-slide-to="<?= $slideIndex ?>"<?= $slideIndex === 0 ? ' class="active" aria-current="true"' : '' ?> aria-label="<?= htmlspecialchars($slide['theme'], ENT_QUOTES, 'UTF-8') ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($featuredHeroSlides as $slideIndex => $slide): ?>
                <?php $heroSlideImageUrl = BASE_URL . str_replace('%2F', '/', rawurlencode($slide['image'])); ?>
                <div class="carousel-item directorate-hero-slide<?= $slideIndex === 0 ? ' active' : '' ?>">
                    <img
                        class="directorate-hero-slide-image"
                        src="<?= htmlspecialchars($heroSlideImageUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($slide['alt'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $slideIndex === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                    >
                    <div class="directorate-hero-slide-content">
                        <h1><?= htmlspecialchars($slide['headline'], ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="directorate-hero-lead"><?= htmlspecialchars($slide['description'], ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="directorate-hero-actions">
                            <a class="directorate-hero-button directorate-hero-button-primary" href="<?= htmlspecialchars($featuredHeroServicesUrl, ENT_QUOTES, 'UTF-8') ?>">Our Services <i class="bi bi-arrow-down-right" aria-hidden="true"></i></a>
                            <a class="directorate-hero-button directorate-hero-button-secondary" href="<?= htmlspecialchars($featuredHeroRequestUrl, ENT_QUOTES, 'UTF-8') ?>">Get Services <i class="bi bi-arrow-down-right" aria-hidden="true"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#<?= $featuredHeroCarouselId ?>" data-bs-slide="prev" aria-label="Previous image">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#<?= $featuredHeroCarouselId ?>" data-bs-slide="next" aria-label="Next image">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<main class="container py-5 directorates-page-content">
    <?php if ($isSoftwareDevelopment): ?>
    <section id="directorate-introduction" class="software-directorate-section mb-5" aria-labelledby="software-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="software-directorate-title" class="fw-bold mt-3 text-navy">Software and Web Development and Administration Directorate</h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am">የሶፍትዌርና ድረ ገጽ ልማትና አስተዳደር ዳይሬክቶሬት</p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The Directorate plans, develops, administers, and maintains the office's institutional software systems and digital platforms. It provides dependable web services, database management, secure hosting, digital communication, technical support, and locally relevant technology solutions for the public and partner institutions.</p>
                    <p>It works with office departments to turn operational needs into practical digital solutions. It protects institutional information and keeps services reliable and accessible. It also strengthens staff capacity through training, support, and continuous improvement.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To provide secure, modern, and sustainable digital services that strengthen institutional effectiveness and improve public service delivery.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To deliver reliable software, web, database, communication, and ICT services through coordinated and responsive technical service delivery.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Develop and implement secure, practical institutional software solutions.',
                    'Maintain a current, accessible, and reliable institutional website.',
                    'Improve data, hosting, network, and information-system management.',
                    'Strengthen digital security, availability, and technical support.',
                    'Build staff and stakeholder digital capacity and promote innovation.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="core-responsibilities" class="software-directorate-section mb-5" aria-labelledby="services-title">
        <div class="software-section-heading">
            <h2 id="services-title">Core Responsibilities and Services</h2>
        </div>
        <div class="row g-3">
            <?php
            $services = [
                ['Software Development and Implementation', 'Analyze, develop, implement, and improve office software systems.'],
                ['Website Development and Administration', 'Design, publish, update, and administer the institutional website.'],
                ['Database and Information Management', 'Maintain well-organized, reliable, and secure institutional data systems.'],
                ['Web Hosting and Domain Administration', 'Manage domains, hosting services, servers, backups, and availability.'],
                ['Digital Communication and ICT Support', 'Support digital communication channels, devices, and office ICT users.'],
                ['System Maintenance and Security', 'Monitor systems, apply updates, prevent incidents, and resolve technical issues.'],
                ['Digital Innovation and Automation', 'Identify opportunities to automate processes and introduce useful digital innovations.'],
                ['ICT Capacity Building', 'Provide training, guidance, and technology awareness to staff and stakeholders.'],
            ];
            foreach ($services as [$title, $description]): ?>
            <div class="col-md-6 col-xl-3">
                <article class="software-service-card h-100">
                    <h3><?= htmlspecialchars($title) ?></h3>
                    <p><?= htmlspecialchars($description) ?></p>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="organizational-structure" class="software-directorate-section mb-5" aria-labelledby="structure-title">
        <div class="software-section-heading">
            <h2 id="structure-title"><i class="bi bi-people-fill" aria-hidden="true"></i> Directorate Experts and Responsibilities</h2>
        </div>
        <div class="software-expert-profile-list">
            <article class="software-expert-profile" id="software-group-leader-profile" aria-labelledby="software-group-leader-title">
                <header class="software-expert-profile-heading">
                    <div>
                        <h3 id="software-group-leader-title">Software &amp; Systems Team Leader</h3>
                        <p lang="am">ሶፍትዌር እና ሲስተም ቡድን መሪ</p>
                    </div>
                </header>
                <div class="software-responsibility-text">
                    <p>Leads the team by preparing and monitoring its annual plan and budget in line with the directorate's plan; distributes work, coordinates staff, evaluates performance, and provides feedback. Identifies skills gaps and organizes training, manuals, and professional guidance. Coordinates institutional system studies, feasibility research, database planning, project proposals, and system design and implementation with relevant teams. Develops and improves information-management procedures, studies appropriate technologies, and monitors the implementation of research and reform initiatives. Leads the development and continuous improvement of the institutional website and information systems, supports information networks and updates, and provides technical advice and training to customers and staff.</p>
                </div>
            </article>
            <article class="software-expert-profile" id="website-administrator-profile" aria-labelledby="website-administrator-title">
                <header class="software-expert-profile-heading">
                    <div>
                        <h3 id="website-administrator-title"><?= htmlspecialchars($directoratePositions['Software and Web Development and Administration Directorate'][0], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p lang="am">ዌብሳይት አድሚኒስትሬተር ባለሙያ III</p>
                    </div>
                </header>
                <div class="software-responsibility-text">
                    <p>Website Requirements and Planning: Identify technology needs, prepare website enhancement requirements, and plan suitable designs with relevant experts and office units. Website Development and Improvement: Develop and update the institutional website based on analysis, approved designs, user feedback, and established guidelines. Content and Multilingual Access: Maintain consistent information, improve content, and make the website accessible in required languages as needed. User Support and Rights: Respond to website questions and technical problems, support users, and coordinate appropriate access and user rights. Management Policies and Training: Organize technical manuals and information, develop website policies and guidance, and train users and staff. Monitoring, Security, and Reporting: Analyze traffic and performance, protect the website from internal and external threats, apply security measures, and submit performance reports.</p>
                </div>
            </article>

            <article class="software-expert-profile" id="software-developer-profile" aria-labelledby="software-developer-title">
                <header class="software-expert-profile-heading">
                    <div>
                        <h3 id="software-developer-title"><?= htmlspecialchars($directoratePositions['Software and Web Development and Administration Directorate'][1], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p lang="am">ሶፍትዌር ዴቨሎፐር ባለሙያ III</p>
                    </div>
                </header>
                <div class="software-responsibility-text">
                    <?php
                    $developerResponsibilities = [
                        ['Needs Assessment', 'Conduct surveys and prepare concept papers based on institutional and user needs.'],
                        ['User Complaint Correction', 'Analyze and correct software issues raised by users.'],
                        ['Software Documentation', 'Prepare user documentation for middleware and related software.'],
                        ['Development Participation', 'Participate in software improvement meetings and provide professional input.'],
                        ['Policy and Requirements Research', 'Support studies on software usage policies and requirements.'],
                        ['External Software Monitoring', 'Monitor externally developed software and submit implementation reports.'],
                        ['Analysis Documentation', 'Prepare and review analysis documents for middleware software.'],
                        ['Software Design Documentation', 'Prepare and maintain software design documents.'],
                        ['Development and Testing', 'Plan, code, test, implement, and maintain small software applications.'],
                        ['Defect Resolution', 'Resolve major software defects raised by users and support implementation.'],
                        ['Performance Reporting', 'Prepare an individual work plan aligned with the team plan and submit periodic reports.'],
                    ];
                    $developerParagraph = array_map(
                        static fn(array $item): string => $item[0] . ': ' . $item[1],
                        $developerResponsibilities
                    );
                    ?>
                    <p><?= htmlspecialchars(implode(' ', $developerParagraph), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </article>

            <article class="software-expert-profile" id="communication-it-profile" aria-labelledby="communication-it-title">
                <header class="software-expert-profile-heading">
                    <div>
                        <h3 id="communication-it-title"><?= htmlspecialchars($directoratePositions['Software and Web Development and Administration Directorate'][2], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p lang="am">የመገናኛና ኢንፎርሜሽን ቴክኖሎጂ ባለሙያ III</p>
                    </div>
                </header>
                <div class="software-responsibility-text">
                    <?php
                    $communicationResponsibilities = [
                        ['Institutional Information Systems', 'Assess, plan, document, and analyze institutional information-system needs and requirements.'],
                        ['System and Software Analysis', 'Review business and engineering processes to support system analysis, design, coding, and software improvement.'],
                        ['User Feedback and Satisfaction', 'Conduct and participate in user satisfaction surveys and use feedback to improve system and software services.'],
                        ['Training and User Manuals', 'Prepare training materials, operating guidance, and manuals for institutional software and systems.'],
                        ['Network Requirement Analysis', 'Assess network service requirements and support efficient information exchange and improved procedures.'],
                        ['Network Design and Documentation', 'Gather and organize technical information for network design, planning, and implementation documents.'],
                        ['ICT Support Planning', 'Update support plans, classify requests, identify service gaps, and coordinate timely corrective action.'],
                        ['ICT Service Delivery', 'Provide reliable technical support at the required time and quality for staff and institutional work units.'],
                        ['Training and Consultation', 'Deliver information-system training and advisory support based on institutional needs.'],
                    ];
                    $communicationParagraph = array_map(
                        static fn(array $item): string => $item[0] . ': ' . $item[1],
                        $communicationResponsibilities
                    );
                    ?>
                    <p><?= htmlspecialchars(implode(' ', $communicationParagraph), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </article>
        </div>
    </section>

    <section id="expected-outcomes" class="software-directorate-section mb-5" aria-labelledby="outcomes-title">
        <div class="software-section-heading">
            <h2 id="outcomes-title">Expected Outcomes</h2>
        </div>
        <div class="row g-3">
            <?php
            $outcomes = [
                ['bi-building-check', 'Improved institutional digital services'],
                ['bi-globe-americas', 'Reliable and updated institutional website'],
                ['bi-code-square', 'Locally developed software applications'],
                ['bi-database-check', 'Improved information management'],
                ['bi-reception-4', 'Reliable ICT infrastructure and communication'],
                ['bi-graph-up-arrow', 'Increased digital capacity and innovation'],
            ];
            foreach ($outcomes as [$icon, $title]): ?>
            <div class="col-md-6 col-lg-4">
                <div class="software-outcome-card"><i class="bi <?= $icon ?>" aria-hidden="true"></i><span><?= htmlspecialchars($title) ?></span></div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php elseif ($selectedUnit !== null): ?>
    <?php $dir = $visibleDirectorates[0]; ?>
    <?php if ($dir['id'] === 2): ?>
    <section class="software-directorate-section mb-5" aria-labelledby="ict-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="ict-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The ICT Infrastructure Development and Management Directorate plans, installs, operates, and maintains the office's communication and information technology infrastructure. It provides dependable networks, devices, internet services, video conferencing, technical support, and secure communication services.</p>
                    <p>The directorate coordinates infrastructure upgrades and preventive maintenance with relevant departments and partner institutions to keep government services available, reliable, and accessible.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To provide secure, modern, and reliable ICT infrastructure that enables efficient institutional operations and quality public services.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To develop and manage stable networks, communication systems, digital devices, and technical support services through coordinated and proactive maintenance.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Develop and maintain reliable LAN, WAN, internet, Wi-Fi, and communication networks.',
                    'Improve the availability and performance of computers, printers, servers, and digital devices.',
                    'Strengthen network security, monitoring, troubleshooting, and incident response.',
                    'Support video conferencing, telephony, audiovisual, and digital communication systems.',
                    'Increase staff technical capacity and ensure timely ICT support and maintenance.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php elseif ($dir['id'] === 3): ?>
    <section class="software-directorate-section mb-5" aria-labelledby="innovation-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="innovation-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The Science and Technology Innovation Support, Monitoring and Capacity Building Directorate promotes local innovation, technology transfer, intellectual property, and applied research. It strengthens institutions and professionals through coordinated capacity-building programs.</p>
                    <p>The directorate works with communities, offices, researchers, and partner institutions to monitor innovation activities and translate useful technologies into practical development solutions.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To establish a strong innovation culture supported by accessible science and technology knowledge, capable institutions, and locally adapted solutions.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To support innovation and technology transfer, monitor science and technology activities, and build sustainable human and institutional capacity.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Promote local innovation and support technology transfer to communities and institutions.',
                    'Strengthen intellectual property awareness and innovation protection.',
                    'Monitor and evaluate science and technology programs and project outcomes.',
                    'Build institutional and human capacity through training, research, and technical assistance.',
                    'Coordinate partnerships that advance evidence-based and sustainable technology solutions.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php elseif ($dir['id'] === 4): ?>
    <section class="software-directorate-section mb-5" aria-labelledby="head-office-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="head-office-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The Head of Office provides executive leadership and coordinates the office's administrative, technical, and governance activities. The office head ensures that approved plans, decisions, reports, and public services are implemented effectively.</p>
                    <p>This position coordinates directorates, stakeholders, higher authorities, and administrative support staff to maintain accountability and consistent institutional performance.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To provide accountable, responsive, and effective leadership that enables the office to deliver modern innovation and technology services.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To coordinate institutional leadership, administrative support, planning, supervision, and stakeholder engagement in line with government policies.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Coordinate the implementation of approved plans, policies, budgets, and institutional decisions.',
                    'Strengthen leadership, accountability, supervision, and effective communication across units.',
                    'Improve administrative support, records handling, reporting, and stakeholder coordination.',
                    'Ensure timely, transparent, and efficient delivery of office services.',
                    'Promote innovation, ethical conduct, capacity development, and continuous institutional improvement.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php elseif ($dir['id'] === 5): ?>
    <section class="software-directorate-section mb-5" aria-labelledby="human-resources-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="human-resources-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The Human Resources Development Directorate manages workforce planning, organizational capacity, recruitment support, staff development, performance management, and employee welfare activities.</p>
                    <p>The directorate aligns human resource systems with office priorities and promotes professional conduct, equitable practices, and continuous learning across the organization.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To develop a capable, motivated, ethical, and high-performing workforce that delivers effective public services.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To plan, manage, and strengthen human resources through fair administration, training, performance support, and continuous professional development.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Plan workforce needs and support effective staffing and organizational structures.',
                    'Implement fair recruitment, placement, promotion, discipline, and employee management practices.',
                    'Strengthen staff training, coaching, performance evaluation, and professional development.',
                    'Improve employee motivation, welfare, workplace safety, and institutional commitment.',
                    'Maintain accurate personnel records and support equitable human resource administration.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php elseif ($dir['id'] === 6): ?>
    <section class="software-directorate-section mb-5" aria-labelledby="planning-budget-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="planning-budget-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The Development Planning and Budget Preparation Management Directorate coordinates strategic planning, annual work plans, budget preparation, implementation monitoring, evaluation, and reporting.</p>
                    <p>The directorate connects local priorities with approved programs and financial resources, ensuring that projects are measurable, transparent, timely, and aligned with regional and national development goals.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To establish an effective planning and budgeting system that directs resources toward measurable, sustainable, and inclusive development results.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To coordinate evidence-based planning, responsible budgeting, monitoring, evaluation, and reporting in support of accountable public service delivery.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Prepare integrated development plans aligned with community, woreda, regional, and national priorities.',
                    'Coordinate timely, transparent, and performance-based budget preparation.',
                    'Monitor implementation progress and evaluate outputs, outcomes, and resource utilization.',
                    'Strengthen planning data, reporting systems, and evidence-based decision-making.',
                    'Improve coordination, accountability, and the quality of development project management.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php elseif ($dir['id'] === 7): ?>
    <section class="software-directorate-section mb-5" aria-labelledby="records-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="records-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p>The Record and Archive Management Service controls the creation, receipt, filing, retrieval, preservation, transfer, and disposal of official records and archives.</p>
                    <p>The service supports transparent administration by protecting institutional memory, maintaining accurate document control, and providing timely access to authorized users.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Vision</h3>
                    <p>To maintain a secure, accessible, and reliable records and archives system that supports effective government administration.</p>
                    <h3 class="mt-4">Mission</h3>
                    <p>To manage institutional records and archives consistently throughout their lifecycle in compliance with approved policies and legal requirements.</p>
                </div>
            </div>
        </div>
        <div class="software-objectives mt-4">
            <h3 class="h5 fw-bold text-navy mb-3"><i class="bi bi-signpost-split me-2 text-primary"></i>Strategic Objectives</h3>
            <div class="row g-3">
                <?php foreach ([
                    'Organize official records using consistent classification, filing, indexing, and tracking systems.',
                    'Preserve important documents and archive materials against loss, damage, and unauthorized access.',
                    'Provide timely and controlled access to records for authorized staff and institutional processes.',
                    'Implement approved document retention, transfer, disposal, and audit procedures.',
                    'Build staff and stakeholder awareness of records management standards and responsibilities.',
                ] as $objective): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="software-objective-item"><i class="bi bi-check2-circle" aria-hidden="true"></i><span><?= htmlspecialchars($objective) ?></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php else: ?>
    <section class="software-directorate-section mb-5" aria-labelledby="generic-directorate-title">
        <div class="software-directorate-heading text-center mb-4">
            <h2 id="generic-directorate-title" class="fw-bold mt-3 text-navy"><?= htmlspecialchars($dir['name']) ?></h2>
            <p class="software-directorate-amharic-title fw-semibold mb-1" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-8">
                <div class="software-overview-card h-100">
                    <h3>Directorate Overview</h3>
                    <p><?= htmlspecialchars($dir['desc']) ?></p>
                    <p>This organizational unit coordinates its responsibilities with the office leadership and relevant institutions to provide reliable, accountable, and professional services.</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="software-overview-card h-100">
                    <h3>Directorate Information</h3>
                    <p><strong>Code:</strong> <?= htmlspecialchars($dir['code']) ?></p>
                    <h3 class="mt-4">Professional Positions</h3>
                    <p><?= count($dir['experts']) ?> <?= count($dir['experts']) === 1 ? 'position' : 'positions' ?> assigned to this organizational unit.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="software-directorate-section mb-5" aria-labelledby="generic-responsibilities-title">
        <div class="software-section-heading">
            <h2 id="generic-responsibilities-title">Core Responsibilities and Services</h2>
        </div>
        <div class="row g-3">
            <?php
            $genericCoreServices = [
                2 => [
                    ['Network Infrastructure', 'Plan, configure, and maintain institutional LAN, WAN, internet, and Wi-Fi services.'],
                    ['ICT Equipment Support', 'Manage, repair, configure, and maintain computers and peripheral devices.'],
                    ['Communication Systems', 'Support video conferencing, telephony, audiovisual, and digital communication services.'],
                    ['Network Security and Monitoring', 'Monitor infrastructure, troubleshoot faults, and protect systems against service interruptions.'],
                    ['ICT Capacity Building', 'Provide technical training and guidance to staff and institutional stakeholders.'],
                    ['Technical Maintenance Reporting', 'Document maintenance activities, equipment status, and recommended improvements.'],
                ],
                3 => [
                    ['Innovation and Technology Transfer', 'Promote local innovation and support technology transfer and adaptation.'],
                    ['Intellectual Property Support', 'Advise on intellectual property protection and innovation promotion.'],
                    ['Monitoring and Evaluation', 'Monitor and evaluate science and technology programs and project outcomes.'],
                    ['Capacity Building', 'Build institutional and professional capacity through training and technical support.'],
                    ['Applied Research Support', 'Coordinate practical research that addresses institutional and community needs.'],
                    ['Technology Partnership Coordination', 'Strengthen partnerships that advance innovation and sustainable technology solutions.'],
                ],
                4 => [
                    ['Executive Leadership', 'Coordinate institutional leadership and implementation of approved decisions.'],
                    ['Administrative Coordination', 'Coordinate directorates, support services, reporting, and stakeholder engagement.'],
                    ['Planning and Accountability', 'Support planning, supervision, transparency, and institutional accountability.'],
                    ['Public Service Coordination', 'Ensure timely and effective delivery of innovation and technology office services.'],
                    ['Policy Implementation', 'Coordinate the implementation of government policies, standards, and directives.'],
                    ['Institutional Communication', 'Maintain clear communication between leadership, units, and external stakeholders.'],
                ],
                5 => [
                    ['Human Resource Planning', 'Assess workforce needs and support organizational staffing and structures.'],
                    ['Staff Administration', 'Coordinate recruitment, placement, promotion, discipline, and personnel processes.'],
                    ['Training and Performance', 'Provide staff development, coaching, evaluation, and professional learning.'],
                    ['Employee Welfare', 'Support motivation, workplace safety, welfare, and organizational commitment.'],
                    ['Human Resource Records', 'Maintain accurate and confidential personnel records and official documentation.'],
                    ['Organizational Development', 'Support institutional effectiveness through organizational and capacity improvement.'],
                ],
                6 => [
                    ['Development Planning', 'Prepare integrated plans aligned with institutional and national priorities.'],
                    ['Budget Preparation', 'Coordinate transparent and performance-based budget planning.'],
                    ['Monitoring and Evaluation', 'Track implementation, outputs, outcomes, and resource utilization.'],
                    ['Reporting and Coordination', 'Strengthen evidence-based reporting and development project coordination.'],
                    ['Resource Allocation', 'Coordinate financial and material resources according to approved plans.'],
                    ['Plan Implementation Support', 'Support timely implementation and resolution of planning and budget gaps.'],
                ],
                7 => [
                    ['Records Management', 'Organize creation, receipt, filing, retrieval, and controlled document access.'],
                    ['Archive Preservation', 'Preserve records and archival materials against loss or unauthorized access.'],
                    ['Retention and Disposal', 'Apply approved retention, transfer, disposal, and audit procedures.'],
                    ['Records Guidance', 'Train staff and provide guidance on records management standards and responsibilities.'],
                    ['Record Classification and Indexing', 'Apply consistent classification, indexing, tracking, and filing systems.'],
                    ['Secure Records Access', 'Provide timely and controlled access to authorized users and institutional processes.'],
                ],
            ];
            $coreServices = $genericCoreServices[$dir['id']] ?? [
                ['Professional Coordination', 'Coordinate assigned expertise and organizational responsibilities effectively.'],
                ['Technical Support', 'Provide timely support, guidance, and service delivery to the office and community.'],
                ['Monitoring and Reporting', 'Monitor activities and prepare accurate reports for institutional accountability.'],
                ['Continuous Improvement', 'Improve processes, staff capacity, and service quality through regular review.'],
            ];
            foreach ($coreServices as [$title, $description]): ?>
             <div class="col-md-6 col-xl-4">
                <article class="software-service-card h-100">
                    <h3><?= htmlspecialchars($title) ?></h3>
                    <p><?= htmlspecialchars($description) ?></p>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($dir['id'] !== 4): ?>
    <section id="<?= $dir['id'] === 2 ? 'ict-expert-structure' : 'generic-expert-structure' ?>" class="software-directorate-section mb-5" aria-labelledby="generic-experts-title">
        <div class="software-section-heading">
            <h2 id="generic-experts-title"><i class="bi bi-people-fill" aria-hidden="true"></i> Directorate Experts and Responsibilities</h2>
        </div>
        <div class="software-expert-profile-list">
            <?php if ($dir['id'] === 2): ?>
                <?php
                $ictExpertProfiles = [
                    [
                        'title' => 'Information Communication Team Leader',
                        'title_am' => 'ኢንፎርሜሽን ኮሚዩኒኬሽን ቡድን መሪ',
                        'copy' => 'Leads and coordinates the team by preparing its work plan, assigning and monitoring responsibilities, supporting staff, and ensuring work is completed to the required quality and within expected timelines. Monitors service delivery, addresses customer complaints, reports issues, and coordinates timely resolutions. Identifies skills gaps, arranges training, and provides regular performance reports. Coordinates information-system needs assessments and software analysis, design, development, testing, implementation, user training, and ongoing improvement based on customer feedback. Leads network requirements analysis, design, installation, configuration, security, maintenance, and continuous improvement. Coordinates the planning, setup, operation, and maintenance of video-conferencing and training-center facilities, including their technical specifications and implementation.',
                    ],
                    [
                        'title' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][3],
                        'title_am' => 'ኮምፒዩተር ጥገና ባለሙያ III',
                        'copy' => 'Diagnoses and repairs computer hardware, software, application, peripheral, and network problems; records defects and applies practical corrections. Introduces new computer technologies and current software products to users, monitors existing software for proper operation, and upgrades software when necessary. Checks data-storage systems for proper operation and secure handling. Provides basic computer knowledge, safe use and handling advice, technical support, and user training. Protects files during maintenance and verifies that backed-up data repositories are handled carefully and securely. Prepares specifications for purchased ICT equipment and confirms delivery against technical specifications. Troubleshoots ICT equipment, network, and software faults, performs complex maintenance tasks, and uses customer feedback to improve team effectiveness and efficiency. Documents technical solutions for problems encountered during maintenance and keeps maintenance records.',
                    ],
                    [
                        'title' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][2],
                        'title_am' => 'የኔትወርክ አስተዳዳሪ III',
                        'copy' => 'Manages the office network infrastructure and conducts needs assessments for network expansion. Collects findings and research results from relevant sources, identifies network-use problems, and proposes practical solutions. Configures and maintains the computer network for reliable service delivery and prepares draft network security policies and usage guidelines. Performs activities required to protect information from damage and loss. Resolves problems affecting internet and data-service availability, including service interruptions, server failures, computer viruses, and damaged network cables. Where required, contacts telecom service providers, applies power balancing, installs and updates anti-virus protection, maintains backups, identifies damaged cables, and coordinates appropriate corrective action.',
                    ],
                    [
                        'title' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][1],
                        'title_am' => 'የመገናኛና ኢንፎርሜሽን ቴክኖሎጂ ባለሙያ III',
                        'copy' => 'Organizes institutional information-system requirements and conducts needs analysis. Assesses business and engineering processes to support system analysis and design, strengthens the coding and programming information base, and prepares training materials, user manuals, and operating guidelines. Develops the institutional support plan, categorizes support requests, identifies service gaps, and initiates corrective measures. Because technology is dynamic and security risks and skills gaps change continuously, identifies and applies current research findings and good practices, determines training needs, delivers training, builds professional competence, implements manuals and operating procedures, organizes information, and resolves technical problems.',
                    ],
                    [
                        'title' => $directoratePositions['ICT Infrastructure Development and Management Directorate'][0],
                        'title_am' => 'የቪድዮ ኮንፍራንስ ባለሙያ III',
                        'copy' => 'Plans, configures, operates, and maintains institutional video conferencing and audiovisual systems. Checks network capacity and internet quality before meetings, prepares cameras, microphones, displays, speakers, and room connectivity, and supports approved virtual meetings and remote participation. Applies information-security, privacy, user-access, and meeting-policy requirements; protects shared documents and restricted discussion spaces. Monitors system performance, diagnoses audio, video, network, account, and equipment faults, coordinates timely maintenance, and prepares technical reports. Develops usage guidance and training for meeting organizers and participants, supports remote collaboration with woreda, zonal, regional, and partner institutions, and maintains updated equipment records and preventive-maintenance schedules.',
                    ],
                ];
                ?>
                <?php foreach ($ictExpertProfiles as $expert): ?>
                    <article class="software-expert-profile">
                        <header class="software-expert-profile-heading">
                            <div>
                                <h3><?= htmlspecialchars($expert['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p lang="am"><?= htmlspecialchars($expert['title_am'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </header>
                        <div class="software-responsibility-text">
                            <p><?= htmlspecialchars($expert['copy'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <?php if ($dir['id'] === 1): ?>
                    <article class="software-expert-profile" id="software-team-leader-profile" aria-labelledby="software-team-leader-title">
                        <header class="software-expert-profile-heading">
                            <div>
                                <h3 id="software-team-leader-title">Software &amp; Systems Team Leader</h3>
                                <p lang="am">ሶፍትዌር እና ሲስተም ቡድን መሪ</p>
                            </div>
                        </header>
                        <div class="software-responsibility-text">
                            <p>Leads and coordinates software and systems development, web application administration, technical planning, implementation, testing, maintenance, and staff capacity development for the directorate.</p>
                        </div>
                    </article>
                <?php endif; ?>
                <?php if ($dir['id'] === 3): ?>
                    <article class="software-expert-profile" id="innovation-group-leader-profile" aria-labelledby="innovation-group-leader-title">
                        <header class="software-expert-profile-heading">
                            <div>
                                <h3 id="innovation-group-leader-title">Head of the Science and Technology Innovation Support Monitoring and Capacity Building Team</h3>
                                <p lang="am">የሳይንስና ቴክኖሎጂ ፈጠራ ሥራዎች ድጋፍ ክትትልና አቅም ግንባታ ቡድን መሪ</p>
                            </div>
                        </header>
                        <div class="software-responsibility-text">
                            <p>Leads and coordinates the directorate's work to establish and support Technology Innovation Information Service Centers (TISC) in collaboration with WIPO and national institutions. Selects partner institutions, prepares tripartite agreements, and designs projects to strengthen the centers. Promotes the use of technology information to provide product-improvement advice and consulting; monitors the use of scientific journals and research results shared through WIPO; and supports the established centers. Coordinates relevant training and awareness-raising activities with stakeholders to strengthen innovation and institutional capacity.</p>
                        </div>
                    </article>
                <?php endif; ?>
                <?php foreach ($dir['experts'] as $expert): ?>
                <article class="software-expert-profile">
                    <header class="software-expert-profile-heading">
                        <div>
                            <h3><?= htmlspecialchars($expert['name']) ?></h3>
                            <p lang="am"><?= htmlspecialchars($expert['name_am']) ?></p>
                        </div>
                    </header>
                    <?php if (!empty($expert['responsibilities'])): ?>
                    <div class="software-responsibility-text">
                        <p><?= htmlspecialchars($expert['responsibilities'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <section id="expected-outcomes-<?= (int)$dir['id'] ?>" class="software-directorate-section mb-5" aria-labelledby="outcomes-title-<?= (int)$dir['id'] ?>">
        <div class="software-section-heading">
            <h2 id="outcomes-title-<?= (int)$dir['id'] ?>">Expected Outcomes</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($directorateOutcomes[$dir['id']] ?? [] as [$icon, $title]): ?>
            <div class="col-md-6 col-lg-4">
                <div class="software-outcome-card"><i class="bi <?= $icon ?>" aria-hidden="true"></i><span><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></span></div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php else: ?>
    <div class="text-center max-w-3xl mx-auto mb-5">
        <h2 class="fw-bold text-navy"><?= $selectedUnit !== null ? 'Responsibilities and Key Projects' : 'Core Operational Directorates' ?></h2>
        <?php if ($selectedUnit !== null): ?>
        <p class="text-muted small">Directorate responsibilities and the professional positions assigned under this organizational unit.</p>
        <?php endif; ?>
    </div>
    <div class="row g-4">
        <?php foreach ($visibleDirectorates as $dir): ?>
            <div class="col-lg-6">
                <div id="directorate-<?= (int)$dir['id'] ?>" class="card h-100 border-0 shadow-sm rounded-4 p-4 bg-white directorate-detail-card">
                    <div class="directorate-detail-top d-flex justify-content-center align-items-center flex-column gap-2 mb-3">
                        <span class="badge font-monospace text-primary bg-light border"><?= $dir['code'] ?></span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center directorate-detail-icon">
                            <i class="bi <?= $dir['icon'] ?> fs-5"></i>
                        </div>
                    </div>

                    <h4 class="fw-bold mb-2 directorate-detail-title"><?= htmlspecialchars($dir['name']) ?></h4>
                    <p class="text-primary small mb-3" lang="am"><?= htmlspecialchars($dir['name_am']) ?></p>
                    <p class="text-muted small mb-3 leading-relaxed"><?= htmlspecialchars($dir['desc']) ?></p>

                    <?php if (!empty($dir['mandates'])): ?>
                    <div class="bg-light p-3 rounded-3 small mb-3">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-shield-check text-success me-1"></i> Core Mandates:</div>
                        <ul class="list-unstyled mb-0 text-secondary">
                            <?php foreach ($dir['mandates'] as $m): ?>
                                <li class="mb-1 d-flex align-items-start justify-content-center">
                                    <i class="bi bi-arrow-right-short text-primary fs-6 me-1 mt-0"></i>
                                    <span><?= htmlspecialchars($m) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <div class="directorate-detail-footer mt-auto pt-3 border-top d-flex justify-content-center align-items-center flex-column gap-2 small">
                        <strong class="text-dark"><i class="bi bi-person-workspace me-1"></i> <?= count($dir['experts']) ?> Professional Position<?= count($dir['experts']) === 1 ? '' : 's' ?></strong>
                        <div class="w-100 text-start">
                            <?php foreach ($dir['experts'] as $expert): ?>
                                <div class="border-top pt-2 mt-2">
                                    <?php $isAmharic = siteLanguage() === 'am'; ?>
                                    <div class="<?= $isAmharic ? 'text-muted' : 'fw-semibold text-dark' ?>" lang="<?= $isAmharic ? 'am' : 'en' ?>">
                                        <?= htmlspecialchars($isAmharic ? $expert['name_am'] : $expert['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

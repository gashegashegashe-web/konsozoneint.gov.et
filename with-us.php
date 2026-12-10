<?php
/**
 * Institutional collaboration network.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'With Us';
$institutionSlides = [
    [
        'title' => 'Woreda Offices',
        'description' => 'Working across public sector offices to improve coordinated services.',
        'image' => 'office suport.jpg',
    ],
    [
        'title' => 'Schools and TVET Institutions',
        'description' => 'Supporting digital learning, technology skills, and youth innovation.',
        'image' => 'school.jpg',
    ],
    [
        'title' => 'Health Sector',
        'description' => 'Partnering with hospitals, clinics, and health facilities across the woreda.',
        'image' => 'Health.jpg',
    ],
    [
        'title' => 'Community and Kebele Institutions',
        'description' => 'Connecting local priorities with practical technology support.',
        'image' => 'kebele suport.jpg',
    ],
    [
        'title' => 'Enterprise and Private Institutions',
        'description' => 'Supporting enterprises, private organizations, and artisan businesses with practical innovation and technology.',
        'image' => 'office suport.jpg',
    ],
    [
        'title' => 'NGOs and Development Partners',
        'description' => 'Working with non-governmental organizations on community development, technology access, and innovation projects.',
        'image' => 'kebele suport.jpg',
    ],
];
$alignmentGalleryImages = [
    ['image' => 'office suport.jpg', 'title' => 'Support for Woreda Offices'],
    ['image' => 'kebele suport.jpg', 'title' => 'Support for Kebele Communities'],
    ['image' => 'school.jpg', 'title' => 'Schools and TVET Institutions'],
    ['image' => 'Health.jpg', 'title' => 'Health Sector Institutions'],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="with-us-page">
    <section class="with-us-hero" aria-label="Institutions we work with">
        <?php foreach ($institutionSlides as $index => $slide): ?>
            <article class="with-us-slide<?= $index === 0 ? ' is-active' : '' ?>"<?= $index === 0 ? '' : ' hidden' ?> data-with-us-slide="<?= $index ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                <img class="with-us-slide-image" src="<?= BASE_URL ?>images/alignment/<?= rawurlencode($slide['image']) ?>" alt="<?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?>"<?= $index === 0 ? ' fetchpriority="high"' : '' ?>>
                <div class="with-us-slide-shade" aria-hidden="true"></div>
                <div class="container with-us-slide-inner">
                    <div class="with-us-slide-copy">
                        <span class="with-us-eyebrow"><i class="bi bi-people-fill" aria-hidden="true"></i> Institutions We Work With</span>
                        <h1><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                        <p><?= htmlspecialchars($slide['description'], ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="with-us-hero-actions">
                            <a class="btn btn-warning fw-bold text-dark rounded-3 px-4 py-2" href="<?= BASE_URL ?>research.php?tab=collaboration&amp;open=contact">Collaborate with us <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <button class="with-us-slide-arrow with-us-slide-previous" type="button" data-with-us-previous aria-label="Previous institution"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
        <button class="with-us-slide-arrow with-us-slide-next" type="button" data-with-us-next aria-label="Next institution"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
        <div class="with-us-slide-controls" aria-label="Choose institution slide">
            <?php foreach ($institutionSlides as $index => $slide): ?>
                <button type="button" class="<?= $index === 0 ? 'is-active' : '' ?>" data-with-us-go="<?= $index ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>" aria-label="Show <?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8') ?>"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="with-us-partners section-space">
        <div class="container">
            <div class="home-section-heading">
                <span class="home-kicker">Our collaboration network</span>
                <h2>Institutions We Work With</h2>
                <p>We coordinate with institutions at woreda, kebele, zonal, regional, and national levels to connect local needs with digital development and innovation.</p>
            </div>

            <div class="with-us-statement-grid mx-2 mx-md-4">
                <p class="fs-5 text-secondary mb-3"><strong class="text-navy">Konso Zone Innovation and Technology Department:</strong> The department coordinates ICT infrastructure, software and web systems, innovation support, research and technology transfer, capacity building, emerging technologies, and technical support for public institutions across the zone.</p>

                <p class="fs-5 text-secondary mb-3"><strong class="text-navy">Institutional alignment:</strong> Our work is aligned with Konso Zone sector priorities, the South Ethiopia Regional State Innovation and Technology Bureau, and national digital transformation and innovation directions of the Ministry of Innovation and Technology.</p>

                <p class="fs-5 text-secondary mb-3"><strong class="text-navy">Woreda sector offices:</strong> We work with administration, finance and revenue, planning, education, health, agriculture and livestock, water and energy, road and transport, urban development, trade and industry, culture and tourism, women and social affairs, youth and sports, labor and skills, environment and climate, land administration, civil service, and communication offices.</p>

                <p class="fs-5 text-secondary mb-3"><strong class="text-navy">Woreda and kebele institutions:</strong> Woreda and town sector offices, all kebeles, schools, TVET institutions, health facilities, community organizations, youth groups, private enterprises, artisan businesses, NGOs, and development partners collaborate on practical technology and innovation needs.</p>

                <p class="fs-5 text-secondary mb-0"><strong class="text-navy">Collaboration approach:</strong> Each partnership begins by identifying the local need, aligning it with the responsible department or sector, confirming technical feasibility, and agreeing on the support, referral, implementation, or follow-up pathway.</p>
            </div>
        </div>
    </section>

    <section class="with-us-gallery section-space" aria-labelledby="with-us-gallery-heading">
        <div class="container">
            <div class="home-section-heading">
                <h2 id="with-us-gallery-heading">Our Collaboration in Pictures</h2>
                <p>Photos highlighting the institutions and communities connected through our work.</p>
            </div>
            <div class="row g-4">
                <?php foreach ($alignmentGalleryImages as $galleryImage): ?>
                    <div class="col-sm-6 col-xl-3">
                        <figure class="with-us-gallery-card h-100">
                            <img src="<?= BASE_URL ?>images/alignment/<?= rawurlencode($galleryImage['image']) ?>" alt="<?= htmlspecialchars($galleryImage['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <figcaption><?= htmlspecialchars($galleryImage['title'], ENT_QUOTES, 'UTF-8') ?></figcaption>
                        </figure>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

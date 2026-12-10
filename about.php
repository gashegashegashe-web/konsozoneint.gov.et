<?php
/**
 * About the organization overview.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About Organization';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="about-page-hero about-page-hero-overview">
    <div class="container">
        <div class="about-hero-content">
            <span class="about-hero-icon" aria-hidden="true"><i class="bi bi-buildings"></i></span>
            <span class="about-hero-eyebrow">Institutional Profile</span>
            <h1>About Our Organization</h1>
            <p>Learn about the office's history, strategic foundation, and institutional alignment.</p>
            <a class="about-hero-link" href="#about-sections">Explore our profile <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
        </div>
    </div>
</section>

<main class="container py-5 about-overview-content" id="about-sections">
    <div class="about-overview-heading">
        <span class="section-badge">Discover the Office</span>
        <h2 class="section-title">Our Institutional Profile</h2>
        <p class="text-muted">Explore each part of our background and strategic foundation.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-6 col-lg-4">
            <a class="card about-topic-card h-100 p-4 border-0 shadow-sm rounded-4 text-decoration-none" href="<?= BASE_URL ?>history.php">
                <span class="icon-box-lg bg-primary bg-opacity-10 text-primary mb-3"><i class="bi bi-clock-history fs-3"></i></span>
                <h2 class="h5 fw-bold text-navy">History and Context</h2>
                <p class="text-muted small mb-0">Read about the office's background, establishment, and responsibilities.</p>
            </a>
        </div>
        <div class="col-md-6 col-lg-4">
            <a class="card about-topic-card h-100 p-4 border-0 shadow-sm rounded-4 text-decoration-none" href="<?= BASE_URL ?>mission_vision.php">
                <span class="icon-box-lg bg-success bg-opacity-10 text-success mb-3"><i class="bi bi-bullseye fs-3"></i></span>
                <h2 class="h5 fw-bold text-navy">Mission and Vision</h2>
                <p class="text-muted small mb-0">Explore the office's vision, mission, and core values.</p>
            </a>
        </div>
        <div class="col-md-6 col-lg-4">
            <a class="card about-topic-card h-100 p-4 border-0 shadow-sm rounded-4 text-decoration-none" href="<?= BASE_URL ?>mint_alignment.php">
                <span class="icon-box-lg bg-warning bg-opacity-10 text-warning mb-3"><i class="bi bi-diagram-3 fs-3"></i></span>
                <h2 class="h5 fw-bold text-navy">Institutional Alignment</h2>
                <p class="text-muted small mb-0">View regional and national collaboration and alignment information.</p>
            </a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

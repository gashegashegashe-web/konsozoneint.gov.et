<?php
/**
 * Public Navigation Bar
 * karat zurya woreda inovation technology off
 * In line with Ministry of Innovation and Technology (MInT) portal standards.
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$collaborationIsActive = in_array($currentPage, ['with-us.php', 'woreda-offices.php', 'zone-departments.php'], true)
    || ($currentPage === 'research.php' && ($_GET['open'] ?? '') === 'contact');
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm site-navbar">
    <div class="container-fluid px-3 px-xl-4">
        <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>index.php">
            <img src="<?= BASE_URL ?>assets/img/logo.png" alt="KZInT Official Logo" class="site-brand-logo me-3 object-fit-contain">
            <div>
                <span class="site-brand-title d-block fw-bold lh-sm">Konso Zone Innovation Technology Dep't</span>
                <span class="site-brand-subtitle d-block text-muted">Konso Zone, South Ethiopia Regional State</span>
            </div>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavDropdown" aria-controls="publicNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="publicNavDropdown">
            <ul class="navbar-nav ms-auto my-2 my-lg-0 align-items-xl-center">
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= ($currentPage === 'index.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">Home</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= in_array($currentPage, ['about.php', 'history.php', 'mission_vision.php', 'mint_alignment.php', 'experts.php', 'expert_details.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>about.php" id="aboutDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        About Us
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="aboutDropdown">
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>history.php">
                                <i class="bi bi-clock-history text-warning me-2 fs-6"></i> History
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>mission_vision.php">
                                <i class="bi bi-bullseye text-info me-2 fs-6"></i> Mission and Vision
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>mint_alignment.php">
                                <i class="bi bi-award text-success me-2 fs-6"></i> MInT Alignment
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>experts.php">
                                <i class="bi bi-people text-primary me-2 fs-6"></i> Experts
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= in_array($currentPage, ['services.php', 'service_details.php', 'service_request.php']) ? 'active' : '' ?>" href="<?= BASE_URL ?>services.php" id="servicesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Services
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="servicesDropdown">
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>services.php?group=ICT%20%26%20Digital%20Services"><i class="bi bi-tools text-primary me-2" aria-hidden="true"></i>ICT Technical Services</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>services.php?group=Innovation%20%26%20Technology%20Development"><i class="bi bi-lightbulb text-warning me-2" aria-hidden="true"></i>Digital Development and Innovation</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>services.php?group=Emerging%20Technology%20Services"><i class="bi bi-shield-check text-danger me-2" aria-hidden="true"></i>Equipment Evaluation and Radiation Safety</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>services.php?group=Capacity%20Building%20%26%20Training"><i class="bi bi-mortarboard text-success me-2" aria-hidden="true"></i>Training and Capacity Building</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>services.php?group=Institutional%20%26%20Community%20Support"><i class="bi bi-headset text-info me-2" aria-hidden="true"></i>Specific Digital Support</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= $collaborationIsActive ? 'active' : '' ?>" href="<?= BASE_URL ?>with-us.php" id="sectorsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Sectors
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="sectorsDropdown">
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>with-us.php"><i class="bi bi-people text-primary me-2" aria-hidden="true"></i>Collaboration Work</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>woreda-offices.php"><i class="bi bi-building text-warning me-2" aria-hidden="true"></i>Woreda Office</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>zone-departments.php"><i class="bi bi-diagram-3 text-info me-2" aria-hidden="true"></i>Zone Department</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= in_array($currentPage, ['five-million-ethiopian-coders.php', 'mesob.php', 'digital-id.php'], true) ? 'active' : '' ?>" href="#" id="initiativesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Initiatives
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="initiativesDropdown">
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>five-million-ethiopian-coders.php"><i class="bi bi-code-slash text-primary me-2" aria-hidden="true"></i>5 Million Ethiopian Coders</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>mesob.php"><i class="bi bi-grid-3x3-gap text-info me-2" aria-hidden="true"></i>Mesob</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>digital-id.php"><i class="bi bi-person-vcard text-success me-2" aria-hidden="true"></i>Digital ID</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= in_array($currentPage, ['research.php', 'projects.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>research.php" id="researchDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Research
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="researchDropdown">
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>research.php?tab=overview"><i class="bi bi-journal-text text-primary me-2" aria-hidden="true"></i>Research Development Overview</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>research.php?tab=innovation"><i class="bi bi-lightbulb text-warning me-2" aria-hidden="true"></i>Innovation development</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>research.php?tab=collaboration"><i class="bi bi-journal-richtext text-info me-2" aria-hidden="true"></i>Research Development</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>research.php?tab=governance"><i class="bi bi-graph-up-arrow text-success me-2" aria-hidden="true"></i>Technology Development and Transfer</a></li>
                        <li><a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>projects.php"><i class="bi bi-kanban text-primary me-2" aria-hidden="true"></i>Projects and Achievements</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= ($currentPage === 'directorates.php') ? 'active' : '' ?>" href="#" id="dirDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Directorates
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0 rounded-3 mt-2" aria-labelledby="dirDropdown">
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>directorates.php?unit=software-development">
                                <i class="bi bi-code-slash text-primary me-2 fs-6"></i> Software &amp; Web Development
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>directorates.php?unit=ict-infrastructure">
                                <i class="bi bi-diagram-3 text-info me-2 fs-6"></i> ICT Infrastructure Development
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>directorates.php?unit=innovation-support">
                                <i class="bi bi-lightbulb text-warning me-2 fs-6"></i> Innovation Support &amp; Capacity Building
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold <?= in_array($currentPage, ['latest.php', 'news.php', 'vacancies.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>latest.php" id="latestDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Latest
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2" aria-labelledby="latestDropdown">
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>latest.php?tab=news">
                                <i class="bi bi-newspaper text-primary me-2 fs-6"></i> News
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>latest.php?tab=gallery">
                                <i class="bi bi-images text-info me-2 fs-6"></i> Gallery
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>latest.php?tab=announcement">
                                <i class="bi bi-megaphone text-warning me-2 fs-6"></i> Announcement
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center" href="<?= BASE_URL ?>vacancies.php">
                                <i class="bi bi-briefcase text-success me-2 fs-6"></i> Vacancy
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= ($currentPage === 'contact.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>contact.php">Contact Us</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

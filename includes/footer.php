<?php
/**
 * Public Footer Component
 * Styled after the Federal Democratic Republic of Ethiopia
 * Ministry of Innovation and Technology (MInT) Portal (http://www.mint.gov.et/home1)
 * karat zurya woreda inovation technology off
 */

$profile = getOrgProfile();
?>
<div style="height: 6px; background: linear-gradient(to right, #123f73 33.33%, #f79433 33.33%, #f79433 66.66%, #167a9d 66.66%);"></div>

<footer class="footer text-white pt-5 pb-4" style="background: linear-gradient(135deg, #0a1f44 0%, #123f73 58%, #167a9d 100%); background-image: linear-gradient(135deg, rgba(10,31,68,0.98) 0%, rgba(18,63,115,0.96) 58%, rgba(22,122,157,0.94) 100%), radial-gradient(rgba(255,255,255,0.09) 1px, transparent 1px); background-size: auto, 24px 24px;">
    <div class="container-fluid px-3 px-md-5">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-4 col-12 footer-brand">
                <h6 class="fw-bold mb-1 text-white" style="font-size: 1.05rem;" translate="no" lang="en">Konso Zone Innovation Technology Office</h6>
                <div class="text-warning mb-3" translate="no" lang="en">Konso Zone, South Ethiopia Regional State</div>
                <div class="footer-brand-note d-flex align-items-center gap-3">
                    <img src="<?= BASE_URL ?>assets/img/logo.png" alt="Konso Zone Innovation Technology Office logo" width="96" height="72" class="bg-white rounded-4 p-2 shadow-sm object-fit-contain flex-shrink-0">
                    <p class="text-light-50 mb-0">
                        The government changed the former Science and information Technology to the Konso Zone Innovation and Technology Office in 2019.
                    </p>
                </div>
            </div>

            <div class="col-lg-2 col-md-4 col-12 footer-column">
                <h6 class="text-uppercase fw-bold mb-3 small" style="color: #f79433;">Focus Areas</h6>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><a class="text-light-50 text-decoration-none hover-link" href="<?= BASE_URL ?>research.php">Research</a></li>
                    <li class="mb-2"><a class="text-light-50 text-decoration-none hover-link" href="<?= BASE_URL ?>research.php?tab=innovation">Innovation</a></li>
                    <li><a class="text-light-50 text-decoration-none hover-link" href="<?= BASE_URL ?>directorates.php?unit=software-development">Digitalization</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-4 col-12 footer-column">
                <h6 class="text-uppercase fw-bold mb-3 small" style="color: #f79433;">Contact</h6>
                <ul class="list-unstyled text-light-50 mb-0">
                    <?php if ($officePhone !== ''): ?>
                        <li class="mb-2">Tell: <a href="tel:<?= htmlspecialchars($officePhoneLink, ENT_QUOTES, 'UTF-8') ?>" class="text-white text-decoration-none fw-bold hover-link"><?= htmlspecialchars($officePhone, ENT_QUOTES, 'UTF-8') ?></a></li>
                    <?php endif; ?>
                    <li>Website: <a href="<?= htmlspecialchars(OFFICE_WEBSITE_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-warning text-decoration-none hover-link">konsozoneint.gov.et</a></li>
                    <?php if ($officeEmail !== ''): ?>
                        <li class="mb-2 footer-contact-email">Email: <a href="mailto:<?= htmlspecialchars($officeEmail, ENT_QUOTES, 'UTF-8') ?>" class="text-info text-decoration-none hover-link"><?= htmlspecialchars($officeEmail, ENT_QUOTES, 'UTF-8') ?></a></li>
                    <?php endif; ?>
                    <li>Konso Zone, South Ethiopia Regional State</li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-4 col-12 footer-column">
                <h6 class="text-uppercase fw-bold mb-3 small" style="color: #f79433;">Connect to KZInT</h6>
                <div class="d-flex align-items-center gap-3">
                    <a href="<?= htmlspecialchars(OFFICE_FACEBOOK_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="d-inline-flex align-items-center justify-content-center rounded-circle text-decoration-none" style="width: 40px; height: 40px; background: #d7e2e8; color: #082d54;" aria-label="Connect on Facebook">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="<?= htmlspecialchars(OFFICE_TELEGRAM_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="d-inline-flex align-items-center justify-content-center rounded-circle text-decoration-none" style="width: 40px; height: 40px; background: #d7e2e8; color: #082d54;" aria-label="Connect on Telegram">
                        <i class="bi bi-telegram"></i>
                    </a>
                    <a href="https://wa.me/251111265737" target="_blank" rel="noopener" class="d-inline-flex align-items-center justify-content-center rounded-circle text-decoration-none" style="width: 40px; height: 40px; background: #d7e2e8; color: #082d54;" aria-label="Connect on WhatsApp">
                        <i class="bi bi-whatsapp"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="pt-3 text-center small text-light-50">
            &copy; <?= date('Y') ?> <span class="text-white fw-semibold" translate="no" lang="en">Konso Zone Innovation Technology Office</span>
            <div class="mt-2" translate="no" lang="en">Designed and developed by the Konso Zone Innovation Technology Office portal team</div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JavaScript -->
<script src="<?= BASE_URL ?>assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>

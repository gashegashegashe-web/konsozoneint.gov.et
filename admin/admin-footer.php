<?php
if (!defined('APP_NAME_EN')) {
    http_response_code(404);
    exit;
}
if (!empty($adminWorkspaceOpen)) {
    echo '</div></div>';
    $adminWorkspaceOpen = false;
}
?>
<footer class="admin-site-footer no-print<?= ($adminFooterVariant ?? '') === 'login' ? ' admin-site-footer--login' : '' ?>" aria-label="Administration footer">
    <div class="admin-site-footer__meta">
        <p class="admin-site-footer__copyright">
            <i class="bi bi-lightbulb-fill admin-site-footer__icon" aria-hidden="true"></i>
            &copy; <?= date('Y') ?> <?= htmlspecialchars(APP_NAME_EN, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p class="admin-site-footer__credit">
            Konso Zone Innovation Technology Office portal administration
        </p>
        <p class="admin-site-footer__public-link">
            <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                Visit Public Website
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
            </a>
        </p>
    </div>
</footer>

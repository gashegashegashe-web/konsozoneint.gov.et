<?php
/**
 * Shared layout for individual digital initiative pages.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';

$db = getDB();
$pageTitle = $initiative['title'];
$initiativeRequestValues = ['full_name' => '', 'phone' => '', 'email' => '', 'message' => ''];
$initiativeRequestError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    if (($_POST['action'] ?? '') === 'submit_initiative_request') {
        foreach ($initiativeRequestValues as $field => $default) {
            $postedValue = $_POST[$field] ?? $default;
            $initiativeRequestValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
        }

        $fullName = $initiativeRequestValues['full_name'];
        $phone = $initiativeRequestValues['phone'];
        $email = $initiativeRequestValues['email'];
        $message = $initiativeRequestValues['message'];
        $valid = $fullName !== ''
            && mb_strlen($fullName) <= 150
            && $phone !== ''
            && mb_strlen($phone) <= 50
            && ($email === '' || (filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 120))
            && $message !== ''
            && mb_strlen($message) <= 10000;

        if (!$valid) {
            $initiativeRequestError = 'Enter your name, phone number, and a request of up to 10,000 characters. If you provide an email, it must be valid.';
        } else {
            try {
                $requestStatement = $db->prepare(
                    'INSERT INTO initiative_help_requests
                        (initiative_slug, initiative_title, full_name, phone, email, message)
                     VALUES (:slug, :title, :full_name, :phone, :email, :message)'
                );
                $requestStatement->execute([
                    ':slug' => $initiative['slug'],
                    ':title' => $initiative['title'],
                    ':full_name' => $fullName,
                    ':phone' => $phone,
                    ':email' => $email !== '' ? $email : null,
                    ':message' => $message,
                ]);
                $_SESSION['initiative_help_request_success'] = true;
                header('Location: ' . BASE_URL . basename($_SERVER['SCRIPT_NAME']) . '#initiative-request');
                exit;
            } catch (PDOException $exception) {
                error_log('Initiative help request failed: ' . $exception->getMessage());
                $initiativeRequestError = 'Your request could not be saved. Please try again later.';
            }
        }
    }
}

$initiativeRequestSuccess = !empty($_SESSION['initiative_help_request_success']);
unset($_SESSION['initiative_help_request_success']);

require __DIR__ . '/header.php';
require __DIR__ . '/navbar.php';
?>

<section class="initiative-page-hero">
    <img
        class="initiative-page-hero-image"
        src="<?= htmlspecialchars(BASE_URL . 'images/intiative/' . rawurlencode($initiative['hero_image']), ENT_QUOTES, 'UTF-8') ?>"
        alt="<?= htmlspecialchars($initiative['hero_image_alt'], ENT_QUOTES, 'UTF-8') ?>"
    >
    <div class="initiative-page-hero-shade" aria-hidden="true"></div>
    <div class="container py-4 initiative-page-hero-content">
        <h1 class="display-6 fw-bold mb-2"><?= htmlspecialchars($initiative['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="initiative-page-hero-description mb-0"><?= htmlspecialchars($initiative['hero_description'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 mt-3">
            <button class="btn btn-warning fw-bold" type="button" data-bs-toggle="modal" data-bs-target="#initiativeRequestModal">
                <i class="bi bi-life-preserver me-1" aria-hidden="true"></i> Request Help
            </button>
            <div class="bg-white text-dark rounded-3 px-3 py-2 d-inline-flex align-items-center justify-content-center gap-2" aria-label="People visited the site">
                <?php if ($siteVisitorCount !== null): ?>
                    <span class="fs-4 fw-bold text-primary"><?= number_format($siteVisitorCount) ?></span>
                    <span class="small fw-semibold">People visited the site</span>
                <?php else: ?>
                    <span class="small fw-semibold">Visitor count unavailable</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<main class="container-fluid initiative-page-main py-5 px-3 px-md-4 px-xl-5">
    <article class="initiative-page-content mx-auto">
        <h2 class="h4 fw-bold text-navy"><?= htmlspecialchars($initiative['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php foreach ($initiative['description'] as $paragraph): ?>
            <p class="text-muted"><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>

        <h3 class="h5 fw-bold text-navy mt-4">How to access and use it</h3>
        <?php foreach ($initiative['how_to'] as $paragraph): ?>
            <p class="text-muted"><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>

        <p class="small text-muted mb-2 mt-4">Use the official platform for current instructions, availability, requirements, and support.</p>
        <p class="mb-0">
            <a class="fw-bold" href="<?= htmlspecialchars($initiative['official_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                <?= htmlspecialchars($initiative['official_label'], ENT_QUOTES, 'UTF-8') ?>
                <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
            </a>
        </p>

        <section class="mt-5" aria-labelledby="initiative-gallery-title">
            <h3 class="h5 fw-bold text-navy mb-3" id="initiative-gallery-title">Initiative in pictures</h3>
            <div class="row g-3 justify-content-center">
                <?php foreach ($initiative['images'] as $image): ?>
                    <div class="<?= !empty($initiative['gallery_single_row']) ? 'col-6 col-md-3' : 'col-12 col-sm-6 col-lg-4' ?>">
                        <img
                            class="initiative-gallery-image rounded-3"
                            src="<?= htmlspecialchars(BASE_URL . 'images/intiative/' . rawurlencode($image['file']), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($image['alt'], ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                        >
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </article>
</main>

<?php if ($initiativeRequestSuccess): ?>
    <div class="container mt-3">
        <div class="alert alert-success" role="status">Your help request has been registered. The Office will contact you using the details provided.</div>
    </div>
<?php endif; ?>

<div class="modal fade" id="initiativeRequestModal" tabindex="-1" aria-labelledby="initiative-request-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content border-0 shadow rounded-4" method="post">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="modal-title h5 fw-bold text-navy" id="initiative-request-title">Request help</h2>
                    <p class="text-muted small mb-0"><?= htmlspecialchars($initiative['title'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($initiativeRequestError): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($initiativeRequestError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <input type="hidden" name="action" value="submit_initiative_request">
                <?= getCSRFInput() ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="initiative-request-name">Full name *</label>
                    <input class="form-control" id="initiative-request-name" name="full_name" type="text" maxlength="150" value="<?= htmlspecialchars($initiativeRequestValues['full_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="initiative-request-phone">Phone number *</label>
                    <input class="form-control" id="initiative-request-phone" name="phone" type="tel" maxlength="50" value="<?= htmlspecialchars($initiativeRequestValues['phone'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="initiative-request-email">Email address (optional)</label>
                    <input class="form-control" id="initiative-request-email" name="email" type="email" maxlength="120" value="<?= htmlspecialchars($initiativeRequestValues['email'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div>
                    <label class="form-label small fw-bold" for="initiative-request-message">What help do you need? *</label>
                    <textarea class="form-control" id="initiative-request-message" name="message" rows="4" maxlength="10000" required><?= htmlspecialchars($initiativeRequestValues['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary fw-bold" type="submit">Submit Request</button>
            </div>
        </form>
    </div>
</div>
<?php if ($initiativeRequestError): ?>
<script>
window.addEventListener('load', function () {
    var requestModal = document.getElementById('initiativeRequestModal');
    if (requestModal && window.bootstrap) {
        window.bootstrap.Modal.getOrCreateInstance(requestModal).show();
    }
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>

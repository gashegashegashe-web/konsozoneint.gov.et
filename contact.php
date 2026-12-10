<?php
/**
 * PAGE 9: CONTACT US
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Contact Us";
$db = getDB();
$profile = getOrgProfile();

$contactSuccess = false;
$contactError = null;
$contactValues = [
    'sender_name' => '',
    'sender_email' => '',
    'sender_phone' => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message') {
    verifyCSRFOrDie();

    foreach ($contactValues as $field => $default) {
        $postedValue = $_POST[$field] ?? $default;
        $contactValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }

    $senderName = $contactValues['sender_name'];
    $senderEmail = filter_var($contactValues['sender_email'], FILTER_VALIDATE_EMAIL);
    $senderPhone = $contactValues['sender_phone'];
    $subject = $contactValues['subject'];
    $message = $contactValues['message'];
    $valid = $senderName !== ''
        && $senderEmail !== false
        && $subject !== ''
        && $message !== ''
        && mb_strlen($senderName) <= 150
        && mb_strlen($senderEmail) <= 120
        && mb_strlen($senderPhone) <= 50
        && mb_strlen($subject) <= 200
        && mb_strlen($message) <= 10000;

    if (!$valid) {
        $contactError = 'Complete the required fields with a valid email address. Name, email, phone, subject, and message must be within their allowed lengths.';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO contact_messages (sender_name, sender_email, sender_phone, subject, message, ip_address)
                VALUES (:name, :email, :phone, :subj, :msg, :ip)
            ");
            $stmt->execute([
                ':name' => $senderName,
                ':email' => $senderEmail,
                ':phone' => $senderPhone,
                ':subj' => $subject,
                ':msg' => $message,
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
            $contactSuccess = true;
            logAudit('Contact Message Received', 'contact_messages', (int)$db->lastInsertId(), "Message from $senderName ($senderEmail)");
        } catch (Exception $e) {
            error_log("Contact message failed: " . $e->getMessage());
            $contactError = "We could not save your message. Please contact us directly by phone.";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Banner -->
<section class="bg-navy text-white contact-page-banner">
    <span class="contact-hero-orb contact-hero-orb-one" aria-hidden="true"></span>
    <span class="contact-hero-orb contact-hero-orb-two" aria-hidden="true"></span>
    <div class="container py-3">
        <div class="contact-hero-content">
            <h1 class="fw-bold mb-2">Contact Us</h1>
            <p class="text-light-50 mb-0">Get in touch with our leadership, technical desk, or kebele digital support team.</p>
            <div class="contact-hero-actions">
                <a class="contact-hero-action contact-hero-action-primary" href="#contact-details">
                    <i class="bi bi-telephone" aria-hidden="true"></i> Office details
                </a>
                <a class="contact-hero-action contact-hero-action-secondary" href="#contact-form">
                    <i class="bi bi-send" aria-hidden="true"></i> Send a message
                </a>
            </div>
        </div>
    </div>
    <span class="contact-hero-glow" aria-hidden="true"></span>
</section>

<main class="container py-5 contact-page-content">
    <div class="row gx-4 gy-5 justify-content-center align-items-stretch">
        <!-- Contact Information & Office Details -->
        <div class="col-lg-5">
            <div class="card contact-info-card border-0 shadow-sm rounded-4 p-4 bg-white mb-4" id="contact-details">
                <h2 class="h4 fw-bold text-navy mb-3 text-center">Office Information</h2>
                
                <ul class="list-unstyled mb-4">
                    <li class="d-flex mb-3">
                        <div class="icon-box-lg bg-primary text-white rounded-circle me-3 flex-shrink-0">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Office Address</strong>
                            <span class="text-muted small"><?= htmlspecialchars($profile['address'] ?? 'Karat Town, Konso Zone, South Ethiopia Regional State') ?></span>
                        </div>
                    </li>
                    <li class="d-flex mb-3">
                        <div class="icon-box-lg bg-success text-white rounded-circle me-3 flex-shrink-0">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Telephone</strong>
                            <span class="text-muted small"><?= htmlspecialchars($profile['phone_primary'] ?? '+251998596248') ?></span>
                        </div>
                    </li>
                    <li class="d-flex mb-3">
                        <div class="icon-box-lg bg-info text-white rounded-circle me-3 flex-shrink-0">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Official Email</strong>
                            <span class="text-muted small"><?= htmlspecialchars($profile['email_official'] ?? 'konsozoneinnovationtechnology@gmail.com') ?></span>
                        </div>
                    </li>
                    <li class="d-flex">
                        <div class="icon-box-lg bg-warning text-dark rounded-circle me-3 flex-shrink-0">
                            <i class="bi bi-clock-fill"></i>
                        </div>
                        <div>
                            <strong class="d-block text-dark">Office Working Hours</strong>
                            <span class="text-muted small"><?= htmlspecialchars($profile['working_hours'] ?? 'Monday – Thursday: 8:30 AM – 5:30 PM, Friday: 8:30 AM – 11:30 AM and 1:30 PM – 5:30 PM') ?></span>
                        </div>
                    </li>
                </ul>

                <h3 class="h6 fw-bold text-navy mb-2 text-center">Connect on Social Media</h3>
                <div class="d-flex justify-content-center gap-2">
                    <a href="<?= htmlspecialchars(OFFICE_FACEBOOK_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="contact-social-link btn btn-outline-primary rounded-circle" title="Facebook" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="<?= htmlspecialchars(OFFICE_TELEGRAM_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="contact-social-link btn btn-outline-info rounded-circle" title="Telegram" aria-label="Telegram"><i class="bi bi-telegram"></i></a>
                </div>
            </div>
        </div>

        <!-- Contact Message Form -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white" id="contact-form">
                <h2 class="h3 fw-bold text-navy mb-2 text-center">Send an Official Message</h2>
                <p class="text-muted small mb-4 text-center">Please submit your inquiry or collaboration proposal below. Our communication desk will review and route to the appropriate department.</p>

                <?php if ($contactSuccess): ?>
                    <div class="alert alert-success p-4 rounded-3 text-center">
                        <i class="bi bi-check-circle-fill fs-1 text-success d-block mb-2"></i>
                        <h5 class="fw-bold">Message Sent Successfully!</h5>
                        <p class="small text-muted mb-0">Thank you for reaching out. Your message has been saved for office administration to review.</p>
                    </div>
                <?php else: ?>
                    <?php if ($contactError): ?>
                        <div class="alert alert-danger small mb-3"><?= htmlspecialchars($contactError) ?></div>
                    <?php endif; ?>

                    <form action="contact.php" method="POST" class="needs-validation" novalidate>
                        <?= getCSRFInput() ?>
                        <input type="hidden" name="action" value="send_message">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="senderName" class="form-label small fw-bold">Your Name *</label>
                                <input type="text" id="senderName" name="sender_name" class="form-control" maxlength="150" value="<?= htmlspecialchars($contactValues['sender_name'], ENT_QUOTES, 'UTF-8') ?>" required placeholder="Ato / W/ro / Dr. ...">
                            </div>
                            <div class="col-md-6">
                                <label for="senderEmail" class="form-label small fw-bold">Email Address *</label>
                                <input type="email" id="senderEmail" name="sender_email" class="form-control" maxlength="120" value="<?= htmlspecialchars($contactValues['sender_email'], ENT_QUOTES, 'UTF-8') ?>" required placeholder="name@domain.com">
                            </div>
                            <div class="col-md-6">
                                <label for="senderPhone" class="form-label small fw-bold">Phone Number</label>
                                <input type="text" id="senderPhone" name="sender_phone" class="form-control" maxlength="50" value="<?= htmlspecialchars($contactValues['sender_phone'], ENT_QUOTES, 'UTF-8') ?>" placeholder="+251 9...">
                            </div>
                            <div class="col-md-6">
                                <label for="contactSubject" class="form-label small fw-bold">Subject *</label>
                                <input type="text" id="contactSubject" name="subject" class="form-control" maxlength="200" value="<?= htmlspecialchars($contactValues['subject'], ENT_QUOTES, 'UTF-8') ?>" required placeholder="Subject of inquiry...">
                            </div>
                            <div class="col-12">
                                <label for="contactMessage" class="form-label small fw-bold">Message Content *</label>
                                <textarea id="contactMessage" name="message" class="form-control" rows="5" maxlength="10000" required placeholder="Write your inquiry or proposal in detail..."><?= htmlspecialchars($contactValues['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold w-100 shadow">
                                    Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Service Request Submission & Status Tracking
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/service_directorates.php';

$db = getDB();
ensureExpertAccountSchema();
$pageTitle = "Request Office Support & Track Status";
$servicesList = $db->query("SELECT id, title, category_group, slug FROM services WHERE status = 'active' ORDER BY category_group, title")->fetchAll();
$serviceIdsBySlug = array_column($servicesList, 'id', 'slug');
$serviceSlugById = array_column($servicesList, 'slug', 'id');
$placementServiceSlug = 'student-apprenticeship-industrial-training';
$placementServiceId = isset($serviceIdsBySlug[$placementServiceSlug]) ? (int) $serviceIdsBySlug[$placementServiceSlug] : 0;
$rawPreselectedService = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['service_id'] ?? 0)
    : ($_GET['service_id'] ?? 0);
$preselectedService = is_scalar($rawPreselectedService) ? (int) $rawPreselectedService : 0;
$isPlacementApplication = $placementServiceId > 0 && $preselectedService === $placementServiceId;
$requestFormValues = [
    'full_name' => '',
    'institution_name' => '',
    'phone' => '',
    'email' => '',
    'woreda_kebele' => '',
    'preferred_date' => '',
    'problem_description' => '',
];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $selectedTopic = $_GET['topic'] ?? '';
    if (is_string($selectedTopic) && trim($selectedTopic) !== '') {
        $requestFormValues['problem_description'] = 'Training request topic: ' . sanitize(trim($selectedTopic));
    }
}
foreach (array_keys($requestFormValues) as $fieldName) {
    $fieldValue = $_POST[$fieldName] ?? '';
    if (is_string($fieldValue)) {
        $requestFormValues[$fieldName] = trim($fieldValue);
    }
}
$placementFieldValues = [
    'study_level' => '',
    'study_field' => '',
    'placement_duration' => '',
    'placement_motivation' => '',
];
foreach (array_keys($placementFieldValues) as $fieldName) {
    $fieldValue = $_POST[$fieldName] ?? '';
    if (is_string($fieldValue)) {
        $placementFieldValues[$fieldName] = trim($fieldValue);
    }
}

// Handle form submission
$submittedTicket = null;
$submissionError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_request') {
    verifyCSRFOrDie();

    $fullName = sanitize($requestFormValues['full_name']);
    $institution = sanitize($requestFormValues['institution_name']);
    $phone = sanitize($requestFormValues['phone']);
    $email = filter_var($requestFormValues['email'], FILTER_VALIDATE_EMAIL);
    $rawServiceId = $_POST['service_id'] ?? '';
    $serviceId = is_scalar($rawServiceId) && (string)$rawServiceId !== '' ? (int)$rawServiceId : null;
    $woredaKebele = sanitize($requestFormValues['woreda_kebele']);
    $problemDescInput = $requestFormValues['problem_description'];
    $problemDesc = sanitize($problemDescInput);
    $preferredDate = $requestFormValues['preferred_date'] !== '' ? $requestFormValues['preferred_date'] : null;
    $studyLevel = $placementFieldValues['study_level'];
    $studyField = $placementFieldValues['study_field'];
    $placementDuration = $placementFieldValues['placement_duration'];
    $placementMotivation = $placementFieldValues['placement_motivation'];
    $activeServiceIds = array_map('intval', array_column($servicesList, 'id'));
    $isPlacementApplication = $placementServiceId > 0 && $serviceId === $placementServiceId;
    $routing = getServiceRequestRouting(
        $serviceId === null ? null : ($serviceSlugById[$serviceId] ?? null)
    );
    $directorateId = $routing['directorate_id'] ?? null;

    if (empty($fullName) || empty($phone) || empty($email) || empty($problemDescInput)) {
        $submissionError = "Please fill in all required fields (Name, Phone, Email, and Problem Description).";
    } elseif ($serviceId !== null && !in_array($serviceId, $activeServiceIds, true)) {
        $submissionError = "Please select an available service from the list.";
    } elseif ($directorateId === null) {
        $submissionError = 'This service is not assigned to a directorate yet. Please contact the Office for assistance.';
    } elseif (
        $isPlacementApplication
        && (empty($institution) || empty($studyLevel) || empty($studyField) || empty($placementDuration) || empty($placementMotivation))
    ) {
        $submissionError = "Please complete all required student placement application details.";
    } else {
        $assignedExpertAccountId = findServiceRequestExpertAccountId(
            $db,
            $directorateId,
            $routing['expert_position'] ?? null
        );

        if ($isPlacementApplication) {
            $problemDesc =
                "Student apprenticeship / industrial training application\n"
                . "Study level and year: $studyLevel\n"
                . "Field or program of study: $studyField\n"
                . "Requested placement duration: $placementDuration\n"
                . "Preferred start date: " . ($preferredDate ?? 'Not specified') . "\n"
                . "Motivation and learning goals:\n$placementMotivation";
        }

        // Handle optional document upload
        $docPath = null;
        if (!empty($_FILES['supporting_document']['name'])) {
            try {
                $docPath = handleSecureUpload($_FILES['supporting_document'], 'service_requests');
            } catch (InvalidArgumentException $e) {
                $submissionError = $e->getMessage();
            } catch (RuntimeException $e) {
                error_log('Supporting document upload failed: ' . $e->getMessage());
                $submissionError = 'The supporting document could not be saved. Please try again or submit without the attachment.';
            }
        }

        if ($submissionError === null) {
            $trackingCode = generateTrackingCode();
            try {
                $stmt = $db->prepare("
                    INSERT INTO service_requests (
                        tracking_code, service_id, directorate_id, assigned_expert_account_id, full_name, institution_name,
                        phone, email, woreda_kebele, problem_description,
                        preferred_date, supporting_document_path, status, priority, submitted_ip
                    ) VALUES (
                        :tracking, :service_id, :directorate_id, :expert_account_id, :full_name, :institution,
                        :phone, :email, :woreda_kebele, :problem_desc,
                        :pref_date, :doc_path, 'Submitted', 'Normal', :ip
                    )
                ");
                $stmt->execute([
                    ':tracking' => $trackingCode,
                    ':service_id' => $serviceId,
                    ':directorate_id' => $directorateId,
                    ':expert_account_id' => $assignedExpertAccountId,
                    ':full_name' => $fullName,
                    ':institution' => $institution,
                    ':phone' => $phone,
                    ':email' => $email,
                    ':woreda_kebele' => $woredaKebele,
                    ':problem_desc' => $problemDesc,
                    ':pref_date' => $preferredDate,
                    ':doc_path' => $docPath,
                    ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                ]);

                $submittedTicket = [
                    'code' => $trackingCode,
                    'name' => $fullName,
                    'email' => $email,
                    'is_placement_application' => $isPlacementApplication,
                ];
                logAudit('Service Request Submitted', 'service_requests', (int)$db->lastInsertId(), "New request submitted with tracking code $trackingCode");
            } catch (Exception $e) {
                error_log("Request save failed: " . $e->getMessage());
                $submissionError = "An internal error occurred while submitting your request. Please try again or call our office directly.";
            }
        }
    }
}

// Handle tracking lookup
$trackingQuery = isset($_GET['track']) ? trim($_GET['track']) : '';
$trackedRecord = null;
if (!empty($trackingQuery)) {
    $stmt = $db->prepare("
        SELECT sr.*, s.title as service_title,
               COALESCE(account.full_name, e.full_name) as expert_name,
               COALESCE(account.expert_position, e.job_title) as expert_title
        FROM service_requests sr
        LEFT JOIN services s ON sr.service_id = s.id
        LEFT JOIN users account ON sr.assigned_expert_account_id = account.id
        LEFT JOIN experts e ON sr.assigned_expert_id = e.id
        WHERE sr.tracking_code = :track
        LIMIT 1
    ");
    $stmt->execute([':track' => $trackingQuery]);
    $trackedRecord = $stmt->fetch();
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="service-request-hero bg-navy py-5 text-white" aria-labelledby="service-request-hero-title">
    <span class="service-request-hero__orb service-request-hero__orb--one" aria-hidden="true"></span>
    <span class="service-request-hero__orb service-request-hero__orb--two" aria-hidden="true"></span>
    <div class="container py-3">
        <div class="service-request-hero__content">
            <h1 class="display-6 fw-bold service-request-hero__title" id="service-request-hero-title">Request Support and Track Progress</h1>
        </div>
        <p class="service-request-hero__description">Request ICT, equipment specification and evaluation, innovation and patent-pathway guidance, radiation-safety assessment coordination, capacity-building support, or a supervised student placement. Use your tracking code to follow progress.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row gx-4 gy-5">
        <!-- Track Existing Ticket -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-navy mb-2"><i class="bi bi-search text-primary me-2"></i> Track a Request</h5>
                <p class="text-muted small mb-3">Enter the tracking code shown after your request was submitted.</p>
                <form action="service_request.php" method="GET" class="mb-3">
                    <div class="input-group">
                        <label for="trackingCode" class="visually-hidden">Tracking code</label>
                        <input type="text" id="trackingCode" name="track" class="form-control" placeholder="e.g. KZIT-YYYY-AB12CD34EF56AB78" value="<?= htmlspecialchars($trackingQuery) ?>" required>
                        <button type="submit" class="btn btn-primary fw-bold">Track</button>
                    </div>
                </form>

                <?php if (!empty($trackingQuery) && !$trackedRecord): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="bi bi-exclamation-circle me-1"></i> No request found with tracking code <strong><?= htmlspecialchars($trackingQuery) ?></strong>. Please verify your reference.
                    </div>
                <?php elseif ($trackedRecord): ?>
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-primary font-monospace"><?= htmlspecialchars($trackedRecord['tracking_code']) ?></span>
                            <?php 
                                $statusBadge = 'bg-secondary';
                                if ($trackedRecord['status'] === 'Submitted') $statusBadge = 'bg-info text-dark';
                                elseif ($trackedRecord['status'] === 'Under Review') $statusBadge = 'bg-warning text-dark';
                                elseif ($trackedRecord['status'] === 'Accepted') $statusBadge = 'bg-primary';
                                elseif ($trackedRecord['status'] === 'In Progress') $statusBadge = 'bg-primary';
                                elseif ($trackedRecord['status'] === 'Completed') $statusBadge = 'bg-success';
                                elseif ($trackedRecord['status'] === 'Rejected') $statusBadge = 'bg-danger';
                            ?>
                            <span class="badge <?= $statusBadge ?> px-3 py-1"><?= htmlspecialchars($trackedRecord['status']) ?></span>
                        </div>
                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($trackedRecord['service_title'] ?? 'General Office Support') ?></h6>
                        <small class="text-muted d-block mb-2">Submitted on: <?= htmlspecialchars($trackedRecord['created_at']) ?></small>
                        <div class="small text-secondary mb-2">
                            <strong>Applicant:</strong> <?= htmlspecialchars($trackedRecord['full_name']) ?> (<?= htmlspecialchars($trackedRecord['institution_name'] ?? 'Individual') ?>)
                        </div>
                        <?php if (!empty($trackedRecord['expert_name'])): ?>
                            <div class="small text-dark bg-white p-2 rounded mb-2 border">
                                <strong>Assigned Expert:</strong> <?= htmlspecialchars($trackedRecord['expert_name']) ?> (<?= htmlspecialchars($trackedRecord['expert_title']) ?>)
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($trackedRecord['admin_feedback'])): ?>
                            <div class="small text-dark bg-info bg-opacity-10 p-2 rounded border border-info">
                                <strong>Official Feedback:</strong> <?= htmlspecialchars($trackedRecord['admin_feedback']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-light">
                <h6 class="fw-bold text-navy mb-2"><i class="bi bi-clock-history text-primary me-2"></i> Request Status Guide</h6>
                <ul class="list-unstyled small text-muted mb-0">
                    <li class="mb-2">&bull; <strong>Submitted:</strong> Request received and awaiting initial review.</li>
                    <li class="mb-2">&bull; <strong>Under Review:</strong> The request scope and available support are being assessed.</li>
                    <li class="mb-2">&bull; <strong>Accepted:</strong> The request has been accepted for follow-up and coordination.</li>
                    <li class="mb-2">&bull; <strong>In Progress:</strong> Agreed technical support or coordination is underway.</li>
                    <li class="mb-2">&bull; <strong>Completed:</strong> Follow-up is complete and the outcome has been recorded.</li>
                    <li>&bull; <strong>Rejected:</strong> The request was not accepted; check for any official feedback.</li>
                </ul>
            </div>
        </div>

        <!-- Submit New Request Form -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <?php if ($submittedTicket): ?>
                    <div class="text-center py-4">
                        <div class="icon-box-lg bg-success text-white rounded-circle mx-auto mb-3" style="width: 70px; height: 70px;">
                            <i class="bi bi-check-lg fs-1"></i>
                        </div>
                        <h3 class="fw-bold text-success mb-2"><?= $submittedTicket['is_placement_application'] ? 'Placement Application Submitted!' : 'Service Request Submitted!' ?></h3>
                        <p class="text-muted mb-3">Thank you, <strong><?= htmlspecialchars($submittedTicket['name']) ?></strong>. Your request has been assigned the tracking code:</p>
                        <div class="p-3 bg-light rounded-3 d-inline-block border border-success mb-3">
                            <span class="fs-4 font-monospace fw-bold text-primary"><?= htmlspecialchars($submittedTicket['code']) ?></span>
                        </div>
                        <p class="small text-muted mb-4">Keep this tracking code to check for updates. The office may follow up using the contact details you provided.</p>
                        <a href="service_request.php?track=<?= urlencode($submittedTicket['code']) ?>" class="btn btn-outline-primary rounded-pill px-4">
                            Check Request Status
                        </a>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <span class="section-badge" id="requestFormBadge"><?= $isPlacementApplication ? 'Student Placement' : 'New Submission' ?></span>
                        <h3 class="fw-bold text-navy" id="requestFormHeading"><?= $isPlacementApplication ? 'Apply for Student Apprenticeship or Industrial Training' : 'Submit a Service Request' ?></h3>
                        <p class="text-muted small" id="requestFormIntro" <?= $isPlacementApplication ? 'hidden' : '' ?>>Describe the support needed by your institution, community, or innovation activity. The office will review the request and follow up using your contact details.</p>
                        <div class="alert alert-info small mb-0" id="placementApplicationNotice" <?= $isPlacementApplication ? '' : 'hidden' ?>>
                            Apply for a supervised student placement. Applications are reviewed with the student and, where appropriate, their institution; placement depends on available supervision and capacity and is not guaranteed.
                        </div>
                    </div>

                    <?php if ($submissionError): ?>
                        <div class="alert alert-danger small mb-4">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($submissionError) ?>
                        </div>
                    <?php endif; ?>

                    <form action="service_request.php" method="POST" enctype="multipart/form-data" class="needs-validation" id="serviceRequestForm" novalidate>
                        <?= getCSRFInput() ?>
                        <input type="hidden" name="action" value="submit_request">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="requestFullName" class="form-label small fw-bold">Full Name *</label>
                                <input type="text" id="requestFullName" name="full_name" class="form-control" required placeholder="e.g. Tariku Haile" value="<?= htmlspecialchars($requestFormValues['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" id="institutionNameLabel" for="institutionName"><?= $isPlacementApplication ? 'School / Educational Institution *' : 'Institution / Organization' ?></label>
                                <input type="text" name="institution_name" class="form-control" id="institutionName" <?= $isPlacementApplication ? 'required' : '' ?> placeholder="<?= $isPlacementApplication ? 'e.g. Konso TVET College' : 'e.g. Konso Zone public office' ?>" value="<?= htmlspecialchars($requestFormValues['institution_name'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="requestPhone" class="form-label small fw-bold">Phone Number *</label>
                                <input type="text" id="requestPhone" name="phone" class="form-control" required placeholder="+251 9..." value="<?= htmlspecialchars($requestFormValues['phone'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="requestEmail" class="form-label small fw-bold">Email Address *</label>
                                <input type="email" id="requestEmail" name="email" class="form-control" required placeholder="contact@example.gov.et" value="<?= htmlspecialchars($requestFormValues['email'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="requestedService" class="form-label small fw-bold">Requested Service Area</label>
                                <select name="service_id" class="form-select" id="requestedService">
                                    <option value="">-- General Office Support Request --</option>
                                    <?php foreach ($servicesList as $s): ?>
                                        <option value="<?= (int)$s['id'] ?>" data-service-slug="<?= htmlspecialchars($s['slug'], ENT_QUOTES, 'UTF-8') ?>" <?= ($preselectedService == $s['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12" id="placementApplicationFields" <?= $isPlacementApplication ? '' : 'hidden' ?>>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold" for="studyLevel">Study Level and Current Year *</label>
                                        <input type="text" id="studyLevel" name="study_level" class="form-control" data-placement-required="true" <?= $isPlacementApplication ? 'required' : 'disabled' ?> value="<?= htmlspecialchars($placementFieldValues['study_level'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. TVET Level 4, Year 2">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold" for="studyField">Field / Program of Study *</label>
                                        <input type="text" id="studyField" name="study_field" class="form-control" data-placement-required="true" <?= $isPlacementApplication ? 'required' : 'disabled' ?> value="<?= htmlspecialchars($placementFieldValues['study_field'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Information Technology">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-bold" for="placementDuration">Requested Placement Duration *</label>
                                        <input type="text" id="placementDuration" name="placement_duration" class="form-control" data-placement-required="true" <?= $isPlacementApplication ? 'required' : 'disabled' ?> value="<?= htmlspecialchars($placementFieldValues['placement_duration'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 8 weeks or one semester">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="requestLocation" class="form-label small fw-bold">Woreda / Kebele Location</label>
                                <input type="text" id="requestLocation" name="woreda_kebele" class="form-control" placeholder="e.g. Karat Town or the relevant kebele" value="<?= htmlspecialchars($requestFormValues['woreda_kebele'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" id="preferredDateLabel" for="preferredDate"><?= $isPlacementApplication ? 'Preferred Placement Start Date' : 'Preferred Date of Service' ?></label>
                                <input type="date" id="preferredDate" name="preferred_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($requestFormValues['preferred_date'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold" id="supportingDocumentLabel" for="supportingDocument"><?= $isPlacementApplication ? 'CV or Student Introduction Letter (PDF, DOCX, ZIP) (Optional)' : 'Supporting Document (PDF, DOCX, ZIP) (Optional)' ?></label>
                                <input type="file" id="supportingDocument" name="supporting_document" class="form-control" accept=".pdf,.docx,.doc,.zip">
                                <div class="form-text" id="supportingDocumentHelp"><?= $isPlacementApplication ? 'Optional. Attach a CV or official student introduction letter. Maximum file size: 10 MB.' : 'Optional. Maximum file size: 10 MB.' ?></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold" id="problemDescriptionLabel" for="problemDescription"><?= $isPlacementApplication ? 'Motivation and Learning Goals *' : 'Support Needed and Relevant Details *' ?></label>
                                <textarea name="problem_description" class="form-control" id="problemDescription" rows="4" required placeholder="<?= $isPlacementApplication ? 'Explain why you are seeking this placement and what skills or learning goals you hope to pursue...' : 'Describe the support needed, the relevant issue or system, and any useful location or technical details...' ?>"><?= htmlspecialchars($requestFormValues['problem_description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold w-100 shadow" id="submitRequestButton"><?= $isPlacementApplication ? 'Submit Placement Application' : 'Submit Service Request' ?></button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>assets/js/service-request.js?v=<?= filemtime(__DIR__ . '/assets/js/service-request.js') ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

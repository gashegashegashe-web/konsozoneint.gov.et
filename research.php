<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();
$submissionControls = $db->query(
    'SELECT proposal_enabled, paper_enabled, innovation_enabled FROM rd_submission_controls WHERE id = 1'
)->fetch() ?: ['proposal_enabled' => 1, 'paper_enabled' => 1, 'innovation_enabled' => 1];
$submissionControlKeys = [
    'submit_proposal' => 'proposal_enabled',
    'submit_paper' => 'paper_enabled',
    'submit_idea' => 'innovation_enabled',
];
$pageTitle = 'Research and Development';

function researchInput(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? sanitize($value) : '';
}

function researchCategory(PDO $db, string $slug): array
{
    $statement = $db->prepare('SELECT slug, name FROM rd_categories WHERE slug = :slug LIMIT 1');
    $statement->execute([':slug' => $slug]);
    $category = $statement->fetch();
    if (!$category) {
        throw new InvalidArgumentException('Choose a valid research category.');
    }
    return $category;
}

function researchReference(string $prefix): string
{
    return $prefix . date('Y') . '-' . strtoupper(bin2hex(random_bytes(8)));
}

function researchAttachment(string $field, array $extensions): ?string
{
    $file = $_FILES[$field] ?? null;
    if ($file === null || (is_array($file) && ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE)) {
        return null;
    }
    if (!is_array($file)) {
        throw new InvalidArgumentException('The uploaded document is invalid.');
    }
    return handleSecureUpload($file, 'research', $extensions);
}

$submission = $_SESSION['research_submission'] ?? null;
unset($_SESSION['research_submission']);
$submittedRef = is_array($submission) && isset($submission['reference']) ? $submission['reference'] : null;
$submittedType = is_array($submission) && isset($submission['type']) ? $submission['type'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = researchInput('action');

    try {
        if (isset($submissionControlKeys[$action]) && empty($submissionControls[$submissionControlKeys[$action]])) {
            throw new InvalidArgumentException('This submission type is currently closed.');
        }

        if ($action === 'submit_proposal') {
            $title = researchInput('title');
            $category = researchCategory($db, researchInput('category_slug', 'agriculture-food-security'));
            $researcher = researchInput('researcher_name');
            $institution = researchInput('institution');
            $email = researchInput('email');
            $phone = researchInput('phone');
            $abstract = researchInput('abstract');
            $objectives = researchInput('objectives');
            $methodology = researchInput('methodology');
            $outcomes = researchInput('expected_outcomes');

            if ($title === '' || strlen($title) > 255 || $researcher === '' || strlen($researcher) > 150 || $institution === '' || strlen($institution) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120 || $abstract === '') {
                throw new InvalidArgumentException('Enter a title, researcher, institution, valid email address, and abstract.');
            }

            $reference = researchReference('KZ-PROP-');
            $filePath = researchAttachment('proposal_file', ['pdf']);
            $statement = $db->prepare("INSERT INTO rd_proposals (reference_code, title, category_slug, category_name, researcher_name, institution, email, phone, abstract, objectives, methodology, expected_outcomes, file_name, status) VALUES (:ref, :title, :slug, :category, :researcher, :institution, :email, :phone, :abstract, :objectives, :methodology, :outcomes, :file, 'Pending Review')");
            $statement->execute([
                ':ref' => $reference, ':title' => $title, ':slug' => $category['slug'], ':category' => $category['name'],
                ':researcher' => $researcher, ':institution' => $institution, ':email' => $email, ':phone' => $phone,
                ':abstract' => $abstract, ':objectives' => $objectives, ':methodology' => $methodology,
                ':outcomes' => $outcomes, ':file' => $filePath
            ]);
            $submittedType = 'Research Proposal';
        } elseif ($action === 'submit_paper') {
            $title = researchInput('title');
            $author = researchInput('author_name');
            $institution = researchInput('institution');
            $phone = researchInput('phone');
            $email = researchInput('email');
            $category = researchCategory($db, researchInput('category_slug', 'agriculture-food-security'));
            $abstract = researchInput('abstract');
            $objectives = researchInput('objectives');
            $methodology = researchInput('methodology');
            $expectedOutcomes = researchInput('expected_outcomes');
            $communityImpact = researchInput('community_impact');
            $keywords = researchInput('keywords');
            $date = researchInput('publication_date');
            if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new InvalidArgumentException('Enter a valid publication date.');
            }
            if ($title === '' || strlen($title) > 255 || $author === '' || strlen($author) > 150 || $institution === '' || strlen($institution) > 200 || $phone === '' || strlen($phone) > 50 || ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120)) || $abstract === '' || $keywords === '' || strlen($keywords) > 255) {
                throw new InvalidArgumentException('Enter the paper title, author, institution, contact phone, abstract, keywords, and a valid email address if provided.');
            }

            $reference = researchReference('KZ-PAPER-');
            $filePath = researchAttachment('paper_file', ['pdf']);
            $statement = $db->prepare("INSERT INTO rd_papers (reference_code, title, author_name, institution, phone, email, category_slug, category_name, abstract, objectives, methodology, expected_outcomes, community_impact, keywords, publication_date, file_name, status) VALUES (:ref, :title, :author, :institution, :phone, :email, :slug, :category, :abstract, :objectives, :methodology, :outcomes, :impact, :keywords, :publication_date, :file, 'Pending Review')");
            $statement->execute([
                ':ref' => $reference, ':title' => $title, ':author' => $author, ':institution' => $institution,
                ':phone' => $phone, ':email' => $email !== '' ? $email : null,
                ':slug' => $category['slug'], ':category' => $category['name'], ':abstract' => $abstract,
                ':objectives' => $objectives, ':methodology' => $methodology, ':outcomes' => $expectedOutcomes,
                ':impact' => $communityImpact, ':keywords' => $keywords,
                ':publication_date' => $date !== '' ? $date : null, ':file' => $filePath
            ]);
            $submittedType = 'Research Paper Manuscript';
        } elseif ($action === 'submit_idea') {
            $title = researchInput('title');
            $innovator = researchInput('innovator_name');
            $phone = researchInput('phone');
            $email = researchInput('email');
            $category = researchCategory($db, researchInput('category_slug', 'engineering-manufacturing'));
            $problem = researchInput('problem_addressed');
            $solution = researchInput('proposed_solution');
            $benefits = researchInput('expected_benefits');
            if ($title === '' || strlen($title) > 255 || $innovator === '' || strlen($innovator) > 150 || $phone === '' || strlen($phone) > 50 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) || $problem === '' || $solution === '') {
                throw new InvalidArgumentException('Enter the title, innovator name, phone, problem, and proposed solution.');
            }

            $reference = researchReference('KZ-IDEA-');
            $filePath = researchAttachment('prototype_file', ['pdf', 'png', 'jpg', 'jpeg']);
            $statement = $db->prepare("INSERT INTO rd_innovations (reference_code, title, innovator_name, phone, email, category_slug, category_name, problem_addressed, proposed_solution, expected_benefits, file_name, status) VALUES (:ref, :title, :innovator, :phone, :email, :slug, :category, :problem, :solution, :benefits, :file, 'Pending Review')");
            $statement->execute([
                ':ref' => $reference, ':title' => $title, ':innovator' => $innovator, ':phone' => $phone,
                ':email' => $email !== '' ? $email : null, ':slug' => $category['slug'], ':category' => $category['name'],
                ':problem' => $problem, ':solution' => $solution, ':benefits' => $benefits, ':file' => $filePath
            ]);
            $submittedType = 'Grassroots Innovation Idea';
        } elseif ($action === 'submit_contact') {
            $name = researchInput('full_name');
            $institution = researchInput('institution');
            $email = researchInput('email');
            $phone = researchInput('phone');
            $type = researchInput('inquiry_type', 'Academic Collaboration');
            $subject = researchInput('subject');
            $message = researchInput('message');
            $allowedTypes = ['Academic Collaboration', 'Technology Transfer', 'Funding and Grants', 'Student and Faculty Research', 'Joint Field Lab'];
            if ($name === '' || strlen($name) > 150 || $institution === '' || strlen($institution) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120 || $subject === '' || strlen($subject) > 255 || $message === '' || strlen($phone) > 50 || !in_array($type, $allowedTypes, true)) {
                throw new InvalidArgumentException('Complete the required contact fields using a valid email address.');
            }

            $reference = researchReference('KZ-INQ-');
            $statement = $db->prepare("INSERT INTO rd_contacts (reference_code, full_name, institution, email, phone, inquiry_type, subject, message, status) VALUES (:ref, :name, :institution, :email, :phone, :type, :subject, :message, 'In Discussion')");
            $statement->execute([
                ':ref' => $reference, ':name' => $name, ':institution' => $institution, ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null, ':type' => $type, ':subject' => $subject, ':message' => $message
            ]);
            $submittedType = 'Collaboration Inquiry';
        } else {
            throw new InvalidArgumentException('The requested research submission could not be identified.');
        }

        $submittedRef = $reference;
        $_SESSION['research_submission'] = ['reference' => $reference, 'type' => $submittedType];
        setFlash('success', $submittedType . ' submitted. Tracking Reference Code: ' . $reference);
        header('Location: ' . BASE_URL . 'research.php?tab=overview');
        exit;
    } catch (InvalidArgumentException $exception) {
        setFlash('danger', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log('Research submission failed: ' . $exception->getMessage());
        setFlash('danger', 'The submission could not be saved. Please try again later.');
    } catch (RuntimeException $exception) {
        error_log('Research attachment handling failed: ' . $exception->getMessage());
        setFlash('danger', 'The supporting document could not be saved. Please try again.');
    }
}

// Active subtab - Map consolidated tabs & maintain backward compatibility
$tab = $_GET['tab'] ?? 'overview';
if ($tab === 'areas' || $tab === 'projects') $tab = 'innovation';
if ($tab === 'publications') $tab = 'collaboration';
if ($tab === 'impact' || $tab === 'ethics') $tab = 'governance';
$validTabs = ['overview', 'innovation', 'collaboration', 'governance'];
if (!in_array($tab, $validTabs)) {
    $tab = 'overview';
}
// Fetch categories for submission forms
$categories = $db->query("SELECT * FROM rd_categories ORDER BY id ASC")->fetchAll();

$researchOverviewAreas = [
    ['Agriculture and Food Security', 'Explore locally relevant production, soil and water management, livestock, post-harvest practices, and resilient food systems.'],
    ['Water and Environment', 'Study water access, conservation, watershed stewardship, sanitation, waste management, and sustainable natural-resource use.'],
    ['ICT and Artificial Intelligence', 'Apply digital tools, data systems, connectivity, and responsible artificial intelligence to local services and development needs.'],
    ['Health Technology', 'Assess appropriate health technologies, digital health applications, equipment support, and solutions that strengthen access to services.'],
    ['Engineering and Manufacturing', 'Encourage practical design, fabrication, repair, local manufacturing, and adaptation of engineering solutions.'],
    ['Renewable Energy', 'Investigate renewable energy options, energy efficiency, storage, and productive uses suited to local conditions.'],
    ['Climate Innovation', 'Develop and assess approaches that help communities adapt to climate risks and use resources more sustainably.'],
    ['TVET and Skills Development', 'Connect applied research with technical skills, hands-on learning, and problem-solving capacity.'],
    ['Indigenous Knowledge', 'Document and respectfully develop local knowledge with community participation, recognition, and appropriate safeguards.'],
    ['Tourism and Cultural Heritage', 'Support heritage documentation, conservation, and responsible use of cultural and tourism resources.'],
];
$researchOverviewStages = [
    ['01', 'Identify local problems', 'Listen to communities and institutions and define clear, evidence-informed challenges.'],
    ['02', 'Prioritize research', 'Assess relevance, feasibility, potential benefit, and alignment with development priorities.'],
    ['03', 'Collaborate', 'Engage appropriate technical and community contributors and agree on responsibilities.'],
    ['04', 'Develop solutions', 'Explore research findings, innovation ideas, and technologies that may address the priority.'],
    ['05', 'Test prototypes', 'Assess prototypes or adaptations in suitable settings, learn from feedback, and refine where needed.'],
    ['06', 'Transfer technologies', 'Share findings and practical knowledge and support suitable adoption by intended users.'],
    ['07', 'Monitor results', 'Review use, lessons, and outcomes to inform improvements and future decisions.'],
];
$researchOverviewOutcomes = [
    ['Improved local technologies', 'Appropriate technologies better adapted to local needs and operating conditions.'],
    ['Increased innovation', 'A stronger environment for identifying, developing, and sharing useful ideas.'],
    ['Practical problem-solving', 'Research and innovation directed toward clear community and institutional challenges.'],
    ['Knowledge sharing', 'Lessons and technologies documented and communicated for responsible use.'],
    ['Sustainable development', 'Evidence-informed solutions that support inclusive and sustainable local development.'],
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-4<?= $tab === 'overview' ? ' research-page-overview' : '' ?>">
    <?php renderFlash(); ?>

    <?php if ($tab === 'overview'): ?>
    <style>
        .research-overview {
            --research-navy: #082f49;
            --research-teal: #087e8b;
            --research-gold: #f2b544;
            color: #233746;
        }
        .research-page-overview {
            text-align: center;
        }
        .research-overview-hero {
            position: relative;
            isolation: isolate;
            display: flex;
            min-height: 390px;
            align-items: center;
            overflow: hidden;
            padding: clamp(2rem, 5vw, 4.5rem);
            border-radius: 1.5rem;
            background-image: linear-gradient(105deg, rgba(5, 33, 56, 0.94), rgba(6, 55, 74, 0.78) 58%, rgba(5, 45, 65, 0.48)), var(--research-hero-image);
            background-position: center;
            background-size: cover;
            box-shadow: 0 1.25rem 3rem rgba(5, 38, 57, 0.2);
        }
        .research-overview-hero-content {
            max-width: 760px;
            margin: 0 auto;
            color: #fff;
            text-align: center;
        }
        .research-overview-hero h1,
        .research-overview-hero p {
            margin-right: auto;
            margin-left: auto;
        }
        .research-overview-hero-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            margin-bottom: 1rem;
            color: #ffe19a;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        .research-overview-hero h1 {
            max-width: 700px;
            margin-bottom: 1rem;
            color: #fff;
            font-size: clamp(2.15rem, 5vw, 3.65rem);
            font-weight: 800;
            letter-spacing: -0.045em;
            line-height: 1.08;
        }
        .research-overview-hero p {
            max-width: 680px;
            color: rgba(255, 255, 255, 0.9);
            font-size: clamp(1rem, 1.6vw, 1.15rem);
            line-height: 1.7;
        }
        .research-overview-hero-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        .research-overview-section {
            margin-top: clamp(2.5rem, 5vw, 4rem);
        }
        .research-overview-section-heading {
            max-width: 760px;
            margin-right: auto;
            margin-left: auto;
            margin-bottom: 1.35rem;
        }
        #research-approach .research-overview-section-heading {
            max-width: 1020px;
        }
        #research-priorities .research-overview-section-heading {
            position: relative;
            left: 50%;
            width: max-content;
            max-width: calc(100vw - 2rem);
            transform: translateX(-50%);
        }
        #research-priorities .research-overview-section-heading p {
            text-align: left;
        }
        #research-priorities .research-overview-section-heading,
        #research-approach .research-overview-section-heading {
            margin-bottom: 0.6rem;
        }
        .research-overview-section-heading .eyebrow {
            color: var(--research-teal);
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.13em;
            text-transform: uppercase;
        }
        .research-overview-section-heading h2 {
            margin: 0.35rem 0 0.5rem;
            color: var(--research-navy);
            font-size: clamp(1.55rem, 3vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -0.035em;
        }
        #research-priorities .research-overview-section-heading h2,
        #research-approach .research-overview-section-heading h2 {
            margin-bottom: 0.5rem;
        }
        .research-overview-section-heading p {
            margin: 0;
            color: #667987;
            line-height: 1.7;
            text-align: center;
        }
        .research-overview-introduction p {
            text-align: left;
        }
        .research-overview-card {
            height: 100%;
            padding: 1.35rem;
            border: 1px solid #e2ebef;
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 0.6rem 1.6rem rgba(8, 47, 73, 0.055);
            transition: transform 180ms ease, box-shadow 180ms ease, border-color 180ms ease;
        }
        .research-overview-outcomes .research-overview-card {
            background-color: #f8fafc;
        }
        .research-overview-card:hover {
            transform: translateY(-3px);
            border-color: #b7d8dd;
            box-shadow: 0 1rem 2rem rgba(8, 47, 73, 0.1);
        }
        .research-overview-icon {
            display: inline-grid;
            width: 46px;
            height: 46px;
            place-items: center;
            margin-bottom: 1rem;
            border-radius: 14px;
            background: #e8f5f5;
            color: var(--research-teal);
            font-size: 1.25rem;
        }
        .research-overview-card h3,
        .research-overview-card h4 {
            color: var(--research-navy);
            font-size: 1.05rem;
            font-weight: 800;
        }
        .research-overview-card p {
            margin-bottom: 0;
            color: #667987;
            font-size: 0.94rem;
            line-height: 1.65;
        }
        .research-overview-statement {
            padding: clamp(1.5rem, 3vw, 2.25rem);
            border-radius: 1.1rem;
            color: #233746;
        }
        .research-overview-sidebar .research-overview-statement,
        .research-overview-sidebar .research-overview-card {
            border-color: #d6e8ea;
            background: linear-gradient(135deg, #e8f5f5, #f8fafc);
            box-shadow: 0 0.6rem 1.6rem rgba(8, 47, 73, 0.055);
        }
        .research-overview-sidebar {
            display: grid;
            align-content: start;
            gap: 1rem;
        }
        .research-overview-statement .research-overview-hero-kicker {
            color: var(--research-teal);
        }
        .research-overview-statement h3 {
            color: var(--research-navy);
            font-size: 1.15rem;
            font-weight: 800;
        }
        .research-overview-statement p {
            margin: 0;
            color: #536978;
            line-height: 1.75;
        }
        @media (min-width: 992px) {
            .research-overview-sidebar article {
                max-width: 260px;
                margin-left: auto;
            }
        }
        .research-overview-text-list {
            display: grid;
            gap: 0;
            max-width: 1020px;
            margin: 0 auto;
        }
        #research-priorities .research-overview-text-list {
            max-width: 1200px;
        }
        .research-overview .research-overview-text-item {
            margin: 0;
            padding: 0.25rem 0;
            border-bottom: 1px solid #e2ebef;
            color: #667987;
            line-height: 1.7;
            text-align: left;
        }
        #research-priorities,
        #research-approach {
            margin-top: clamp(1.75rem, 3vw, 2.5rem);
        }
        .research-overview-text-item strong {
            color: var(--research-navy);
        }
        .research-overview-commitment {
            padding: clamp(1.5rem, 3vw, 2.5rem);
            border-left: 5px solid var(--research-gold);
            border-radius: 1rem;
            background: #f1f8f8;
        }
        .research-overview-commitment h2 {
            color: var(--research-navy);
            font-size: clamp(1.35rem, 2.5vw, 1.8rem);
            font-weight: 800;
        }
        .research-overview-commitment p {
            max-width: 900px;
            margin: 0;
            color: #536978;
            font-size: 1.04rem;
            line-height: 1.75;
        }
        @media (max-width: 575.98px) {
            .research-overview-hero {
                min-height: 430px;
                border-radius: 1.1rem;
            }
            .research-overview-hero-actions .btn {
                width: 100%;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .research-overview-card {
                transition: none;
            }
            .research-overview-card:hover {
                transform: none;
            }
        }
    </style>
    <header class="research-overview-hero mb-4" style="--research-hero-image: url('<?= BASE_URL ?>images/Home%20Hero/student%20aparantship%20practice.png')">
        <div class="research-overview-hero-content">
            <h1>Research and Development Overview</h1>
            <p>Local research. Practical innovation. Shared progress. We connect local challenges with evidence, appropriate technologies, and knowledge that can support sustainable development.</p>
            <div class="research-overview-hero-actions">
                <a class="btn btn-warning fw-bold text-dark rounded-3 px-4 py-2" href="#research-priorities">Explore Research Priorities <i class="bi bi-arrow-down-right ms-1" aria-hidden="true"></i></a>
                <a class="btn btn-outline-light fw-bold rounded-3 px-4 py-2" href="#research-approach">Our Approach <i class="bi bi-arrow-down-right ms-1" aria-hidden="true"></i></a>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <?php if ($submittedRef): ?>
    <div class="alert alert-success border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-check-circle-fill fs-1 text-success"></i>
            <div>
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($submittedType) ?> Successfully Filed!</h5>
                <p class="small text-muted mb-2">Your submission has been securely logged with the Konso Zone Innovation Technology Office R&D Division. Submissions are kept private until review by authorized staff.</p>
                <div class="d-inline-flex align-items-center gap-2 bg-white px-3 py-1.5 rounded-3 border">
                    <span class="small text-muted">Tracking Code:</span>
                    <strong class="font-monospace text-primary fs-6"><?= htmlspecialchars($submittedRef) ?></strong>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'overview'): ?>
    <!-- Research Submission Actions -->
    <div class="row row-cols-1 row-cols-sm-3 g-2 p-3 bg-white border rounded-4 shadow-sm mb-4" role="group" aria-label="Research submission actions">
        <?php foreach ([
            ['key' => 'proposal_enabled', 'modal' => 'proposalModal', 'label' => 'Submit Proposal', 'icon' => 'bi-file-earmark-text', 'class' => 'btn-warning text-dark'],
            ['key' => 'paper_enabled', 'modal' => 'paperModal', 'label' => 'Submit Paper', 'icon' => 'bi-journal-arrow-up', 'class' => 'btn-outline-primary'],
            ['key' => 'innovation_enabled', 'modal' => 'ideaModal', 'label' => 'Submit Innovation', 'icon' => 'bi-lightbulb', 'class' => 'btn-light text-dark'],
        ] as $submissionButton): ?>
            <?php $isSubmissionEnabled = !empty($submissionControls[$submissionButton['key']]); ?>
            <div class="col d-flex justify-content-center">
                <button
                    type="button"
                    class="btn <?= htmlspecialchars($submissionButton['class'], ENT_QUOTES, 'UTF-8') ?> btn-sm fw-bold rounded-3 px-2 py-1"
                    <?= $isSubmissionEnabled
                        ? 'data-bs-toggle="modal" data-bs-target="#' . htmlspecialchars($submissionButton['modal'], ENT_QUOTES, 'UTF-8') . '"'
                        : 'disabled aria-disabled="true" title="Submissions are currently closed"' ?>
                >
                    <i class="bi <?= htmlspecialchars($submissionButton['icon'], ENT_QUOTES, 'UTF-8') ?> me-1" aria-hidden="true"></i>
                    <?= htmlspecialchars($submissionButton['label'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!$isSubmissionEnabled): ?><span class="fw-normal">(Closed)</span><?php endif; ?>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'overview'): ?>
    <div class="research-overview">
        <section class="research-overview-section mt-0" aria-labelledby="rd-overview-title">
            <div class="row g-4 align-items-start">
                <div class="col-lg-9 research-overview-intro-column">
                    <div class="research-overview-section-heading research-overview-introduction">
                        <h2 id="rd-overview-title">Turning local questions into useful knowledge</h2>
                        <p>Research, innovation, and technology can help communities and public institutions understand challenges, test practical responses, and make informed decisions. In Konso Zone, this work should be responsive to local conditions, build on relevant knowledge, and contribute to inclusive and sustainable development.</p>
                        <p class="small mt-3"><strong>Institutional direction:</strong> The Office’s approach reflects Ethiopia’s Ministry of Innovation and Technology (MiNT) directions in research, innovation, technology development, adaptation, and transfer. Radiation protection and quality-infrastructure coordination are separate Office responsibilities described in the <a href="<?= BASE_URL ?>history.php">official mandate</a>.</p>
                    </div>
                    <section id="research-approach" class="research-overview-section" aria-labelledby="rd-approach-title">
                        <div class="research-overview-section-heading">
                            <h2 id="rd-approach-title">Implementation approach</h2>
                            <p>A practical, collaborative cycle keeps research connected to real needs and helps solutions improve through evidence and feedback.</p>
                        </div>
                        <div class="research-overview-text-list">
                            <?php foreach ($researchOverviewStages as [$number, $title, $description]): ?>
                            <p class="research-overview-text-item"><strong><?= htmlspecialchars($number, ENT_QUOTES, 'UTF-8') ?>. <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>
                <aside class="col-lg-3" aria-label="Vision and mission">
                    <div class="research-overview-sidebar">
                        <article class="research-overview-statement">
                            <span class="research-overview-hero-kicker">Our vision</span>
                            <h3>A community where knowledge drives progress</h3>
                            <p>A Konso Zone where research and innovation turn local knowledge and ideas into practical technologies and inclusive, sustainable development.</p>
                        </article>
                        <article class="research-overview-card">
                            <h3>Our mission</h3>
                            <p>To coordinate demand-driven research, strengthen innovation and local technology development, and facilitate responsible adaptation and transfer of knowledge and technologies through collaboration, testing, documentation, and learning.</p>
                        </article>
                    </div>
                </aside>
            </div>
        </section>

        <section id="research-priorities" class="research-overview-section" aria-labelledby="rd-priorities-title">
            <div class="research-overview-section-heading">
                <h2 id="rd-priorities-title">Priority research areas</h2>
                <p>These areas provide a broad framework for considering local needs and opportunities. Specific research topics should be identified and prioritized through evidence and consultation.</p>
            </div>
            <div class="research-overview-text-list">
                <?php foreach ($researchOverviewAreas as [$title, $description]): ?>
                <p class="research-overview-text-item"><strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="research-overview-section research-overview-outcomes" aria-labelledby="rd-outcomes-title">
            <div class="research-overview-section-heading">
                <h2 id="rd-outcomes-title">Expected outcomes</h2>
            </div>
            <div class="row g-3">
                <?php foreach ($researchOverviewOutcomes as [$title, $description]): ?>
                <div class="col-12 col-sm-6 col-lg">
                    <article class="research-overview-card">
                        <h3><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="research-overview-section mb-4" aria-labelledby="rd-commitment-title">
            <div class="research-overview-commitment">
                <h2 id="rd-commitment-title">Transforming local challenges into opportunities</h2>
                <p>We are committed to supporting responsible, collaborative research and innovation that values local knowledge, tests ideas carefully, shares what is learned, and helps turn Konso Zone’s challenges into opportunities for sustainable development.</p>
            </div>
        </section>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'innovation'): ?>
    <section class="my-4 px-3 px-md-4" aria-labelledby="innovation-development-title">
        <h2 id="innovation-development-title" class="fw-bold text-dark mb-3">Innovation Development</h2>
        <p class="text-muted">The Konso Zone Innovation Technology Office coordinates, promotes, and supports business-, technology-, and research-based innovation and startup ecosystem development. It works with entrepreneurs, businesses, communities, universities, TVET providers, and public institutions to build local innovation experience and help ideas progress into practical solutions and viable ventures.</p>
        <p class="text-muted">The Office prioritizes strengthening the early-stage ecosystem by connecting innovators to technical guidance, partnerships, and appropriate resources, and by addressing barriers that can cause local talent and ideas to move elsewhere. It also helps innovators find national startup designation and support services under applicable legal and regulatory frameworks, while encouraging locally developed ventures to reach wider markets.</p>
    </section>
    <?php endif; ?>

    <?php if ($tab === 'collaboration'): ?>
    <section class="my-4 px-3 px-md-4" aria-labelledby="research-development-title">
        <h2 id="research-development-title" class="fw-bold text-dark mb-3">Research Development</h2>
        <p class="text-muted">Research and development in Konso Zone focuses on identifying local priorities, strengthening collaboration, supporting practical innovation, and applying evidence to local development. The Department works with communities, higher education and research institutions, public offices, businesses, and nonprofit organizations. Where appropriate, it also supports connections with national and international research partners to share expertise and resources.</p>
        <h3 class="h4 fw-bold text-dark mt-4 mb-2">2. Objectives</h3>
        <p class="text-muted">The general objective is to cultivate a strong local culture of research that values quality, collaboration, and innovation, producing practical knowledge and solutions for community needs and the woreda’s development priorities.</p>
    </section>
    <?php endif; ?>

    <?php if ($tab === 'governance'): ?>
    <section class="my-4 px-3 px-md-4" aria-labelledby="technology-development-transfer-title">
        <h2 id="technology-development-transfer-title" class="fw-bold text-dark mb-3">Technology Development and Transfer</h2>
        <p class="text-muted">At the zonal level, the Konso Zone Innovation Technology Office advances technology development and transfer in line with the direction of the Federal Democratic Republic of Ethiopia Ministry of Innovation and Technology (MInT). Its work supports partnerships among communities, public institutions, universities, and other relevant partners to identify, adapt, and transfer appropriate technologies; nurtures indigenous knowledge, local talent, and ideas into practical innovations; and collects and manages technology-related data to inform local planning and decision-making.</p>
    </section>
    <?php endif; ?>
</div>

<!-- ========================================================
     MODALS: PUBLIC SUBMISSION FORMS (NO LOGIN REQUIRED)
     ======================================================== -->

<!-- 1. Submit Proposal Modal -->
<div class="modal fade" id="proposalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge bg-primary-subtle text-primary">Public Submission &bull; No Login Required</span>
                    <h5 class="modal-title fw-bold mt-1">Submit Research Proposal</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="research.php" method="POST" enctype="multipart/form-data" class="modal-body space-y-3">
                <input type="hidden" name="action" value="submit_proposal">
                <?= getCSRFInput() ?>
                
                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label small fw-bold">Research Title *</label>
                        <input type="text" name="title" required class="form-control" placeholder="e.g. Terracing runoff retention sensors in highland kebeles">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Research Category *</label>
                        <select name="category_slug" class="form-select">
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c['slug']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Researcher Full Name *</label>
                        <input type="text" name="researcher_name" required class="form-control" placeholder="Dr. / Eng. / Ato ...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Institution / Organization *</label>
                        <input type="text" name="institution" required class="form-control" placeholder="e.g. Arba Minch University">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Email Address *</label>
                        <input type="email" name="email" required class="form-control" placeholder="researcher@university.edu.et">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="+251 ...">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Research Abstract *</label>
                        <textarea name="abstract" required rows="3" class="form-control" placeholder="Executive summary of the proposal..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Research Objectives</label>
                        <textarea name="objectives" rows="2" class="form-control" placeholder="Primary and secondary research goals..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Methodology and Work Plan</label>
                        <textarea name="methodology" rows="2" class="form-control" placeholder="Field trials, participatory assessment, sample design..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Expected Outcomes and Community Impact</label>
                        <textarea name="expected_outcomes" rows="2" class="form-control" placeholder="Targeted yield improvements, prototypes, or policy recommendations..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Upload Proposal Document (PDF, max 10MB)</label>
                        <input type="file" name="proposal_file" accept=".pdf" class="form-control">
                    </div>
                </div>

                <div class="modal-footer border-0 pt-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Submit Proposal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Submit Paper Modal -->
<div class="modal fade" id="paperModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge bg-success-subtle text-success">Public Manuscript Deposit</span>
                    <h5 class="modal-title fw-bold mt-1">Submit Research Paper Manuscript</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="research.php" method="POST" enctype="multipart/form-data" class="modal-body space-y-3">
                <input type="hidden" name="action" value="submit_paper">
                <?= getCSRFInput() ?>

                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label small fw-bold">Paper Title *</label>
                        <input type="text" name="title" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Author Name(s) *</label>
                        <input type="text" name="author_name" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Institution *</label>
                        <input type="text" name="institution" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Contact Phone *</label>
                        <input type="tel" name="phone" required maxlength="50" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Contact Email</label>
                        <input type="email" name="email" maxlength="120" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Research Category *</label>
                        <select name="category_slug" class="form-select">
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c['slug']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Publication Date</label>
                        <input type="date" name="publication_date" value="<?= date('Y-m-d') ?>" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Research Abstract *</label>
                        <textarea name="abstract" required rows="2" class="form-control" placeholder="Summarize the research question, approach, and main findings."></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Research Objectives</label>
                        <textarea name="objectives" rows="2" class="form-control" placeholder="What are the main research goals?"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Methodology and Work Plan</label>
                        <textarea name="methodology" rows="2" class="form-control" placeholder="Describe methods, activities, and timing."></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Expected Outcomes</label>
                        <textarea name="expected_outcomes" rows="2" class="form-control" placeholder="What results or outputs do you expect?"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Community Impact</label>
                        <textarea name="community_impact" rows="2" class="form-control" placeholder="How could this research benefit local communities?"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Keywords *</label>
                        <input type="text" name="keywords" required placeholder="e.g. terracing, sorghum, drought" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Upload Paper Manuscript (PDF, max 10MB)</label>
                        <input type="file" name="paper_file" accept=".pdf" class="form-control">
                    </div>
                </div>

                <div class="modal-footer border-0 pt-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Submit Manuscript</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Submit Innovation Modal -->
<div class="modal fade" id="ideaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge bg-warning-subtle text-dark">Grassroots and Youth Innovators</span>
                    <h5 class="modal-title fw-bold mt-1">Submit Innovation or Invention Idea</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="research.php" method="POST" enctype="multipart/form-data" class="modal-body space-y-3">
                <input type="hidden" name="action" value="submit_idea">
                <?= getCSRFInput() ?>

                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label small fw-bold">Innovation Title *</label>
                        <input type="text" name="title" required class="form-control" placeholder="e.g. Handheld Terracing Stone Cutter">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Innovator Name *</label>
                        <input type="text" name="innovator_name" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Phone Number *</label>
                        <input type="tel" name="phone" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Category *</label>
                        <select name="category_slug" class="form-select">
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c['slug']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Problem Being Addressed *</label>
                        <textarea name="problem_addressed" required rows="2" class="form-control"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Proposed Solution and Working Principle *</label>
                        <textarea name="proposed_solution" required rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Expected Benefits</label>
                        <textarea name="expected_benefits" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Prototype Image or Supporting Document</label>
                        <input type="file" name="prototype_file" accept=".pdf,.png,.jpg,.jpeg" class="form-control">
                    </div>
                </div>

                <div class="modal-footer border-0 pt-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning px-4 fw-bold">Submit Innovation Idea</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. Collaboration Contact Modal -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge bg-info-subtle text-info">Institutional Linkage</span>
                    <h5 class="modal-title fw-bold mt-1">Research Collaboration Inquiry</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="research.php" method="POST" class="modal-body p-3 p-sm-4">
                <input type="hidden" name="action" value="submit_contact">
                <?= getCSRFInput() ?>

                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label for="contactFullName" class="form-label small fw-bold">Full Name *</label>
                        <input id="contactFullName" type="text" name="full_name" required class="form-control">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="contactInstitution" class="form-label small fw-bold">Institution / Organization *</label>
                        <input id="contactInstitution" type="text" name="institution" required class="form-control">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="contactEmail" class="form-label small fw-bold">Email Address *</label>
                        <input id="contactEmail" type="email" name="email" required class="form-control">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="contactPhone" class="form-label small fw-bold">Phone Number</label>
                        <input id="contactPhone" type="tel" name="phone" class="form-control">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="contactInquiryType" class="form-label small fw-bold">Type of Inquiry *</label>
                        <select id="contactInquiryType" name="inquiry_type" class="form-select">
                            <option value="Academic Collaboration">Academic Collaboration</option>
                            <option value="Technology Transfer">Technology Transfer</option>
                            <option value="Funding and Grants">Funding and Grants</option>
                            <option value="Student and Faculty Research">Student and Faculty Research</option>
                            <option value="Joint Field Lab">Joint Field Lab</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="contactSubject" class="form-label small fw-bold">Subject *</label>
                        <input id="contactSubject" type="text" name="subject" required class="form-control">
                    </div>
                    <div class="col-12">
                        <label for="contactMessage" class="form-label small fw-bold">Message *</label>
                        <textarea id="contactMessage" name="message" required rows="4" class="form-control"></textarea>
                    </div>
                </div>

                <div class="modal-footer flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 border-0 px-0 pb-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

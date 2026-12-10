<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/authentication.php';

requireRole('super_admin', 'office_admin');
$currentUser = getCurrentUser();
$db = getDB();

$statusOptions = ['Pending Review', 'Under Review', 'Approved', 'Published', 'Rejected', 'Revision Requested'];
$actions = [
    'update_proposal' => ['table' => 'rd_proposals', 'statuses' => $statusOptions],
    'update_paper' => ['table' => 'rd_papers', 'statuses' => $statusOptions],
    'update_innovation' => ['table' => 'rd_innovations', 'statuses' => $statusOptions],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'update_submission_controls') {
        $controlFields = ['proposal_enabled', 'paper_enabled', 'innovation_enabled'];
        $controlValues = [];
        foreach ($controlFields as $field) {
            $value = $_POST[$field] ?? '0';
            if (!is_string($value) || !in_array($value, ['0', '1'], true)) {
                setFlash('danger', 'Choose a valid state for each public submission button.');
                header('Location: research.php');
                exit;
            }
            $controlValues[$field] = (int) $value;
        }

        try {
            $updateControls = $db->prepare(
                'INSERT INTO rd_submission_controls
                    (id, proposal_enabled, paper_enabled, innovation_enabled, updated_by)
                 VALUES (1, :proposal, :paper, :innovation, :admin)
                 ON DUPLICATE KEY UPDATE
                    proposal_enabled = VALUES(proposal_enabled),
                    paper_enabled = VALUES(paper_enabled),
                    innovation_enabled = VALUES(innovation_enabled),
                    updated_by = VALUES(updated_by)'
            );
            $updateControls->execute([
                ':proposal' => $controlValues['proposal_enabled'],
                ':paper' => $controlValues['paper_enabled'],
                ':innovation' => $controlValues['innovation_enabled'],
                ':admin' => (int) $currentUser['id'],
            ]);
            logAudit('Updated Research Submission Controls', 'rd_submission_controls', 1);
            setFlash('success', 'Public research submission settings updated.');
        } catch (PDOException $exception) {
            error_log('Research submission controls update failed: ' . $exception->getMessage());
            setFlash('danger', 'The public submission settings could not be updated. Apply the latest database migration and try again.');
        }

        header('Location: research.php');
        exit;
    }

    $recordId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    $review = $actions[$action] ?? null;

    if ($review === null || $recordId === false || !in_array($status, $review['statuses'], true)) {
        setFlash('danger', 'The requested review update is invalid.');
        header('Location: research.php');
        exit;
    }

    try {
        $comments = is_string($_POST['internal_comments'] ?? null) ? sanitize($_POST['internal_comments']) : '';
        $db->beginTransaction();
        $exists = $db->prepare('SELECT id FROM ' . $review['table'] . ' WHERE id = :id LIMIT 1');
        $exists->execute([':id' => $recordId]);
        if (!$exists->fetchColumn()) {
            throw new InvalidArgumentException('The selected research record was not found.');
        }

        $update = $db->prepare('UPDATE ' . $review['table'] . ' SET status = :status, internal_comments = :comments WHERE id = :id');
        $update->execute([':status' => $status, ':comments' => $comments, ':id' => $recordId]);

        if ($action === 'update_paper' && $status === 'Published') {
            $paperQuery = $db->prepare('SELECT * FROM rd_papers WHERE id = :id');
            $paperQuery->execute([':id' => $recordId]);
            $paper = $paperQuery->fetch();
            $existingPublication = $db->prepare('SELECT id FROM rd_publications WHERE title = :title LIMIT 1');
            $existingPublication->execute([':title' => $paper['title']]);
            if (!$existingPublication->fetchColumn()) {
                $publication = $db->prepare("INSERT INTO rd_publications (title, authors, institution, category_slug, category_name, abstract, keywords, publication_date, doi_or_ref, status) VALUES (:title, :authors, :institution, :slug, :category, :abstract, :keywords, :publication_date, :reference, 'Published')");
                $publication->execute([
                    ':title' => $paper['title'], ':authors' => $paper['author_name'], ':institution' => $paper['institution'],
                    ':slug' => $paper['category_slug'], ':category' => $paper['category_name'], ':abstract' => $paper['abstract'],
                    ':keywords' => $paper['keywords'], ':publication_date' => $paper['publication_date'] ?: date('Y-m-d'),
                    ':reference' => researchPublicationReference($recordId)
                ]);
            }
        }
        $db->commit();
        setFlash('success', 'Research record updated.');
    } catch (InvalidArgumentException $exception) {
        if ($db->inTransaction()) $db->rollBack();
        setFlash('danger', $exception->getMessage());
    } catch (PDOException $exception) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Research review update failed: ' . $exception->getMessage());
        setFlash('danger', 'The research record could not be updated. Please try again.');
    }

    header('Location: research.php');
    exit;
}

function researchPublicationReference(int $paperId): string
{
    return 'KZ-RD-PUB-' . date('Y') . '-' . $paperId . '-' . strtoupper(bin2hex(random_bytes(3)));
}

$proposals = $db->query("SELECT * FROM rd_proposals ORDER BY id DESC")->fetchAll();
$papers = $db->query("SELECT * FROM rd_papers ORDER BY id DESC")->fetchAll();
$innovations = $db->query("SELECT * FROM rd_innovations ORDER BY id DESC")->fetchAll();
$contactCount = (int) $db->query('SELECT COUNT(*) FROM rd_contacts')->fetchColumn();
$submissionControls = $db->query(
    'SELECT proposal_enabled, paper_enabled, innovation_enabled FROM rd_submission_controls WHERE id = 1'
)->fetch() ?: ['proposal_enabled' => 1, 'paper_enabled' => 1, 'innovation_enabled' => 1];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research and Development Administration | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
        }
        .research-summary-card {
            transition: transform 160ms ease, box-shadow 160ms ease;
        }
        .research-summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.8rem 1.8rem rgba(7, 30, 61, 0.1) !important;
        }
        .research-summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .research-summary-item {
            padding: 0.5rem 1rem;
            border-right: 1px solid #e8eef3;
        }
        .research-summary-item:last-child { border-right: 0; }
        .research-layout { align-items: flex-start; }
        .research-sidebar {
            position: sticky;
            top: 1.5rem;
        }
        .research-content > [id] { scroll-margin-top: 1.5rem; }
        @media (max-width: 991.98px) {
            .research-sidebar { position: static; }
            .research-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .research-summary-item:nth-child(2) { border-right: 0; }
            .research-summary-item:nth-child(-n+2) { border-bottom: 1px solid #e8eef3; }
        }
        @media (max-width: 575.98px) {
            .research-summary-grid { grid-template-columns: 1fr; }
            .research-summary-item,
            .research-summary-item:nth-child(2) {
                padding: 0.75rem 0;
                border-right: 0;
                border-bottom: 1px solid #e8eef3;
            }
            .research-summary-item:last-child { border-bottom: 0; }
        }
    </style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php renderFlash(); ?>

    <!-- Summary Metrics -->
    <section class="card research-summary-card border-0 shadow-sm rounded-4 p-3 p-lg-4 mb-4 bg-white" aria-label="Research submission totals">
        <div class="research-summary-grid">
            <div class="research-summary-item">
                <span class="small text-muted text-uppercase fw-bold">Proposals</span>
                <div class="fs-4 fw-bold text-primary mt-1"><?= count($proposals) ?></div>
            </div>
            <div class="research-summary-item">
                <span class="small text-muted text-uppercase fw-bold">Paper Manuscripts</span>
                <div class="fs-4 fw-bold text-success mt-1"><?= count($papers) ?></div>
            </div>
            <div class="research-summary-item">
                <span class="small text-muted text-uppercase fw-bold">Grassroots Inventions</span>
                <div class="fs-4 fw-bold text-warning mt-1"><?= count($innovations) ?></div>
            </div>
            <div class="research-summary-item">
                <a class="d-block text-decoration-none" href="collaboration-inquiries.php">
                    <span class="small text-muted text-uppercase fw-bold">Collaboration Inquiries</span>
                    <div class="fs-4 fw-bold text-info mt-1"><?= $contactCount ?></div>
                </a>
            </div>
        </div>
    </section>

    <div class="row g-4 research-layout">
        <aside class="col-lg-3 research-sidebar" aria-label="Public research submission controls">
            <section class="card border-0 shadow-sm rounded-4 p-3 bg-white" id="submission-controls" aria-labelledby="submission-controls-heading">
                <h2 class="h6 fw-bold mb-1" id="submission-controls-heading">Public Submission Buttons</h2>
                <p class="small text-muted mb-3">Choose which forms are available on the public R&amp;D overview.</p>
                <form action="research.php" method="POST">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="update_submission_controls">
                    <div class="d-grid gap-2">
                        <?php foreach ([
                            'proposal_enabled' => 'Research proposals',
                            'paper_enabled' => 'Research papers',
                            'innovation_enabled' => 'Innovation ideas',
                        ] as $field => $label): ?>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>" value="1" <?= !empty($submissionControls[$field]) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold w-100 mt-3">Save Settings</button>
                </form>
            </section>
        </aside>

        <div class="col-lg-9 research-content">
    <!-- Section 1: Proposals -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white" id="proposals-section" aria-labelledby="proposals-heading">
        <h2 class="h5 fw-bold mb-3" id="proposals-heading"><i class="bi bi-file-earmark-text text-primary me-2"></i>Research Proposals Intake (<?= count($proposals) ?>)</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Title and Sector</th>
                        <th>Researcher and Institution</th>
                        <th>Status</th>
                        <th>Internal Comments</th>
                        <th class="text-end">Update</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($proposals)): ?>
                    <tr><td colspan="6" class="text-center py-3 text-muted">No proposals submitted yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($proposals as $prop): ?>
                    <tr>
                        <td class="font-monospace fw-bold">
                            <form id="proposal-review-<?= (int)$prop['id'] ?>" action="research.php" method="POST">
                                <input type="hidden" name="action" value="update_proposal">
                                <input type="hidden" name="id" value="<?= (int)$prop['id'] ?>">
                                <?= getCSRFInput() ?>
                            </form>
                            <?= htmlspecialchars($prop['reference_code']) ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($prop['title']) ?></strong>
                            <div class="text-muted small"><?= htmlspecialchars($prop['category_name']) ?></div>
                            <?php if (!empty($prop['file_name'])): ?><a class="small" href="<?= BASE_URL ?>admin/research-file.php?type=proposal&amp;id=<?= (int)$prop['id'] ?>">Download attachment</a><?php endif; ?>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($prop['researcher_name']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($prop['institution']) ?></div>
                            <div class="small">
                                <a href="mailto:<?= htmlspecialchars($prop['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($prop['email'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php $proposalDialNumber = preg_replace('/[^0-9+]/', '', (string) $prop['phone']); ?>
                                <?php if ($proposalDialNumber !== ''): ?>
                                    &bull; <a href="tel:<?= htmlspecialchars($proposalDialNumber, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($prop['phone'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                            <td>
                                <select form="proposal-review-<?= (int)$prop['id'] ?>" name="status" class="form-select form-select-sm">
                                    <?php foreach (['Pending Review', 'Under Review', 'Approved', 'Published', 'Rejected', 'Revision Requested'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $prop['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input form="proposal-review-<?= (int)$prop['id'] ?>" type="text" name="internal_comments" value="<?= htmlspecialchars($prop['internal_comments'] ?? '') ?>" class="form-control form-control-sm" placeholder="Reviewer notes...">
                            </td>
                            <td class="text-end">
                                <button form="proposal-review-<?= (int)$prop['id'] ?>" type="submit" class="btn btn-primary btn-sm">Save</button>
                            </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 2: Research Papers -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white" id="papers-section" aria-labelledby="papers-heading">
        <h2 class="h5 fw-bold mb-3" id="papers-heading"><i class="bi bi-journal-arrow-up text-success me-2"></i>Research Paper Manuscripts (<?= count($papers) ?>)</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Manuscript Title</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Internal Comments</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($papers)): ?>
                    <tr><td colspan="6" class="text-center py-3 text-muted">No manuscripts submitted yet.</td></tr>
                    <?php else: ?>
                    <?php foreach ($papers as $paper): ?>
                    <tr>
                        <td class="font-monospace fw-bold">
                            <form id="paper-review-<?= (int)$paper['id'] ?>" action="research.php" method="POST">
                                <input type="hidden" name="action" value="update_paper">
                                <input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
                                <?= getCSRFInput() ?>
                            </form>
                            <?= htmlspecialchars($paper['reference_code']) ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($paper['title']) ?></strong>
                            <div class="text-muted small"><?= htmlspecialchars($paper['category_name']) ?> &bull; <?= htmlspecialchars($paper['keywords']) ?></div>
                            <details class="small mt-2">
                                <summary class="text-primary fw-semibold">View research sections</summary>
                                <div class="pt-2">
                                    <?php foreach ([
                                        'Research Abstract' => $paper['abstract'],
                                        'Research Objectives' => $paper['objectives'],
                                        'Methodology and Work Plan' => $paper['methodology'],
                                        'Expected Outcomes' => $paper['expected_outcomes'],
                                        'Community Impact' => $paper['community_impact'],
                                    ] as $sectionLabel => $sectionContent): ?>
                                        <?php if (trim((string) $sectionContent) !== ''): ?>
                                            <p class="mb-2"><strong><?= htmlspecialchars($sectionLabel, ENT_QUOTES, 'UTF-8') ?>:</strong><br><?= nl2br(htmlspecialchars((string) $sectionContent, ENT_QUOTES, 'UTF-8')) ?></p>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                            <?php if (!empty($paper['file_name'])): ?><a class="small" href="<?= BASE_URL ?>admin/research-file.php?type=paper&amp;id=<?= (int)$paper['id'] ?>">Download attachment</a><?php endif; ?>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($paper['author_name']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($paper['institution']) ?></div>
                            <?php $paperDialNumber = preg_replace('/[^0-9+]/', '', (string) ($paper['phone'] ?? '')); ?>
                            <?php if ($paperDialNumber !== ''): ?>
                                <div class="small"><a href="tel:<?= htmlspecialchars($paperDialNumber, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($paper['phone'], ENT_QUOTES, 'UTF-8') ?></a></div>
                            <?php endif; ?>
                            <?php if (!empty($paper['email'])): ?>
                                <div class="small"><a href="mailto:<?= htmlspecialchars($paper['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($paper['email'], ENT_QUOTES, 'UTF-8') ?></a></div>
                            <?php endif; ?>
                        </td>
                            <td>
                                <select form="paper-review-<?= (int)$paper['id'] ?>" name="status" class="form-select form-select-sm">
                                    <?php foreach (['Pending Review', 'Under Review', 'Approved', 'Published', 'Rejected', 'Revision Requested'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $paper['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input form="paper-review-<?= (int)$paper['id'] ?>" type="text" name="internal_comments" value="<?= htmlspecialchars($paper['internal_comments'] ?? '') ?>" class="form-control form-control-sm" placeholder="Reviewer notes...">
                            </td>
                            <td class="text-end">
                                <button form="paper-review-<?= (int)$paper['id'] ?>" type="submit" class="btn btn-success btn-sm">Update &amp; Publish</button>
                            </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white" id="innovations-section" aria-labelledby="innovations-heading">
        <h2 class="h5 fw-bold mb-3" id="innovations-heading"><i class="bi bi-lightbulb text-warning me-2"></i>Grassroots Innovation Submissions (<?= count($innovations) ?>)</h2>
        <?php if (!$innovations): ?>
            <p class="text-muted small mb-0">No innovation ideas submitted yet.</p>
        <?php endif; ?>
        <?php foreach ($innovations as $innovation): ?>
            <form action="research.php" method="POST" class="row g-2 align-items-center border-bottom py-3">
                <input type="hidden" name="action" value="update_innovation">
                <input type="hidden" name="id" value="<?= (int)$innovation['id'] ?>">
                <?= getCSRFInput() ?>
                <div class="col-12">
                    <strong><?= htmlspecialchars($innovation['title']) ?></strong>
                    <div class="small text-muted"><?= htmlspecialchars($innovation['reference_code']) ?> &bull; <?= htmlspecialchars($innovation['category_name']) ?></div>
                    <div class="small"><?= htmlspecialchars($innovation['innovator_name']) ?></div>
                    <?php $innovationDialNumber = preg_replace('/[^0-9+]/', '', (string) $innovation['phone']); ?>
                    <?php if ($innovationDialNumber !== ''): ?>
                        <div class="small"><a href="tel:<?= htmlspecialchars($innovationDialNumber, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($innovation['phone'], ENT_QUOTES, 'UTF-8') ?></a></div>
                    <?php endif; ?>
                    <?php if (!empty($innovation['email'])): ?>
                        <div class="small"><a href="mailto:<?= htmlspecialchars($innovation['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($innovation['email'], ENT_QUOTES, 'UTF-8') ?></a></div>
                    <?php endif; ?>
                    <?php if (!empty($innovation['file_name'])): ?><a class="small" href="<?= BASE_URL ?>admin/research-file.php?type=innovation&amp;id=<?= (int)$innovation['id'] ?>">Download attachment</a><?php endif; ?>
                    <div class="small text-muted"><?= nl2br(htmlspecialchars($innovation['proposed_solution'])) ?></div>
                </div>
                <div class="col-12">
                    <input type="text" name="internal_comments" value="<?= htmlspecialchars($innovation['internal_comments'] ?? '') ?>" class="form-control form-control-sm" maxlength="2000" placeholder="Reviewer notes">
                </div>
                <div class="col-12">
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach ($statusOptions as $statusOption): ?>
                            <option value="<?= htmlspecialchars($statusOption) ?>" <?= $innovation['status'] === $statusOption ? 'selected' : '' ?>><?= htmlspecialchars($statusOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-warning btn-sm">Save Review</button>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

<?php
/**
 * Reports and Analytics Module
 * Konso Zone Innovation and Technology Office
 * Supports CSV record export and printable report layout
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/service_directorates.php';

requireRole('super_admin', 'office_admin', 'directorate_officer');
$db = getDB();
ensureExpertAccountSchema();
$currentUser = getCurrentUser();
$isDirectorateOfficer = hasRole('directorate_officer');
$directorates = getServiceRequestDirectorates();
$fallbackDirectorateId = (int) ($currentUser['directorate_id'] ?? 0);
$directorateIds = [];
$directorateLabel = '';
if ($isDirectorateOfficer) {
    $directorateIds = getUserActiveLeadershipDirectorateIds(
        $db,
        (int) $currentUser['id'],
        $fallbackDirectorateId > 0 ? $fallbackDirectorateId : null
    );
    if (!$directorateIds) {
        http_response_code(403);
        exit('This account is not assigned to a valid directorate Group Leader duty.');
    }
    $directorateLabel = implode(', ', array_map(
        static fn (int $id): string => $directorates[$id],
        $directorateIds
    ));
}

$requestScope = '1 = 1';
$requestScopeParameters = [];
if ($isDirectorateOfficer) {
    $directorateParameters = [];
    $createDirectoratePlaceholders = static function (string $prefix) use ($directorateIds, &$directorateParameters): string {
        $placeholders = [];
        foreach ($directorateIds as $index => $id) {
            $placeholder = ':' . $prefix . $index;
            $placeholders[] = $placeholder;
            $directorateParameters[$placeholder] = $id;
        }

        return implode(', ', $placeholders);
    };
    $requestDirectorates = $createDirectoratePlaceholders('request_directorate_');
    $accountDirectorates = $createDirectoratePlaceholders('account_directorate_');
    $legacyDirectorates = $createDirectoratePlaceholders('legacy_directorate_');
    $requestScope = "(sr.directorate_id IN ($requestDirectorates)
        OR sr.assigned_expert_account_id IN (
            SELECT eapa.user_id
            FROM expert_account_position_assignments eapa
            JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
            WHERE epa.directorate_id IN ($accountDirectorates) AND eapa.ended_at IS NULL
        )
        OR sr.assigned_expert_id IN (
            SELECT epa.expert_id
            FROM expert_position_assignments epa
            WHERE epa.directorate_id IN ($legacyDirectorates)
        ))";
    $requestScopeParameters = $directorateParameters;
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $type = $_GET['dataset'] ?? 'requests';
    
    if ($type === 'requests') {
        $filename = $isDirectorateOfficer
            ? 'KZIT_Directorate_Requests_' . date('Y-m-d') . '.csv'
            : 'KZIT_Service_Requests_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Tracking Code', 'Applicant', 'Institution', 'Phone', 'Email', 'Kebele', 'Service ID', 'Status', 'Priority', 'Assigned Expert', 'Created Date'], ',', '"', '');

        $stmt = $db->prepare("
            SELECT sr.tracking_code, sr.full_name, sr.institution_name, sr.phone, sr.email,
                   sr.woreda_kebele, sr.service_id, sr.status, sr.priority,
                   COALESCE(account.full_name, e.full_name) as expert_name, sr.created_at
            FROM service_requests sr
            LEFT JOIN users account ON sr.assigned_expert_account_id = account.id
            LEFT JOIN experts e ON sr.assigned_expert_id = e.id
            WHERE $requestScope
            ORDER BY sr.created_at DESC
        ");
        $stmt->execute($requestScopeParameters);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, array_map('neutralizeCsvFormula', $row), ',', '"', '');
        }
        fclose($output);
        exit;
    }
}

if ($isDirectorateOfficer) {
    $requestStatsStatement = $db->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN sr.status IN ('Submitted', 'Under Review', 'Accepted') THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN sr.status = 'In Progress' THEN 1 ELSE 0 END), 0) AS in_progress,
                COALESCE(SUM(CASE WHEN sr.status = 'Completed' THEN 1 ELSE 0 END), 0) AS completed,
                COALESCE(SUM(CASE WHEN sr.status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected
         FROM service_requests sr
         WHERE $requestScope"
    );
    $requestStatsStatement->execute($requestScopeParameters);
    $directorateRequestStats = $requestStatsStatement->fetch();
    $statusBreakdownStatement = $db->prepare(
        "SELECT sr.status, COUNT(*) AS count
         FROM service_requests sr
         WHERE $requestScope
         GROUP BY sr.status
         ORDER BY FIELD(sr.status, 'Submitted', 'Under Review', 'Accepted', 'In Progress', 'Completed', 'Rejected')"
    );
    $statusBreakdownStatement->execute($requestScopeParameters);
    $statusBreakdown = $statusBreakdownStatement->fetchAll();
    $expertPerformanceStatement = $db->prepare(
        "SELECT u.id, u.full_name,
                GROUP_CONCAT(DISTINCT epa.position_name ORDER BY epa.position_name SEPARATOR ', ') AS positions,
                COUNT(DISTINCT sr.id) AS total_requests,
                COUNT(DISTINCT CASE WHEN sr.status IN ('Submitted', 'Under Review', 'Accepted') THEN sr.id END) AS pending_requests,
                COUNT(DISTINCT CASE WHEN sr.status = 'In Progress' THEN sr.id END) AS in_progress_requests,
                COUNT(DISTINCT CASE WHEN sr.status = 'Completed' THEN sr.id END) AS completed_requests,
                COUNT(DISTINCT CASE WHEN sr.status = 'Rejected' THEN sr.id END) AS rejected_requests
         FROM users u
         JOIN user_roles ur ON ur.user_id = u.id
         JOIN roles r ON r.id = ur.role_id AND r.role_name = 'expert_contributor'
         JOIN expert_account_position_assignments eapa ON eapa.user_id = u.id AND eapa.ended_at IS NULL
         JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
         LEFT JOIN service_requests sr
           ON sr.assigned_expert_account_id = u.id
         WHERE u.status = 'active' AND epa.directorate_id IN ($accountDirectorates)
         GROUP BY u.id, u.full_name
         ORDER BY u.full_name ASC"
    );
    $expertPerformanceParameters = [];
    foreach ($directorateIds as $index => $id) {
        $expertPerformanceParameters[':account_directorate_' . $index] = $id;
    }
    $expertPerformanceStatement->execute($expertPerformanceParameters);
    $expertPerformance = $expertPerformanceStatement->fetchAll();
} else {
    $stats = [
        'total_technologies' => $db->query("SELECT COUNT(*) FROM technologies")->fetchColumn(),
        'total_projects'     => $db->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
        'total_experts'      => $db->query("SELECT COUNT(*) FROM experts")->fetchColumn(),
        'total_services'     => $db->query("SELECT COUNT(*) FROM services")->fetchColumn(),
        'total_requests'     => $db->query("SELECT COUNT(*) FROM service_requests")->fetchColumn(),
        'pending_requests'   => $db->query("SELECT COUNT(*) FROM service_requests WHERE status IN ('Submitted', 'Under Review', 'Accepted')")->fetchColumn(),
        'completed_requests' => $db->query("SELECT COUNT(*) FROM service_requests WHERE status = 'Completed'")->fetchColumn(),
    ];
    $projectBreakdown = $db->query("
        SELECT project_type, COUNT(*) as count 
        FROM projects 
        GROUP BY project_type
    ")->fetchAll();
    $statusBreakdown = $db->query("
        SELECT status, COUNT(*) as count 
        FROM service_requests 
        GROUP BY status
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | karat zurya woreda inovation technology off</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        body.reports-page .admin-page-heading {
            margin-bottom: 0.35rem;
            padding-bottom: 0.65rem;
        }
        body.reports-page .admin-workspace__content {
            padding-top: 0.25rem;
        }
        body.reports-page .admin-workspace__content .reports-action {
            min-height: 2.75rem;
        }
        .reports-action {
            min-height: 2.75rem;
            padding: 0.65rem 1rem;
            border-radius: 0.75rem;
            font-weight: 700;
            transition: transform 160ms ease, box-shadow 160ms ease, background-color 160ms ease, border-color 160ms ease;
        }
        .reports-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(7, 30, 61, 0.18);
        }
        .reports-action:focus-visible {
            outline: 3px solid rgba(11, 113, 129, 0.35);
            outline-offset: 3px;
        }
        .reports-action:active {
            transform: translateY(0);
            box-shadow: 0 3px 8px rgba(7, 30, 61, 0.16);
        }
        @media (prefers-reduced-motion: reduce) {
            .reports-action {
                transition: none;
            }
            .reports-action:hover,
            .reports-action:active {
                transform: none;
            }
        }
        @media print {
            .no-print { display: none !important; }
            body { background-color: #fff; }
        }
    </style>
</head>
<body class="p-4 reports-page">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<div class="container">
    <?php if ($isDirectorateOfficer): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
            <p class="text-muted mb-0"><?= htmlspecialchars($directorateLabel, ENT_QUOTES, 'UTF-8') ?> request and expert performance</p>
            <div class="d-flex gap-2">
                <a href="reports.php?export=csv&dataset=requests" class="btn btn-outline-success btn-sm reports-action"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Directorate Requests</a>
                <button onclick="window.print()" class="btn btn-primary btn-sm reports-action"><i class="bi bi-printer me-1"></i> Print Report</button>
            </div>
        </div>
        <section class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white mb-4">
            <div class="text-center mb-4 pb-3 border-bottom">
                <h1 class="h4 fw-bold mb-1"><?= htmlspecialchars(APP_NAME_EN, ENT_QUOTES, 'UTF-8') ?></h1>
                <h2 class="h5 text-muted"><?= htmlspecialchars($directorateLabel, ENT_QUOTES, 'UTF-8') ?> Performance Report</h2>
                <small class="text-secondary">Generated <?= date('F d, Y') ?></small>
            </div>
            <h3 class="h6 fw-bold mb-3">Service Request Status</h3>
            <div class="row g-3 mb-4">
                <?php foreach ([
                    'Pending' => $directorateRequestStats['pending'],
                    'In Progress' => $directorateRequestStats['in_progress'],
                    'Completed' => $directorateRequestStats['completed'],
                    'Rejected' => $directorateRequestStats['rejected'],
                ] as $statusLabel => $statusCount): ?>
                    <div class="col-sm-6 col-xl-3">
                        <div class="p-3 bg-light rounded-3 text-center border">
                            <span class="text-muted d-block"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            <strong class="fs-3 text-primary"><?= (int) $statusCount ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="col-sm-6 col-xl-3">
                    <div class="p-3 bg-light rounded-3 text-center border">
                        <span class="text-muted d-block">Total Requests</span>
                        <strong class="fs-3 text-dark"><?= (int) $directorateRequestStats['total'] ?></strong>
                    </div>
                </div>
            </div>
            <h3 class="h6 fw-bold mb-3">Expert Workload and Outcomes</h3>
            <?php if (!$expertPerformance): ?>
                <p class="text-muted mb-0">No active expert accounts are assigned to positions in this directorate.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>Expert</th><th>Official positions / duties</th><th>Total</th><th>Pending</th><th>In progress</th><th>Completed</th><th>Rejected</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expertPerformance as $expert): ?>
                                <tr>
                                    <td><?= htmlspecialchars($expert['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($expert['positions'] ?? 'No active position', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $expert['total_requests'] ?></td>
                                    <td><?= (int) $expert['pending_requests'] ?></td>
                                    <td><?= (int) $expert['in_progress_requests'] ?></td>
                                    <td><?= (int) $expert['completed_requests'] ?></td>
                                    <td><?= (int) $expert['rejected_requests'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <h3 class="h6 fw-bold mt-4 mb-3">Detailed Status Breakdown</h3>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Status</th><th class="text-end">Requests</th></tr></thead>
                    <tbody>
                        <?php foreach ($statusBreakdown as $statusRow): ?>
                            <tr><td><?= htmlspecialchars($statusRow['status'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-end"><?= (int) $statusRow['count'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php else: ?>
    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4 no-print reports-actions">
            <a href="reports.php?export=csv&dataset=requests" class="btn btn-outline-success btn-sm reports-action">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Service Requests (CSV)
            </a>
            <button onclick="window.print()" class="btn btn-primary btn-sm reports-action">
                <i class="bi bi-printer me-1"></i> Print Official Report
            </button>
    </div>

    <!-- Official Report Header for Print -->
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white mb-4">
        <div class="text-center mb-4 pb-3 border-bottom">
            <h4 class="fw-bold text-navy mb-1"><?= htmlspecialchars(APP_NAME_EN) ?></h4>
            <h6 class="text-muted mb-1"><?= htmlspecialchars(APP_NAME_AM) ?></h6>
            <small class="text-secondary"><?= htmlspecialchars(ORG_LOCATION) ?> • Generated on <?= date('F d, Y') ?></small>
        </div>

        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-speedometer2 text-primary me-2"></i> Core Performance Indicators</h5>
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="p-3 bg-light rounded-3 text-center border">
                    <small class="text-muted d-block">Total Technologies</small>
                    <h3 class="fw-bold mb-0 text-primary"><?= $stats['total_technologies'] ?></h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 bg-light rounded-3 text-center border">
                    <small class="text-muted d-block">Active Projects</small>
                    <h3 class="fw-bold mb-0 text-success"><?= $stats['total_projects'] ?></h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 bg-light rounded-3 text-center border">
                    <small class="text-muted d-block">Total Requests</small>
                    <h3 class="fw-bold mb-0 text-dark"><?= $stats['total_requests'] ?></h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="p-3 bg-light rounded-3 text-center border">
                    <small class="text-muted d-block">Completed Requests</small>
                    <h3 class="fw-bold mb-0 text-info"><?= $stats['completed_requests'] ?></h3>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Service Request Status Table -->
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 border h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-ticket-detailed me-1"></i> Service Request Status Breakdown</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0 small">
                            <thead>
                                <tr class="table-light">
                                    <th>Status Category</th>
                                    <th class="text-end">Ticket Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($statusBreakdown as $sb): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($sb['status']) ?></td>
                                        <td class="text-end fw-bold"><?= $sb['count'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Project Type Breakdown -->
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 border h-100">
                    <h6 class="fw-bold mb-3"><i class="bi bi-folder-check me-1"></i> Project Portfolio Distribution</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0 small">
                            <thead>
                                <tr class="table-light">
                                    <th>Project Type</th>
                                    <th class="text-end">Initiatives</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projectBreakdown as $pb): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($pb['project_type']) ?></td>
                                        <td class="text-end fw-bold"><?= $pb['count'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-5 pt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <span>Official Report Document &bull; Konso Zone Innovation Technology Office</span>
            <span>Sign-off: ____________________________ (Office Head)</span>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

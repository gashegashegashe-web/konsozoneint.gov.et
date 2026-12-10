<?php
/**
 * Admin Dashboard
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();

// Gather KPI metrics
$counts = [
    'experts' => (int) $db->query(
        "SELECT COUNT(*) FROM experts
         WHERE status = 'active'
           AND (start_date IS NULL OR start_date <= CURRENT_DATE)
           AND (end_date IS NULL OR end_date >= CURRENT_DATE)"
    )->fetchColumn(),
    'posts' => (int) $db->query("SELECT COUNT(*) FROM news WHERE author_id IS NOT NULL")->fetchColumn(),
    'requests_all' => (int) $db->query("SELECT COUNT(*) FROM service_requests")->fetchColumn(),
    'requests_pending' => (int) $db->query("SELECT COUNT(*) FROM service_requests WHERE status IN ('Submitted', 'Under Review', 'In Progress')")->fetchColumn(),
    'requests_completed' => (int) $db->query("SELECT COUNT(*) FROM service_requests WHERE status = 'Completed'")->fetchColumn(),
    'initiative_requests' => (int) $db->query("SELECT COUNT(*) FROM initiative_help_requests")->fetchColumn(),
    'research_records' => (int) $db->query(
        "SELECT
            (SELECT COUNT(*) FROM rd_proposals) +
            (SELECT COUNT(*) FROM rd_papers) +
            (SELECT COUNT(*) FROM rd_innovations)"
    )->fetchColumn(),
    'collaboration_inquiries' => (int) $db->query("SELECT COUNT(*) FROM rd_contacts")->fetchColumn(),
    'gallery_posts' => (int) $db->query("SELECT COUNT(*) FROM gallery WHERE author_id IS NOT NULL")->fetchColumn(),
    'published_technologies' => (int) $db->query("SELECT COUNT(*) FROM technologies WHERE status = 'published'")->fetchColumn(),
    'directorate_accounts' => (int) $db->query(
        "SELECT COUNT(*)
         FROM users u
         INNER JOIN user_roles ur ON ur.user_id = u.id
         INNER JOIN roles r ON r.id = ur.role_id
         WHERE r.role_name = 'directorate_officer'"
    )->fetchColumn(),
    'messages_total' => (int) $db->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn(),
    'messages_unread' => (int) $db->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn()
];
$dashboardMetrics = [
    ['key' => 'messages_total', 'label' => 'Contact Messages', 'href' => 'messages.php', 'icon' => 'bi-envelope', 'tone' => 'blue'],
    ['key' => 'posts', 'label' => 'Latest Posts', 'href' => 'news.php', 'icon' => 'bi-newspaper', 'tone' => 'violet'],
    ['key' => 'requests_all', 'label' => 'Service Requests', 'href' => 'requests.php', 'icon' => 'bi-ticket-detailed', 'tone' => 'teal'],
    ['key' => 'requests_pending', 'label' => 'Requests to Review', 'href' => 'requests.php', 'icon' => 'bi-hourglass-split', 'tone' => 'amber'],
    ['key' => 'requests_completed', 'label' => 'Completed Requests', 'href' => 'requests.php', 'icon' => 'bi-check2-circle', 'tone' => 'green'],
    ['key' => 'initiative_requests', 'label' => 'Initiative Help Requests', 'href' => 'initiative-requests.php', 'icon' => 'bi-life-preserver', 'tone' => 'rose'],
    ['key' => 'research_records', 'label' => 'Research Records', 'href' => 'research.php', 'icon' => 'bi-journal-richtext', 'tone' => 'blue'],
    ['key' => 'collaboration_inquiries', 'label' => 'Collaboration Inquiries', 'href' => 'collaboration-inquiries.php', 'icon' => 'bi-chat-dots', 'tone' => 'teal'],
    ['key' => 'experts', 'label' => 'Active Experts', 'href' => 'experts.php', 'icon' => 'bi-people', 'tone' => 'violet'],
    ['key' => 'gallery_posts', 'label' => 'Gallery Posts', 'href' => 'gallery.php', 'icon' => 'bi-images', 'tone' => 'amber'],
    ['key' => 'published_technologies', 'label' => 'Published Technologies', 'href' => 'technologies.php', 'icon' => 'bi-cpu', 'tone' => 'green'],
    ['key' => 'directorate_accounts', 'label' => 'Directorate Group Leaders', 'href' => 'expert-accounts.php#directorate-group-leader-assignments', 'icon' => 'bi-person-vcard', 'tone' => 'rose']
];

// Recent service requests
$recentRequests = $db->query("
    SELECT sr.*, s.title as service_title 
    FROM service_requests sr 
    LEFT JOIN services s ON sr.service_id = s.id 
    ORDER BY sr.created_at DESC LIMIT 5
")->fetchAll();

// Recent messages
$recentMessages = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5")->fetchAll();

$monthStart = (new DateTimeImmutable('first day of this month'))->modify('-6 months');
$monthKeys = [];
$monthlyRequestLabels = [];
$monthlyRequestValues = [];
for ($monthOffset = 0; $monthOffset < 7; $monthOffset++) {
    $month = $monthStart->modify('+' . $monthOffset . ' months');
    $monthKeys[] = $month->format('Y-m');
    $monthlyRequestLabels[] = $month->format('M Y');
}

$monthlyRequestValues = array_fill_keys($monthKeys, 0);
$monthlyRequestStatement = $db->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS request_count
    FROM service_requests
    WHERE created_at >= :start_date AND created_at < :end_date
    GROUP BY month_key
    ORDER BY month_key
");
$monthlyRequestStatement->execute([
    ':start_date' => $monthStart->format('Y-m-d 00:00:00'),
    ':end_date' => $monthStart->modify('+7 months')->format('Y-m-d 00:00:00')
]);
foreach ($monthlyRequestStatement->fetchAll() as $monthlyRequest) {
    if (array_key_exists($monthlyRequest['month_key'], $monthlyRequestValues)) {
        $monthlyRequestValues[$monthlyRequest['month_key']] = (int) $monthlyRequest['request_count'];
    }
}
$monthlyRequestValues = array_values($monthlyRequestValues);
$hasMonthlyRequestData = array_sum($monthlyRequestValues) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration Dashboard | <?= htmlspecialchars(APP_SHORT_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    <style>
        body.p-3.p-lg-4 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f3f6fb;
            color: #172b45;
        }
        .admin-main {
            min-width: 0;
            min-height: 100vh;
            max-width: 1680px;
            margin-inline: auto;
        }
        .admin-dashboard-page .admin-page-heading {
            margin-bottom: 0.4rem;
            padding-bottom: 0.65rem;
        }
        .admin-dashboard-page .admin-workspace__content {
            padding-top: 0.35rem;
        }
        .admin-dashboard-page .admin-main {
            padding-top: 0.35rem !important;
        }
        .dashboard-section-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.9rem;
        }
        .dashboard-section-heading .dashboard-section-heading__eyebrow {
            margin: 0 0 0.2rem;
            color: #147d78;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        .dashboard-section-heading h2 {
            margin: 0;
            color: #142f4d;
            font-size: 1.2rem;
            font-weight: 800;
            letter-spacing: -0.025em;
        }
        .dashboard-section-heading p {
            margin: 0.25rem 0 0;
            color: #697b90;
            font-size: 0.82rem;
        }
        .dashboard-metric-card {
            position: relative;
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 9.2rem;
            gap: 0.6rem;
            padding: 1rem 1.05rem;
            overflow: hidden;
            border: 1px solid #e2eaf2;
            border-radius: 1rem;
            background: linear-gradient(145deg, #fff 0%, #fbfdff 100%);
            box-shadow: 0 7px 22px rgba(7, 30, 61, 0.055);
            color: #17263c;
            text-decoration: none;
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }
        .dashboard-metric-card::after {
            position: absolute;
            right: -1.7rem;
            bottom: -2.6rem;
            width: 6rem;
            height: 6rem;
            border: 1px solid currentColor;
            border-radius: 50%;
            content: "";
            opacity: 0.055;
            pointer-events: none;
        }
        .dashboard-metric-card:hover {
            transform: translateY(-3px);
            border-color: #bfd2df;
            box-shadow: 0 14px 28px rgba(7, 30, 61, 0.11);
            color: #17263c;
        }
        .dashboard-metric-card:focus-visible {
            outline: 3px solid rgba(22, 122, 157, 0.32);
            outline-offset: 3px;
        }
        .dashboard-metric-card__top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .dashboard-metric__icon {
            display: grid;
            width: 2.45rem;
            height: 2.45rem;
            place-items: center;
            border-radius: 0.8rem;
            font-size: 1.12rem;
        }
        .dashboard-metric__arrow {
            color: #93a2b3;
            font-size: 0.9rem;
            transition: transform 160ms ease, color 160ms ease;
        }
        .dashboard-metric-card:hover .dashboard-metric__arrow {
            transform: translateX(3px);
            color: #12677f;
        }
        .dashboard-metric-card--blue {
            color: #1d67a1;
        }
        .dashboard-metric-card--blue .dashboard-metric__icon {
            background: #eaf3fb;
            color: #1d67a1;
        }
        .dashboard-metric-card--teal {
            color: #0c7778;
        }
        .dashboard-metric-card--teal .dashboard-metric__icon {
            background: #e7f5f3;
            color: #0c7778;
        }
        .dashboard-metric-card--amber {
            color: #a96810;
        }
        .dashboard-metric-card--amber .dashboard-metric__icon {
            background: #fff4df;
            color: #a96810;
        }
        .dashboard-metric-card--violet {
            color: #7354a5;
        }
        .dashboard-metric-card--violet .dashboard-metric__icon {
            background: #f1edfa;
            color: #7354a5;
        }
        .dashboard-metric-card--green {
            color: #28805b;
        }
        .dashboard-metric-card--green .dashboard-metric__icon {
            background: #e9f5ed;
            color: #28805b;
        }
        .dashboard-metric-card--rose {
            color: #b34f68;
        }
        .dashboard-metric-card--rose .dashboard-metric__icon {
            background: #fbeef1;
            color: #b34f68;
        }
        .dashboard-metric__label {
            min-width: 0;
            overflow-wrap: anywhere;
            color: #64748b;
            font-size: 0.76rem;
            font-weight: 700;
            line-height: 1.35;
        }
        .dashboard-metric__count {
            margin: auto 0 0;
            color: #142f4d;
            font-size: clamp(1.45rem, 2vw, 1.9rem);
            font-weight: 800;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .dashboard-quick-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.6rem;
            max-width: 100%;
            overflow-x: auto;
            overscroll-behavior-x: contain;
            padding: 0.2rem 0.1rem 0.45rem;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }
        .dashboard-quick-actions .btn {
            display: inline-flex;
            flex: 0 0 auto;
            min-height: 2.7rem;
            align-items: center;
            gap: 0.45rem;
            padding-inline: 1rem;
            white-space: nowrap;
        }
        .admin-main .card {
            border: 1px solid #e3eaf2 !important;
            border-radius: 1rem !important;
            box-shadow: 0 8px 26px rgba(20, 45, 75, 0.06) !important;
        }
        .dashboard-chart {
            height: 290px;
        }
        .dashboard-recent-message {
            border-color: #e2eaf2 !important;
            border-radius: 0.85rem !important;
            background: #fff;
        }
        .dashboard-recent-message--unread {
            border-left: 3px solid #167a9d !important;
            background: #fbfdff;
        }
        .dashboard-recent-message summary {
            cursor: pointer;
        }
        .dashboard-recent-message summary:focus-visible {
            outline: 3px solid rgba(22, 122, 157, 0.28);
            outline-offset: 3px;
        }
        @media (max-width: 767.98px) {
            .admin-main {
                min-height: auto;
            }
            .dashboard-section-heading {
                align-items: flex-start;
            }
            .dashboard-metric-card {
                min-height: 8.5rem;
                padding: 0.85rem;
            }
            .dashboard-metric__icon {
                width: 2.2rem;
                height: 2.2rem;
            }
            .dashboard-chart {
                height: 240px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .dashboard-metric-card,
            .dashboard-metric__arrow {
                transition: none;
            }
        }
    </style>
</head>
<body class="admin-dashboard-page p-3 p-lg-4">
<?php
$adminNavigationBadges = [
    'messages.php' => $counts['messages_unread'],
    'requests.php' => $counts['requests_pending'],
];
require __DIR__ . '/admin-navigation.php';
?>
<main class="container-fluid py-4 admin-main">
            <?php renderFlash(); ?>

            <section class="mb-4" aria-labelledby="dashboardMetricsHeading">
                <div class="dashboard-section-heading">
                    <div>
                        <h2 id="dashboardMetricsHeading">Activity at a glance</h2>
                        <p>Key records and workloads across the public portal.</p>
                    </div>
                    <a href="reports.php" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="bi bi-file-earmark-bar-graph me-1" aria-hidden="true"></i>View reports</a>
                </div>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
                <?php foreach ($dashboardMetrics as $metric): ?>
                    <div class="col">
                        <a class="dashboard-metric-card dashboard-metric-card--<?= htmlspecialchars($metric['tone'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars($metric['href'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="dashboard-metric-card__top">
                                <span class="dashboard-metric__icon" aria-hidden="true"><i class="bi <?= htmlspecialchars($metric['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></span>
                                <i class="bi bi-arrow-up-right dashboard-metric__arrow" aria-hidden="true"></i>
                            </span>
                            <span class="dashboard-metric__label"><?= htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="dashboard-metric__count"><?= number_format($counts[$metric['key']]) ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
                </div>
            </section>

            <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mb-4" aria-labelledby="quickActionsHeading">
                <div class="dashboard-section-heading">
                    <div>
                        <p class="dashboard-section-heading__eyebrow">Shortcuts</p>
                        <h2 id="quickActionsHeading">Quick actions</h2>
                    </div>
                </div>
                <div class="dashboard-quick-actions" role="group" aria-label="Quick action links">
                    <a href="news.php" class="btn btn-outline-primary rounded-pill"><i class="bi bi-newspaper" aria-hidden="true"></i>Manage latest posts</a>
                    <a href="gallery.php" class="btn btn-outline-primary rounded-pill"><i class="bi bi-images" aria-hidden="true"></i>Manage gallery</a>
                    <a href="technologies.php" class="btn btn-outline-primary rounded-pill"><i class="bi bi-cpu" aria-hidden="true"></i>Manage technologies</a>
                    <a href="experts.php" class="btn btn-outline-primary rounded-pill"><i class="bi bi-people" aria-hidden="true"></i>Manage experts</a>
                    <a href="requests.php" class="btn btn-outline-primary rounded-pill"><i class="bi bi-inbox" aria-hidden="true"></i>Review service requests</a>
                </div>
            </section>

            <!-- Service request analytics -->
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <div class="dashboard-section-heading">
                            <div>
                                <p class="dashboard-section-heading__eyebrow">Service activity</p>
                                <h2><i class="bi bi-bar-chart-line text-primary me-2" aria-hidden="true"></i>Monthly request volume</h2>
                                <p>Incoming service requests over the last seven months.</p>
                            </div>
                        </div>
                        <?php if ($hasMonthlyRequestData): ?>
                            <div class="dashboard-chart">
                                <canvas id="requestsChart"></canvas>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0 py-4 text-center">
                                <i class="bi bi-bar-chart d-block fs-3 mb-2" aria-hidden="true"></i>
                                No service request activity to chart yet.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Service Requests Table -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="dashboard-section-heading">
                    <div>
                        <p class="dashboard-section-heading__eyebrow">Latest activity</p>
                        <h2>Incoming service requests</h2>
                        <p>Most recently submitted requests requiring attention.</p>
                    </div>
                    <a href="requests.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">View all <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>
                <?php if ($recentRequests): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tracking Code</th>
                                <th>Applicant / Institution</th>
                                <th>Service Area</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentRequests as $req): ?>
                                <tr>
                                    <td><span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($req['tracking_code']) ?></span></td>
                                    <td>
                                        <strong><?= htmlspecialchars($req['full_name']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($req['institution_name'] ?? 'Individual') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($req['service_title'] ?? 'Technical Support') ?></td>
                                    <td><small class="text-muted"><?= date('M d, Y', strtotime($req['created_at'])) ?></small></td>
                                    <td>
                                        <span class="badge bg-<?= ($req['status'] === 'Completed') ? 'success' : (($req['status'] === 'In Progress') ? 'primary' : 'warning text-dark') ?>">
                                            <?= htmlspecialchars($req['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="requests.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <p class="text-muted mb-0 py-3 text-center">No service requests have been received yet.</p>
                <?php endif; ?>
            </div>

            <section class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4" aria-labelledby="recentMessagesHeading">
                <h2 id="recentMessagesHeading" class="h5 fw-bold text-dark mb-3">
                    <i class="bi bi-envelope text-primary me-2" aria-hidden="true"></i> Recent contact messages
                    <?php if ($counts['messages_unread'] > 0): ?>
                        <span class="badge bg-warning text-dark ms-1"><?= (int) $counts['messages_unread'] ?> unread</span>
                    <?php endif; ?>
                </h2>
                <a href="messages.php" class="btn btn-sm btn-outline-primary rounded-pill mb-3 align-self-start">Manage all messages <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                <?php if ($recentMessages): ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($recentMessages as $message): ?>
                            <article class="dashboard-recent-message border rounded-3 p-3<?= empty($message['is_read']) ? ' dashboard-recent-message--unread' : '' ?>">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <h3 class="h6 fw-bold mb-1"><?= htmlspecialchars($message['subject'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <div class="small text-muted">
                                            <?= htmlspecialchars($message['sender_name'], ENT_QUOTES, 'UTF-8') ?>
                                            · <?= htmlspecialchars($message['sender_email'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <?php if (empty($message['is_read'])): ?>
                                            <span class="badge bg-primary">Unread</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Read</span>
                                        <?php endif; ?>
                                        <time class="d-block text-muted small mt-1" datetime="<?= htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(date('M d, Y H:i', strtotime($message['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                        </time>
                                    </div>
                                </div>
                                <details>
                                    <summary class="small fw-semibold text-primary">Read message</summary>
                                    <p class="small text-muted mt-2 mb-0"><?= nl2br(htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                                </details>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0 py-3 text-center">No contact messages have been received yet.</p>
                <?php endif; ?>
            </section>

        </main>

<script>
    // Initialize Dashboard Charts with Chart.js
    const requestsCanvas = document.getElementById('requestsChart');
    if (requestsCanvas) {
    new Chart(requestsCanvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthlyRequestLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
                label: 'Service requests',
                data: <?= json_encode($monthlyRequestValues, JSON_NUMERIC_CHECK) ?>,
                backgroundColor: 'rgba(18, 103, 127, 0.76)',
                hoverBackgroundColor: '#0d566a',
                borderColor: '#12677f',
                borderWidth: 1,
                borderRadius: 8,
                borderSkipped: false,
                maxBarThickness: 46
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#102d50',
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: false
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: '#64758a', maxRotation: 0 }
                },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: 'rgba(148, 163, 184, 0.18)' },
                    ticks: { color: '#64758a', precision: 0 }
                }
            }
        }
    });
    }

</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>

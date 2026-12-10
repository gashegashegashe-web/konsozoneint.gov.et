<?php
require_once __DIR__ . '/../includes/csrf.php';

$adminNavigationLinks = hasRole('super_admin', 'office_admin')
    ? [
        ['dashboard.php', 'Dashboard'],
        ['messages.php', 'Manage Contact Us'],
        ['news.php', 'Latest'],
        ['requests.php', 'Service Requests'],
        ['initiative-requests.php', 'Initiative Help'],
        ['research.php', 'Manage Research'],
        ['collaboration-inquiries.php', 'Collaboration Inquiries'],
        ['projects.php', 'Manage Projects Page'],
        ['experts.php', 'Experts & Accounts'],
        ['technologies.php', 'Manage Technologies'],
        ['reports.php', 'Reports'],
    ]
    : [];
if (hasRole('directorate_officer')) {
    $adminNavigationLinks[] = ['directorate-requests.php', 'Directorate Requests'];
    $adminNavigationLinks[] = ['reports.php', 'Directorate Reports'];
}
if (hasRole('expert_contributor')) {
    $adminNavigationLinks[] = ['expert-requests.php', 'My Expert Account'];
}
if (hasRole('directorate_officer') && !hasRole('super_admin', 'office_admin')) {
    $adminNavigationLinks[] = ['expert-accounts.php', 'Experts & Accounts'];
}
if (hasRole('super_admin', 'office_admin')) {
    $adminNavigationLinks[] = ['woreda-accounts.php', 'Woreda Office Coordination'];
}
if (hasRole('woreda_office')) {
    $adminNavigationLinks[] = ['woreda-office-portal.php', 'Workspace home'];
}
if (hasRole('super_admin')) {
    $adminNavigationLinks[] = ['settings.php', 'Settings'];
}
$adminNavigationPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$requestedWoredaView = is_string($_GET['view'] ?? null) ? $_GET['view'] : 'home';
$activeWoredaView = $requestedWoredaView === 'submission'
    ? 'sent'
    : ($requestedWoredaView === 'guidance' ? 'received' : $requestedWoredaView);
if (!in_array($activeWoredaView, ['home', 'sent', 'history', 'received', 'help'], true)) {
    $activeWoredaView = 'home';
}
$adminPageHeadingContent = [
    'dashboard.php' => [
        'eyebrow' => 'Office Administration',
        'title' => 'Office Administration Dashboard',
        'description' => "Oversee the public website's latest posts, media gallery, expert profiles, and published technologies while tracking Contact Us messages, service and initiative requests, research, collaborations, and directorate access.",
        'icon' => 'bi-speedometer2',
        'actions' => [],
    ],
    'messages.php' => [
        'eyebrow' => 'Public Website Inbox',
        'title' => 'Contact Messages',
        'description' => 'Review and manage visitor messages submitted through the public Contact Us page.',
        'icon' => 'bi-envelope',
        'actions' => [['href' => BASE_URL . 'contact.php', 'label' => 'View Contact Page', 'icon' => 'bi-box-arrow-up-right', 'external' => true]],
    ],
    'news.php' => [
        'eyebrow' => 'Public Updates',
        'title' => 'Latest Post Management',
        'description' => 'Create and manage office news, official announcements, and vacancies shown on the public Latest page and homepage.',
        'icon' => 'bi-newspaper',
        'actions' => [['href' => BASE_URL . 'latest.php', 'label' => 'View Public Latest', 'icon' => 'bi-box-arrow-up-right', 'external' => true]],
    ],
    'gallery.php' => [
        'eyebrow' => 'Public Photo Gallery',
        'title' => 'Gallery Management',
        'description' => 'Publish and manage office photos displayed in the public gallery and homepage slideshow.',
        'icon' => 'bi-images',
        'actions' => [],
    ],
    'requests.php' => [
        'eyebrow' => 'Visitor Services',
        'title' => 'Service Request Management',
        'description' => 'Review visitor service requests, assign them to the responsible directorate, and track their progress.',
        'icon' => 'bi-ticket-detailed',
        'actions' => [['href' => 'reports.php?export=csv&dataset=requests', 'label' => 'Export Tickets to CSV', 'icon' => 'bi-filetype-csv', 'external' => false]],
    ],
    'initiative-requests.php' => [
        'eyebrow' => 'Public Initiative Support',
        'title' => 'Initiative Help Requests',
        'description' => 'Review support requests submitted through the website, contact registrants, and update request progress.',
        'icon' => 'bi-life-preserver',
        'actions' => [],
    ],
    'research.php' => [
        'eyebrow' => 'Research Workspace',
        'title' => 'Research and Development',
        'description' => 'Manage research proposals, scientific papers, and grassroots innovations. Collaboration inquiries are handled in their dedicated section.',
        'icon' => 'bi-search-heart',
        'actions' => [['href' => BASE_URL . 'research.php', 'label' => 'View Public R&D Portal', 'icon' => 'bi-box-arrow-up-right', 'external' => true]],
    ],
    'collaboration-inquiries.php' => [
        'eyebrow' => 'Research Partnerships',
        'title' => 'Collaboration Inquiries',
        'description' => 'Review partnership and collaboration messages submitted through the public Research and Development form.',
        'icon' => 'bi-chat-square-text',
        'actions' => [['href' => BASE_URL . 'research.php?tab=collaboration&open=contact', 'label' => 'View Public Inquiry Form', 'icon' => 'bi-box-arrow-up-right', 'external' => true]],
    ],
    'experts.php' => [
        'eyebrow' => 'Office Team',
        'title' => 'Experts and Accounts',
        'description' => 'Manage public expert profiles, employment history, expert logins, and directorate duties from one workspace.',
        'icon' => 'bi-people',
        'actions' => [['href' => BASE_URL . 'experts.php', 'label' => 'View Public Expert Team', 'icon' => 'bi-box-arrow-up-right', 'external' => true]],
    ],
    'projects.php' => [
        'eyebrow' => 'Public Projects Page',
        'title' => 'Project Post Management',
        'description' => 'Create and manage project posts with an image or video, title, content, category, and publication status.',
        'icon' => 'bi-kanban',
        'actions' => [['href' => BASE_URL . 'projects.php', 'label' => 'View Public Projects', 'icon' => 'bi-box-arrow-up-right', 'external' => true]],
    ],
    'technologies.php' => [
        'eyebrow' => 'Innovation Portfolio',
        'title' => 'Technology and Innovation Management',
        'description' => 'Create and publish technology and innovation records for visitors to explore on the public portal.',
        'icon' => 'bi-cpu',
        'actions' => [
            ['href' => '#techForm', 'label' => 'Add New Innovation', 'icon' => 'bi-plus-circle', 'external' => false, 'style' => 'btn-warning text-dark fw-bold'],
        ],
    ],
    'reports.php' => [
        'eyebrow' => 'Office Performance',
        'title' => 'Institutional Reports and Analytics',
        'description' => 'Review institutional performance indicators and export service request data for reporting.',
        'icon' => 'bi-file-earmark-bar-graph',
        'actions' => [],
    ],
    'woreda-accounts.php' => [
        'eyebrow' => 'Woreda Office Coordination',
        'title' => 'Woreda Office Coordination',
        'description' => 'Create and manage one account per Woreda or town office, review office submissions, and send checklists, letters, plans, and feedback.',
        'icon' => 'bi-building-gear',
        'actions' => [],
    ],
    'woreda-office-portal.php' => [
        'eyebrow' => 'Woreda Office Workspace',
        'title' => 'Woreda Office Workspace',
        'description' => 'Submit office work, review zonal guidance and submission feedback, and ask the zonal administration for help.',
        'icon' => 'bi-inbox',
        'actions' => [],
    ],
    'expert-accounts.php' => [
        'eyebrow' => 'Expert Management',
        'title' => 'Experts and Accounts',
        'description' => 'Manage public expert profiles, employment history, expert logins, and directorate duties from one workspace.',
        'icon' => 'bi-person-badge',
        'actions' => [],
    ],
    'directorate-requests.php' => [
        'eyebrow' => 'Assigned Work',
        'title' => 'Directorate Service Requests',
        'description' => 'Review service requests assigned to your directorate and follow their current status.',
        'icon' => 'bi-inbox',
        'actions' => [],
    ],
    'expert-requests.php' => [
        'eyebrow' => 'Expert Work',
        'title' => 'My Expert Account',
        'description' => 'View your employed position, assigned positions and letters, and the Expert requests available to your account or Team Leader directorate.',
        'icon' => 'bi-person-workspace',
        'actions' => [],
    ],
    'settings.php' => [
        'eyebrow' => 'Office Profile',
        'title' => 'Organization Profile and Website Settings',
        'description' => 'Maintain office leadership details, public messages, and organization information used across the website.',
        'icon' => 'bi-gear',
        'actions' => [],
    ],
];
$adminPageHeading = $adminPageHeadingContent[$adminNavigationPage] ?? null;
if ($adminPageHeading !== null && $adminNavigationPage === 'woreda-office-portal.php') {
    $adminPageHeading['hide_heading'] = true;
}
if ($adminPageHeading !== null && $adminNavigationPage === 'initiative-requests.php') {
    $adminPageHeading['summary'] = [
        'value' => (int) ($totalRequests ?? 0),
        'label' => 'Total requests',
    ];
}
if ($adminPageHeading !== null && $adminNavigationPage === 'directorate-requests.php'
    && isset($directorateId, $directorates[$directorateId])) {
    $adminPageHeading['description'] = 'Review service requests assigned to '
        . $directorates[$directorateId]
        . ' and follow their current status.';
}
if ($adminPageHeading !== null && $adminNavigationPage === 'gallery.php') {
    $adminPageHeading['description'] .= ' Each post supports up to '
        . (int) MAX_GALLERY_IMAGES
        . ' JPG or PNG photos (2 MB each).';
}
if ($adminPageHeading !== null && $adminNavigationPage === 'dashboard.php') {
    if (!empty($counts['requests_all'])) {
        $adminPageHeading['actions'][] = [
            'href' => 'reports.php',
            'label' => 'Print / Export Report',
            'icon' => 'bi-printer',
            'external' => false,
        ];
    }
    if (!empty($counts['requests_pending'])) {
        $adminPageHeading['actions'][] = [
            'href' => 'requests.php',
            'label' => 'Review Requests (' . (int) $counts['requests_pending'] . ')',
            'icon' => 'bi-inbox-fill',
            'external' => false,
            'style' => 'btn-warning text-dark',
        ];
    }
}
?>
<style>
    body,
    body[class] {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        padding-bottom: 0 !important;
        background-color: #f1f5f9;
        color: #17263c;
    }
    .admin-global-nav {
        position: sticky;
        z-index: 1009;
        top: 4rem;
        grid-column: 1;
        grid-row: 2 / span 2;
        align-self: start;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 0;
        width: 100%;
        height: calc(100vh - 5rem);
        max-height: calc(100vh - 5rem);
        overflow-x: hidden;
        overflow-y: auto;
        scrollbar-width: thin;
        padding: 0.85rem 0.75rem;
        border: 1px solid #e5ebf2;
        border-radius: 0.85rem;
        margin-bottom: 0;
        background: #fff;
        box-shadow: 0 12px 28px rgba(7, 30, 61, 0.09);
        color: #334155;
    }
    .admin-global-nav__content {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        align-items: stretch;
        gap: 0.75rem;
        width: 100%;
        min-width: 0;
    }
    .admin-global-nav__state {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        clip-path: inset(50%);
        white-space: nowrap;
        border: 0;
    }
    .admin-global-nav__toggle {
        display: none;
        align-items: center;
        justify-content: center;
        width: 2.75rem;
        min-width: 2.75rem;
        min-height: 2.75rem;
        padding: 0;
        border: 1px solid #d7e0eb;
        border-radius: 0.65rem;
        background: #fff;
        color: #123f73;
        cursor: pointer;
        font-size: 1.2rem;
        margin: 0;
    }
    .admin-global-nav__toggle .bi-x-lg {
        display: none;
    }
    .admin-global-nav__toggle:hover {
        background: #f1fbf9;
    }
    .admin-workspace {
        display: grid;
        grid-template-columns: minmax(220px, 260px) minmax(0, 1fr);
        grid-template-rows: auto auto 1fr;
        column-gap: 1.25rem;
        align-items: start;
        width: calc(100% + 3rem);
        margin: -1.5rem 0 0 -1.5rem;
        margin-bottom: 1.5rem;
    }
    .admin-office-header {
        grid-column: 1 / -1;
        grid-row: 1;
    }
    .admin-page-heading {
        grid-column: 2;
        grid-row: 2;
    }
    .admin-workspace__content {
        grid-column: 2;
        grid-row: 3;
        min-width: 0;
        max-width: 100%;
        padding: 1rem 1.5rem 1.5rem 0;
        overflow-wrap: anywhere;
    }
    .admin-workspace__content > *,
    .admin-workspace__content .row,
    .admin-workspace__content .row > * {
        min-width: 0;
    }
    .admin-workspace--no-title .admin-global-nav {
        grid-row: 1;
    }
    .admin-workspace--no-title .admin-workspace__content {
        grid-row: 2;
    }
    .admin-workspace__content .card {
        transition: box-shadow 180ms ease;
    }
    .admin-workspace__content .card:hover {
        box-shadow: 0 14px 32px rgba(7, 30, 61, 0.1) !important;
    }
    .admin-workspace__content .table {
        --bs-table-border-color: #e5ebf2;
        --bs-table-hover-bg: rgba(8, 77, 97, 0.055);
    }
    .admin-workspace__content .table-responsive {
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .admin-workspace__content .table > :not(caption) > * > * {
        padding: 0.72rem 0.75rem;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }
    .admin-workspace__content .table thead th {
        color: #475569;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.045em;
        text-transform: uppercase;
    }
    .admin-workspace__content .form-label {
        color: #334155;
        font-weight: 600;
    }
    .admin-workspace__content .form-control,
    .admin-workspace__content .form-select {
        min-height: 2.75rem;
        border-color: #d7e0eb;
    }
    .admin-workspace__content .form-control:focus,
    .admin-workspace__content .form-select:focus {
        border-color: #167a9d;
        box-shadow: 0 0 0 0.22rem rgba(11, 113, 129, 0.16);
    }
    .admin-workspace__content .btn {
        min-height: 2.5rem;
        transition: transform 160ms ease, box-shadow 160ms ease;
    }
    .admin-workspace__content .btn-sm {
        min-height: 2.25rem;
    }
    .admin-workspace__content :is(img, video, iframe, canvas) {
        max-width: 100%;
    }
    .admin-workspace__content pre,
    .admin-workspace__content code {
        overflow-wrap: anywhere;
    }
    .admin-workspace__content .nav-tabs {
        flex-wrap: nowrap;
        max-width: 100%;
        overflow-x: auto;
        scrollbar-width: thin;
    }
    .admin-workspace__content .nav-tabs .nav-link {
        white-space: nowrap;
    }
    .admin-workspace__content .modal-dialog {
        width: calc(100% - 1rem);
        margin: 0.5rem auto;
    }
    .admin-workspace__content .modal-content {
        max-height: calc(100vh - 1rem);
    }
    .admin-workspace__content .modal-body {
        overflow-y: auto;
    }
    .admin-workspace__content .btn-primary {
        --bs-btn-bg: #167a9d;
        --bs-btn-border-color: #167a9d;
        --bs-btn-hover-bg: #095b6c;
        --bs-btn-hover-border-color: #095b6c;
        --bs-btn-active-bg: #123f73;
        --bs-btn-active-border-color: #123f73;
    }
    .admin-workspace__content .btn-outline-primary {
        --bs-btn-color: #167a9d;
        --bs-btn-border-color: #167a9d;
        --bs-btn-hover-bg: #167a9d;
        --bs-btn-hover-border-color: #167a9d;
        --bs-btn-hover-color: #fff;
        --bs-btn-active-bg: #123f73;
        --bs-btn-active-border-color: #123f73;
    }
    .admin-workspace__content .btn:focus-visible,
    .admin-global-nav__state:focus-visible + .admin-global-nav__toggle,
    .admin-global-nav__link:focus-visible {
        outline: 3px solid rgba(251, 191, 36, 0.85);
        outline-offset: 2px;
    }
    .admin-workspace__content .alert {
        border: 0;
        border-left: 4px solid currentColor;
        border-radius: 0.75rem;
        box-shadow: 0 8px 20px rgba(15, 35, 60, 0.05);
    }
    .admin-global-nav__links {
        display: flex;
        flex: 0 0 auto;
        flex-direction: column;
        align-items: stretch;
        gap: 0.2rem;
        width: 100%;
        margin: 0;
        padding: 0.2rem 0.15rem;
        list-style: none;
    }
    .admin-global-nav__links li {
        min-width: 0;
        width: 100%;
    }
    .admin-global-nav__sub-links {
        display: flex;
        flex-direction: column;
        gap: 0.1rem;
        margin: 0;
        padding: 0.15rem 0 0.25rem 0.75rem;
        list-style: none;
    }
    .admin-global-nav__sub-link {
        display: block;
        padding: 0.45rem 0.65rem 0.45rem 0.8rem;
        border-left: 2px solid #d7e0eb;
        border-radius: 0.4rem;
        color: #64748b;
        font-size: 0.78rem;
        line-height: 1.3;
        text-decoration: none;
        transition: color 160ms ease, background-color 160ms ease;
    }
    .admin-global-nav__sub-link:hover,
    .admin-global-nav__sub-link[aria-current="page"] {
        border-left-color: #f79433;
        background: #f1fbf9;
        color: #123f73;
    }
    .admin-global-nav__sub-link[aria-current="page"] {
        font-weight: 700;
    }
    .admin-global-nav__link:focus-visible {
        outline-offset: -2px;
    }
    .admin-global-nav__link {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: flex-start;
        width: 100%;
        padding: 0.65rem 0.75rem;
        border: 0;
        border-left: 3px solid transparent;
        border-radius: 0.6rem;
        color: #334155;
        font-size: 0.84rem;
        font-weight: 500;
        line-height: 1.3;
        text-decoration: none;
        white-space: normal;
        transition: color 160ms ease, background-color 160ms ease, transform 160ms ease;
    }
    .admin-global-nav__link:hover,
    .admin-global-nav__link.is-active,
    .admin-global-nav__link[aria-current="page"] {
        color: #123f73;
        background: #f1fbf9;
    }
    .admin-global-nav__link:hover {
        transform: translateY(-1px);
    }
    .admin-global-nav__link[aria-current="page"] {
        border-left-color: #f79433;
        font-weight: 700;
    }
    .admin-global-nav__account {
        display: flex;
        flex: 0 0 auto;
        flex-direction: column;
        align-items: stretch;
        gap: 0.7rem;
        width: 100%;
        margin: auto 0 0;
        padding: 0.85rem 0 0;
        border-top: 1px solid #e5ebf2;
        border-left: 0;
    }
    .admin-global-nav__account-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: center;
        gap: 0.4rem;
    }
    .admin-global-nav__account-actions .btn {
        white-space: nowrap;
    }
    .admin-global-nav__account-actions .btn-outline-light {
        border-color: #123f73;
        color: #123f73;
    }
    .admin-global-nav__account-actions .btn-outline-light:hover {
        background: #123f73;
        color: #fff;
    }
    .admin-page-heading {
        display: flex;
        flex-direction: column;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 0.75rem 1rem;
        width: 100%;
        margin: 1.5rem 0 1.25rem;
        padding: 0.15rem 0 1rem;
        border-bottom: 1px solid #dce5ef;
        text-align: center;
    }
    .admin-page-heading__content {
        flex: 0 1 100%;
        width: 100%;
        min-width: 0;
        text-align: center;
    }
    .admin-page-heading p {
        max-width: 900px;
        margin: 0.35rem auto 0;
        color: #64748b;
        font-size: 0.9rem;
        line-height: 1.5;
    }
    .admin-page-heading__actions {
        display: flex;
        flex: 0 0 auto;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.5rem;
    }
    .admin-page-heading__actions .btn {
        display: inline-flex;
        min-height: 2.5rem;
        align-items: center;
    }
    .admin-page-heading--with-summary {
        flex-direction: row;
        flex-wrap: nowrap;
        justify-content: space-between;
    }
    .admin-page-heading--with-summary .admin-page-heading__content {
        flex: 1 1 0;
        width: auto;
    }
    .admin-page-heading__summary {
        display: flex;
        flex: 0 0 auto;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 8rem;
        min-height: 4rem;
        padding: 0.65rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        background: #fff;
        box-shadow: 0 4px 12px rgba(7, 30, 61, 0.08);
        text-align: center;
    }
    .admin-page-heading__summary-value {
        color: #0d6efd;
        font-size: 1.5rem;
        font-weight: 800;
        line-height: 1.1;
    }
    .admin-page-heading__summary-label {
        color: #64748b;
        font-size: 0.8rem;
    }
    .admin-office-header {
        position: sticky;
        z-index: 1010;
        top: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.7rem;
        width: 100%;
        margin: 0;
        padding: 0.85rem 1.25rem;
        border-bottom: 3px solid #fbbf24;
        background: linear-gradient(110deg, #0a1f44 0%, #123f73 100%);
        color: #fff;
        text-align: center;
    }
    .admin-office-header__icon {
        flex: 0 0 auto;
        color: #fbbf24;
        font-size: 1.35rem;
        filter: drop-shadow(0 3px 3px rgba(0, 0, 0, 0.4));
    }
    .admin-office-header__title {
        margin: 0;
        color: #fff;
        font-size: clamp(0.95rem, 2vw, 1.3rem);
        font-weight: 900;
        letter-spacing: 0.04em;
        line-height: 1.35;
        overflow-wrap: anywhere;
        text-shadow:
            0 1px 0 #cbd5e1,
            0 2px 0 #94a3b8,
            0 3px 0 #64748b,
            0 6px 12px rgba(0, 0, 0, 0.4);
        text-transform: uppercase;
    }
    .admin-page-heading h1 {
        margin: 0;
        color: #0a1f44;
        font-size: clamp(1.3rem, 2vw, 1.8rem);
        font-weight: 800;
        line-height: 1.25;
    }
    .admin-site-footer {
        position: relative;
        z-index: 1006;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        width: calc(100% + 3rem);
        min-width: 0;
        box-sizing: border-box;
        margin: auto 0 0 -1.5rem;
        overflow: hidden;
        padding: 1.15rem 1rem;
        border-top: 3px solid #fbbf24;
        border-radius: 0.75rem 0.75rem 0 0;
        background: linear-gradient(110deg, #0a1f44 0%, #123f73 100%);
        box-shadow: 0 -8px 24px rgba(7, 30, 61, 0.08);
        color: rgba(255, 255, 255, 0.78);
        font-size: 0.95rem;
        line-height: 1.5;
    }
    .admin-site-footer p {
        min-width: 0;
        margin: 0;
    }
    .admin-site-footer__meta {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
        width: 100%;
    }
    .admin-site-footer__copyright {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        color: #fff;
        font-weight: 700;
    }
    .admin-site-footer__icon {
        color: #fbbf24;
        font-size: 1rem;
    }
    .admin-site-footer__credit strong {
        color: #fbbf24;
    }
    @media (max-width: 767.98px) {
        body,
        body[class] {
            padding: 0.75rem !important;
            padding-bottom: 0 !important;
        }
        .admin-workspace {
            width: calc(100% + 1.5rem);
            margin: -0.75rem 0 0 -0.75rem;
            margin-bottom: 1rem;
        }
        .admin-workspace__content {
            padding: 0.75rem;
        }
        .admin-page-heading {
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
        }
        .admin-page-heading__content {
            flex-basis: 100%;
        }
        .admin-page-heading--with-summary {
            flex-direction: column;
            flex-wrap: wrap;
        }
        .admin-page-heading--with-summary .admin-page-heading__content {
            flex: 0 1 100%;
            width: 100%;
        }
        .admin-office-header {
            gap: 0.5rem;
            width: 100%;
            margin: 0;
            padding: 0.75rem;
        }
        .admin-page-heading__actions {
            width: 100%;
            justify-content: center;
        }
        .admin-site-footer {
            width: calc(100% + 1.5rem);
            margin: auto -0.75rem 0;
            padding: 1rem 0.75rem;
        }
        .admin-site-footer__meta {
            text-align: center;
        }
    }
    @media (min-width: 768px) and (max-width: 991.98px) {
        body.p-3 .admin-workspace {
            width: calc(100% + 2rem);
            margin-left: -1rem;
        }
        body.p-3 .admin-site-footer {
            width: calc(100% + 2rem);
            margin-left: -1rem;
        }
    }
    @media (max-width: 991.98px) {
        .admin-workspace {
            grid-template-columns: minmax(0, 1fr);
            grid-template-rows: auto;
        }
        .admin-office-header {
            grid-column: 1;
            grid-row: 1;
        }
        .admin-global-nav {
            grid-column: 1;
            grid-row: 2;
            position: relative;
            top: auto;
            flex-direction: column;
            align-items: stretch;
            gap: 0.5rem;
            width: 100%;
            height: auto;
            max-height: none;
            overflow: visible;
            padding: 0.55rem 0.65rem;
            border: 0;
            border-bottom: 1px solid #e5ebf2;
            border-radius: 0;
        }
        .admin-global-nav__toggle {
            display: flex;
        }
        .admin-global-nav__content {
            flex: 1 1 auto;
            flex-direction: column;
            align-items: stretch;
            gap: 0.75rem;
            width: 100%;
            min-width: 0;
            display: none;
        }
        .admin-global-nav__state:checked + .admin-global-nav__toggle .bi-list {
            display: none;
        }
        .admin-global-nav__state:checked + .admin-global-nav__toggle .bi-x-lg {
            display: inline;
        }
        .admin-global-nav__state:checked ~ .admin-global-nav__content {
            display: flex;
        }
        .admin-global-nav__links {
            flex-direction: column;
            align-items: stretch;
            gap: 0.2rem;
            width: 100%;
            padding: 0.2rem 0.15rem;
        }
        .admin-global-nav__links li {
            width: 100%;
        }
        .admin-global-nav__link {
            justify-content: flex-start;
            width: 100%;
            min-height: 2.75rem;
            padding: 0.65rem 0.75rem;
            border-left: 3px solid transparent;
            border-bottom: 0;
            border-radius: 0.6rem;
            font-size: 0.82rem;
            white-space: normal;
        }
        .admin-global-nav__link[aria-current="page"] {
            border-left-color: #f79433;
        }
        .admin-global-nav__account {
            flex-direction: column;
            align-items: stretch;
            width: 100%;
            margin: 0;
            padding: 0.75rem 0 0;
            border-top: 1px solid #e5ebf2;
            border-left: 0;
        }
        .admin-global-nav__account-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .admin-page-heading {
            grid-column: 1;
            grid-row: 3;
        }
        .admin-workspace__content {
            grid-column: 1;
            grid-row: 4;
        }
        .admin-workspace--no-title .admin-global-nav {
            grid-row: 1;
        }
        .admin-workspace--no-title .admin-workspace__content {
            grid-row: 2;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .admin-global-nav__link,
        .admin-workspace__content .card,
        .admin-workspace__content .btn {
            transition: none;
        }
    }
    @media print {
        body,
        body[class] {
            padding-left: 0 !important;
            min-height: 0;
            display: block;
        }
        .admin-workspace {
            display: block;
            width: auto;
            margin: 0 0 1.5rem;
        }
        .admin-global-nav {
            display: none !important;
        }
        .admin-office-header {
            display: none !important;
        }
        .admin-page-heading {
            display: none !important;
        }
        .admin-site-footer {
            display: none !important;
        }
    }
</style>
<?php $adminWorkspaceOpen = true; ?>
<div class="admin-workspace<?= $adminPageHeading === null ? ' admin-workspace--no-title' : '' ?>">
    <?php if ($adminPageHeading !== null): ?>
        <header class="admin-office-header">
            <i class="bi bi-lightbulb-fill admin-office-header__icon" aria-hidden="true"></i>
            <p class="admin-office-header__title">Konso Zone Innovation Technology Department</p>
        </header>
    <?php endif; ?>
    <nav class="admin-global-nav no-print" aria-label="Administration navigation">
        <input class="admin-global-nav__state" type="checkbox" id="admin-navigation-toggle" aria-controls="admin-navigation-links">
        <label class="admin-global-nav__toggle" for="admin-navigation-toggle" aria-label="Toggle administration navigation">
            <i class="bi bi-list" aria-hidden="true"></i>
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </label>
        <div class="admin-global-nav__content" id="admin-navigation-links">
            <ul class="admin-global-nav__links">
                <?php foreach ($adminNavigationLinks as [$href, $label]): ?>
                    <li>
                        <?php $isWoredaWorkspaceLink = $href === 'woreda-office-portal.php' && hasRole('woreda_office'); ?>
                        <?php $isExpertsWorkspaceLink = $href === 'experts.php'
                            && hasRole('super_admin', 'office_admin')
                            && in_array($adminNavigationPage, ['experts.php', 'expert-accounts.php'], true); ?>
                        <?php $isCurrentNavigationLink = $isWoredaWorkspaceLink
                            ? $activeWoredaView === 'home'
                            : ($isExpertsWorkspaceLink || $adminNavigationPage === $href); ?>
                        <a class="admin-global-nav__link" href="<?= htmlspecialchars($isWoredaWorkspaceLink ? $href . '?view=home' : $href, ENT_QUOTES, 'UTF-8') ?>"<?= $isCurrentNavigationLink ? ' aria-current="page"' : '' ?>>
                            <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($adminNavigationBadges[$href])): ?>
                                <span class="badge bg-warning text-dark ms-auto"><?= (int) $adminNavigationBadges[$href] ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if ($isWoredaWorkspaceLink): ?>
                            <ul class="admin-global-nav__sub-links" aria-label="Woreda workspace sections">
                                <li><a class="admin-global-nav__link<?= $activeWoredaView === 'sent' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($href . '?view=sent', ENT_QUOTES, 'UTF-8') ?>"<?= $activeWoredaView === 'sent' ? ' aria-current="page"' : '' ?>>Sent to zone</a></li>
                                <li><a class="admin-global-nav__sub-link<?= $activeWoredaView === 'history' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($href . '?view=history', ENT_QUOTES, 'UTF-8') ?>"<?= $activeWoredaView === 'history' ? ' aria-current="page"' : '' ?>>Browse sent materials</a></li>
                                <li><a class="admin-global-nav__link<?= $activeWoredaView === 'received' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($href . '?view=received', ENT_QUOTES, 'UTF-8') ?>"<?= $activeWoredaView === 'received' ? ' aria-current="page"' : '' ?>>Received from zone</a></li>
                                <li>
                                    <a class="admin-global-nav__link<?= $activeWoredaView === 'help' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($href . '?view=help', ENT_QUOTES, 'UTF-8') ?>"<?= $activeWoredaView === 'help' ? ' aria-current="page"' : '' ?>>
                                        <span>Help and support</span>
                                    </a>
                                </li>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="admin-global-nav__account">
                <div class="admin-global-nav__account-actions">
                    <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light">Public Site</a>
                    <form method="POST" action="logout.php" class="m-0">
                        <?= getCSRFInput() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Sign Out</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
    <?php if ($adminPageHeading !== null && empty($adminPageHeading['hide_heading'])): ?>
        <header class="admin-page-heading<?= isset($adminPageHeading['summary']) ? ' admin-page-heading--with-summary' : '' ?>" aria-labelledby="admin-page-heading-title">
            <div class="admin-page-heading__content">
                <h1 id="admin-page-heading-title"><?= htmlspecialchars($adminPageHeading['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars($adminPageHeading['description'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php if (isset($adminPageHeading['summary'])): ?>
                <div class="admin-page-heading__summary">
                    <span class="admin-page-heading__summary-value"><?= (int) $adminPageHeading['summary']['value'] ?></span>
                    <span class="admin-page-heading__summary-label"><?= htmlspecialchars($adminPageHeading['summary']['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($adminPageHeading['actions'])): ?>
                <div class="admin-page-heading__actions">
                    <?php foreach ($adminPageHeading['actions'] as $action): ?>
                        <a
                            class="btn <?= htmlspecialchars($action['style'] ?? 'btn-light text-primary fw-bold', ENT_QUOTES, 'UTF-8') ?> rounded-pill px-4"
                            href="<?= htmlspecialchars($action['href'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= !empty($action['external']) ? 'target="_blank" rel="noopener"' : '' ?>
                        >
                            <i class="bi <?= htmlspecialchars($action['icon'], ENT_QUOTES, 'UTF-8') ?> me-1" aria-hidden="true"></i>
                            <?= htmlspecialchars($action['label'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </header>
    <?php endif; ?>
    <div class="admin-workspace__content">

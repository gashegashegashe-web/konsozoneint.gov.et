<?php
/**
 * PAGE 4: SERVICES
 * Konso Zone Innovation and Technology Office
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$selectedGroup = $_GET['group'] ?? '';
$selectedGroup = is_string($selectedGroup) ? $selectedGroup : '';
$groups = [
    'ICT & Digital Services',
    'Innovation & Technology Development',
    'Emerging Technology Services',
    'Capacity Building & Training',
    'Institutional & Community Support'
];

$serviceAreas = [
    'ICT & Digital Services' => [
        'title' => 'ICT Technical Services',
        'eyebrow' => 'Reliable Digital Infrastructure',
        'intro' => 'The Office helps public institutions assess, maintain, and improve the information and communication technology they rely on. Support is coordinated through the ICT Infrastructure Development and Management and Software and Web Development and Administration Directorates.',
        'purpose' => 'Reliable computers, printers, networks, software, websites, video conferencing systems, and information systems support daily institutional work. These technical services help identify problems, plan practical improvements, protect institutional data and backups, and maintain dependable digital operations within the Office’s mandate and available resources.',
        'audience' => 'Zonal sector departments, woreda and town public offices, schools, health facilities, and public institutions in Konso Zone seeking technical advice or support for ICT equipment, connectivity, video conferencing, software, websites, databases, or digital systems.',
        'categories_intro' => 'The Office provides practical ICT guidance and technical support to help public institutions maintain reliable, secure, and effective digital systems. Assistance is tailored to the institution\'s needs and subject to technical review and available capacity.',
        'categories' => [
            ['bi-pc-display', 'Computer, Printer, and Peripheral Maintenance', 'Diagnosis, troubleshooting, and repair for office computers, printers, photocopiers, and peripherals; data-storage verification, backed-up file protection during maintenance, safe-handling advice, and maintenance defect logging.'],
            ['bi-window-desktop', 'Software Installation, Updates, and Defect Support', 'Needs surveys, installation, upgrades, user-complaint and defect resolution, user manuals, and monitoring of externally developed software for institutional and middleware environments within approved licensing arrangements.'],
            ['bi-diagram-3', 'Networks, Internet, and Security Administration', 'Network expansion assessment, LAN, WAN, and Wi-Fi configuration, internet and server fault resolution, cable checks, antivirus updates, backups, power balancing, telecom-provider fault coordination, and draft network security policies.'],
            ['bi-camera-video', 'Video Conferencing and Audiovisual Systems', 'Planning, configuration, pre-meeting network checks, operation of cameras, microphones, displays, and room connectivity, meeting security and privacy compliance, user guidance, and preventive maintenance for virtual collaboration.'],
            ['bi-hdd-network', 'Servers, Databases, and Information Systems', 'Requirements analysis, business-process review, and technical assistance for institutional databases, servers, hosting, backups, and information protection against damage or loss, subject to access and security requirements.'],
            ['bi-globe2', 'Websites and Digital Platforms', 'Website requirements planning, design and development, content and multilingual updates, user-rights coordination, website policies and manuals, traffic and performance analytics, and protection against security threats.'],
            ['bi-clipboard-check', 'ICT Equipment Specification and Delivery Verification', 'Prepare or review technical specifications for purchased ICT and electronic equipment and verify delivered equipment against approved specifications in coordination with the responsible institution.'],
            ['bi-tools', 'ICT Support Planning and Advisory Services', 'Organize institutional ICT support plans, classify requests, conduct user-satisfaction and service-gap reviews, and advise offices on system documentation and infrastructure improvement.'],
        ],
        'services_statement' => 'Through the ICT Infrastructure Development and Management and Software and Web Development and Administration Directorates, public institutions can request institutional website planning, development, content and multilingual updates, user-rights coordination, traffic analytics, and threat protection; custom software and middleware needs assessment, defect resolution, user manuals, and monitoring of externally developed software; computer, printer, photocopier, peripheral, and data-storage troubleshooting and repair with backed-up file protection; LAN, WAN, internet, server, antivirus, backup, power-balancing, telecom-coordination, and network-security policy support; institutional video conferencing and audiovisual setup, pre-meeting checks, and virtual-meeting support across woreda, zonal, regional, and partner offices; institutional information-system requirements analysis, user-satisfaction reviews, and ICT support planning; and technical specification preparation and delivery verification for purchased ICT and electronic equipment. Support scope and timing are confirmed after technical review and within available capacity.',
        'delivery' => [
            ['1', 'Describe the equipment and need', 'Provide the institution, equipment type and location, intended use, and whether help is needed before purchase, during specification preparation, or after delivery for specification-based checking.'],
            ['2', 'Review the request', 'The Office considers the requested scope, available expertise, approved specifications, procurement or site requirements, and any required authorization.'],
            ['3', 'Coordinate an appropriate assessment', 'Where suitable, the Office provides purchasing awareness, prepares or reviews specifications, checks delivered equipment against approved requirements, or connects the institution with qualified professionals or the relevant authority.'],
            ['4', 'Confirm findings and next steps', 'Specification observations, purchase guidance, assessment findings, referrals, follow-up, and timing are agreed with the institution and the authorized service provider.'],
            ['1', 'Submit a request', 'Describe the affected equipment, system, service, or location and provide a contact person.'],
            ['2', 'Assess the need', 'The Office reviews the request and may ask for technical details, an institutional contact, or a site assessment.'],
            ['3', 'Agree on next steps', 'Support, referrals, timing, and any resource requirements are confirmed with the requesting institution.'],
            ['4', 'Provide follow-up', 'The Office coordinates the agreed advice or technical assistance and records relevant follow-up.'],
        ],
        'outcomes' => [
            'More reliable use of institutional ICT equipment, backups, and information systems.',
            'Clearer technical specifications and better-informed infrastructure and procurement decisions.',
            'Dependable network connectivity, video conferencing, and timely defect or fault resolution.',
            'Secure, accessible digital services and software better aligned with institutional needs.',
        ],
        'conclusion' => 'For technical support, submit a service request with the affected system, location, and a clear description of the issue. The Office will review the request and confirm the support that can be provided.',
    ],
    'Emerging Technology Services' => [
        'title' => 'Equipment Evaluation, Clean Technology & Radiation Safety',
        'eyebrow' => 'Technical Evaluation, Clean Energy, and Safe Equipment Use',
        'intro' => 'The Office helps institutions prepare and understand technical specifications for electronic equipment, build awareness of what to consider before purchasing, and check delivered equipment against approved specifications. It also coordinates radiation-safety notifications and assessments with authorized regulators and provides consultation on appropriate clean and renewable-energy technologies such as solar water pumping.',
        'purpose' => 'Clear specifications and informed purchasing awareness help institutions select suitable equipment and avoid unsuitable or non-compliant purchases. Specification-based evaluation supports delivery verification, regulatory radiation-safety coordination, and practical renewable-energy assessments, helping institutions and rural communities make safe, cost-effective technology decisions within the Office’s mandate, partnerships, and available resources.',
        'audience' => 'Public institutions, health facilities, schools, rural communities, agricultural and water cooperatives, and organizations seeking equipment specification, technical evaluation, radiation-safety referral, or solar and clean-energy consultation.',
        'categories' => [
            ['bi-clipboard-check', 'Electronics Specification and Purchasing Awareness', 'Prepare or review technical specifications, explain key technical requirements to buyers, and raise awareness of quality, compatibility, warranty, safety, serviceability, and delivery considerations before institutions purchase electronic equipment, subject to procurement rules and available expertise.'],
            ['bi-clipboard-check', 'Specification-Based Electronics Evaluation', 'Check delivered or proposed electronic equipment against approved specifications, verify required features and quantities, document mismatches or defects, and support technical comparison, subject to procurement rules and available expertise.'],
            ['bi-shield-check', 'Radiation Safety Notification and Medical Imaging Assessment', 'Coordinate radiation-safety notification, licensing referrals, and equipment-quality review requests for X-ray, fluoroscopy (live X-ray), and CT equipment with qualified professionals and authorized regulatory bodies.'],
            ['bi-heart-pulse', 'Ultrasound Equipment Performance Review', 'Coordinate equipment performance or maintenance assessment for ultrasound (sonography) systems. Ultrasound uses sound waves and is not an ionizing-radiation device.'],
            ['bi-sun-fill', 'Renewable Energy and Appropriate Clean Technology Consultation', 'Technical assessment, sizing, feasibility review, and equipment specification for solar power, solar water-pumping irrigation systems, and bio-energy solutions for rural kebeles, clinics, schools, and cooperatives.'],
        ],
        'delivery' => [
        ],
        'outcomes' => [
            'Clearer, purpose-based technical specifications for electronic equipment purchases.',
            'Greater awareness of technical, quality, safety, compatibility, and service requirements before buying.',
            'More reliable verification that delivered electronics match approved specifications.',
            'Practical sizing and feasibility guidance for solar water pumping and clean-energy installations.',
            'Appropriate notification and regulatory referral for radiation-safety review of medical imaging equipment.',
            'Clear distinction between ionizing-radiation checks and ultrasound equipment performance review.',
        ],
        'guidance_note' => 'X-ray, fluoroscopy, and CT equipment use ionizing radiation and must be assessed by qualified, authorized professionals where required. The Office does not issue regulatory approvals or replace required inspection, testing, calibration, or certification. Ultrasound (sonography) uses sound waves, not ionizing radiation.',
        'conclusion' => 'Submit a service request with the equipment or site type, intended use, make and model if known, location, institution, and whether support is needed for specification preparation, purchasing awareness, specification-based checking, or an authorized assessment. Do not include patient-identifiable information. The Office will review the request and confirm whether it can provide technical guidance or coordinate an appropriate referral.',
    ],
    'Innovation & Technology Development' => [
        'title' => 'Digital Development and Innovation',
        'eyebrow' => 'Digital Solutions for Local Development',
        'intro' => 'The Office supports public institutions, researchers, innovators, and entrepreneurs in exploring digital and technology solutions for local needs. Through software development, research coordination, innovation support, and technology transfer, this work contributes to Ethiopia’s broader digital transformation and innovation priorities while remaining grounded in Konso Zone’s institutional and community context. Support depends on the Office’s mandate, technical feasibility, partnerships, and available resources.',
        'purpose' => 'The purpose of Digital Development and Innovation is to apply technology, research, and creative problem-solving to clearly defined institutional and community needs. The Office encourages responsible digital transformation, indigenous and appropriate technology development and adaptation, stronger links between research institutions and industry, and collaboration that transforms local ideas into practical products and services.',
        'audience' => 'Zonal and woreda public institutions, local inventors and innovators, university and TVET researchers, schools, community groups, industry and enterprise partners, and youth entrepreneurs seeking guidance or coordination on digital and technology ideas.',
        'audience_items' => [
            'Zonal and woreda public institutions',
            'Local inventors and innovators',
            'University and TVET researchers',
            'Schools and community groups',
            'Industry and enterprise partners',
            'Youth entrepreneurs seeking digital and technology guidance',
        ],
        'objectives_statement' => 'Digital Development and Innovation aims to identify local institutional and community needs, support appropriate software and digital-government solutions, promote responsible innovation, indigenous technology improvement, and applied research, strengthen research-industry and academic collaboration, monitor science and technology initiatives, and help transfer and commercialize useful technologies within the Office’s mandate and available resources.',
        'categories' => [
            ['bi-code-slash', 'Software and Application Development', 'Scope websites, web and mobile applications, customized software, and database solutions around user and institutional requirements. Where appropriate, support may include process automation and digital tools for service delivery; implementation depends on technical review and available capacity.'],
            ['bi-building-gear', 'Digital Transformation and E-Government', 'Review opportunities to digitize institutional processes, support paper-light or paperless workflows, improve electronic document and information management, and plan electronic public services. Platform integration and service changes must be coordinated with the institutions responsible for those systems.'],
            ['bi-cpu', 'Emerging Technologies and Artificial Intelligence', 'Build awareness and explore needs-led uses of artificial intelligence, Internet of Things (IoT), data analytics, and other emerging technologies, including their potential to inform decisions. Research or pilot concepts should consider suitability, data protection, safety, and the expertise and resources required before implementation.'],
            ['bi-lightbulb', 'Innovation and Technology Development', 'Identify local innovation opportunities and support inventors in documenting ideas, improving indigenous technologies, exploring prototypes, and considering intellectual-property and patent pathways with relevant institutions and expertise.'],
            ['bi-grid-3x3-gap', 'Digital Solutions for Development Sectors', 'Explore potential digital applications for agriculture and livestock, education and TVET, health, water and the environment, local business and trade, and smart-community development. Needs are considered with the relevant sector institutions; no deployment is implied without assessment and agreement.'],
            ['bi-arrow-left-right', 'Research, Development and Technology Transfer', 'Help identify local research needs, connect applied research with practical challenges, strengthen research-industry links, and encourage knowledge sharing, technology adaptation, transfer, and commercialization with relevant institutions and contributors.'],
            ['bi-rocket-takeoff', 'Digital Entrepreneurship and Startup Support', 'Provide initial guidance for technology-based business ideas, youth-led innovation, and digital entrepreneurship. Support can include clarifying the problem and value proposition and identifying possible incubators, mentors, stakeholders, or opportunities; funding or incubation is not guaranteed.'],
        ],
        'services_statement' => 'The Office can provide needs-led support for concept papers, software usage-policy studies, system analysis and design, websites, web and mobile applications, middleware, customized software, databases, workflow automation, and monitoring of externally developed software; institutional digitization, electronic records workflows, and e-government planning; responsible exploration of AI, IoT, and data analytics; local innovation, indigenous technology improvement, appropriate technology adoption, invention documentation, intellectual-property protection guidance, EIPA patent-pathway referrals, prototype scoping, technology transfer, and commercialization pathways that transform ideas and research outputs into practical products and services; digital solutions for agriculture, education, health, water, environment, trade, and community needs; applied research, research-industry and university/TVET collaboration, initiative monitoring, and knowledge sharing; and early guidance for youth-led startups and digital entrepreneurship. Patent examination and grant decisions remain with the competent intellectual-property authority. The scope of each request depends on assessment, the Office’s mandate, expertise, partnerships, and available resources.',
        'activities_statement' => 'The Office works with institutions, researchers, industry actors, and community contributors to survey local needs, prepare concept papers, assess technical feasibility, and monitor science, technology, and innovation initiatives. It provides guidance on innovation ideas, documenting and improving indigenous technologies, identifying and adopting appropriate technologies, intellectual-property protection and EIPA patent pathways, prototype scoping, applied research, and knowledge sharing. Where appropriate, it strengthens collaboration among public offices, universities, TVET institutions, research centers, enterprises, and innovators to translate research outputs into practical local solutions; patentability decisions, legal representation, and patent grants remain with the competent authority and qualified professionals.',
        'contributions_intro' => 'The value of each initiative depends on local needs, evidence, technical suitability, and the participation of responsible institutions and users. Potential contributions include:',
        'delivery' => [
            ['1', 'Describe a need or idea', 'Explain the local challenge, intended users, and the outcome being considered.'],
            ['2', 'Review context and feasibility', 'Discuss the institutional or community setting, relevant information, technical needs, risks, and available capabilities.'],
            ['3', 'Agree on a practical pathway', 'Possible next steps may include planning, research, prototype assessment, technology adaptation, collaboration, or referral.'],
            ['4', 'Share learning and follow up', 'Where agreed and appropriate, review progress, gather feedback, and document lessons to inform next steps.'],
        ],
        'outcomes' => [
            'More clearly defined digital and technology priorities for local institutions and communities.',
            'Better-informed choices about technology adoption, adaptation, and ongoing support needs.',
            'Stronger connections between research, local ideas, technical expertise, and practical development challenges.',
            'Opportunities to improve institutional workflows and public-service access through appropriate digital approaches.',
            'Greater visibility and documentation of locally developed ideas and lessons that may support future innovation.',
            'Potential for responsible technology-based enterprise and solutions that contribute to sustainable local development.',
        ],
        'conclusion' => 'Institutions, researchers, innovators, entrepreneurs, and community stakeholders are invited to share a clearly described need, research question, or technology idea. The Office can discuss its relevance, possible next steps, and appropriate coordination or referral within its mandate and available resources.',
    ],
    'Capacity Building & Training' => [
        'title' => 'Training and Capacity Building',
        'eyebrow' => 'Skills and Institutional Capacity',
        'intro' => 'The Office assesses human-resource and institutional capacity gaps across zonal, woreda, and town offices and coordinates practical ICT training, professional skills development, national digital-skills initiatives, university and TVET knowledge transfer, and supervised student apprenticeship placements.',
        'purpose' => 'Strengthening human-resource skills and institutional performance enables public offices, professionals, educators, youth, and communities to use science, technology, research, and digital systems effectively. Within its mandate and available capacity, the Office delivers tailored ICT, software, and equipment training, supports woreda-level technology offices, facilitates academic and research collaboration, and hosts supervised student industrial-training placements.',
        'audience' => 'Zonal and woreda public employees, woreda Innovation and Technology offices, schools, TVET and university students, youth and community participants, and local institutions seeking capacity-gap assessments, ICT training, knowledge transfer, or supervised industrial-training placements.',
        'training_topics' => [
            'Basic computer skills',
            'Microsoft Office applications',
            'Social media handling',
            'Email and mailing systems',
            'Web development',
            'Emerging technology awareness',
            'Innovation skills and practice',
        ],
        'categories' => [
            ['bi-person-workspace', 'Digital Literacy and Computer Skills', 'Foundational and progressive skill-building in computer use, office productivity, file management, online safety, and digital communication. More advanced topics depend on identified needs and available expertise.'],
            ['bi-code-square', 'Software, Website, and System User Training', 'Needs-based training, operating guidelines, and user manuals for institutional software, websites, databases, video conferencing, and e-government platforms.'],
            ['bi-router', 'Networking and Equipment Safe-Use Awareness', 'Practical guidance on basic network concepts, ICT equipment handling, preventive care, data-backup awareness, and recognizing common technical issues.'],
            ['bi-building-gear', 'Institutional and Woreda Capacity Support', 'Identifying institutional and human-resource capacity gaps and providing technical and professional support to zonal, woreda, and town-level innovation and technology offices.'],
            ['bi-code-slash', 'National Digital Skills and Coding Initiatives', 'Guidance and participation support for national and regional skills programs such as the Five Million Ethiopian Coders initiative, youth coding, and emerging technology awareness including AI.'],
            ['bi-easel2', 'Workshops, Knowledge Transfer, and Academic Collaboration', 'Coordinated seminars, practical demonstrations, and technology or knowledge-transfer activities with universities, TVET institutions, research centers, and professional associations.'],
            ['bi-briefcase', 'Student Apprenticeship and Industrial Training', 'Students may apply online for a supervised placement related to their studies. Applications are reviewed with the student’s institution and are subject to supervision, available placement capacity, and an agreed training plan.', 'student-apprenticeship-industrial-training'],
        ],
        'services_statement' => 'Public institutions, woreda offices, professionals, youth, community participants, and students can request institutional and human-resource science, technology, and ICT capacity-gap assessments; technical and capacity support for woreda and town Innovation and Technology offices; foundational and progressive training in computer use, office productivity, safe equipment handling, preventive care, and online safety; tailored user training, operating guidelines, and manuals for institutional software, websites, databases, video conferencing, and e-government systems; guidance on national digital-skills initiatives such as the Five Million Ethiopian Coders program and emerging technologies including AI; workshops, demonstrations, and knowledge-transfer sessions coordinated with universities, TVET institutions, research centers, and professional associations; and supervised student apprenticeship and industrial-training placements subject to institutional coordination and supervision capacity.',
        'delivery' => [
            ['1', 'Submit a training request or student application', 'Describe the learning goals, capacity gap, participant group, and preferred timing; student applicants also provide their institution and study details.'],
            ['2', 'Review the request', 'The Office assesses the request and, for student placements or joint workshops, may coordinate with the educational institution or partner office.'],
            ['3', 'Agree on a suitable plan', 'Topics, schedule, supervision, and practical requirements are confirmed according to available capacity.'],
            ['4', 'Complete and follow up', 'Agreed learning activities are delivered and outcomes or next steps are reviewed with participants.'],
        ],
        'outcomes' => [
            'Stronger human-resource competence and institutional capacity across zonal and woreda offices.',
            'Improved confidence using computers, institutional software, video conferencing, and online services.',
            'Broader youth and civil-servant participation in coding and national digital-skills initiatives.',
            'Closer knowledge and technology transfer with universities, TVET institutions, and research centers.',
            'Practical, supervised workplace exposure for students whose placements are approved.',
        ],
        'conclusion' => 'Institutions, woreda offices, and community groups can request ICT capacity-gap assessments, tailored training, or workshops by describing the topic, participants, and preferred schedule, while TVET, college, and university students can apply online for a supervised industrial placement; all arrangements depend on review and available capacity.',
    ],
    'Institutional & Community Support' => [
        'title' => 'Specific Digital Support',
        'eyebrow' => 'Guidance for Digital Access',
        'intro' => 'The Office provides practical guidance to help residents, students, public employees, and institutions across woredas, kebeles, schools, and health facilities navigate official digital initiatives, online forms, and public-facing electronic services such as Ethiopian e-Services, MESOB, and Fayda Digital ID.',
        'purpose' => 'Online systems make public services, identity guidance, and learning platforms easier to reach, but users may need help understanding the steps or resolving basic access difficulties. This support builds users’ confidence while respecting privacy, account security, and the authority of the institutions that operate each service.',
        'audience' => 'Residents, students, public employees, community organizations, kebele and woreda offices, schools, health facilities, and local institutions seeking practical guidance with digital access or online public services.',
        'categories' => [
            ['bi-ui-checks', 'Online Forms and Applications', 'Guidance on understanding online forms, preparing required information, and navigating application or registration steps.'],
            ['bi-building-check', 'e-Services and MESOB Public-Service Guidance', 'Basic help locating and navigating official local, regional, and national digital public services—including Ethiopian e-Services (eservices.gov.et) and MESOB one-stop service guidance—with referrals to the responsible authority when needed.'],
            ['bi-file-earmark-text', 'Electronic Forms and Documents', 'Practical assistance understanding electronic documents, common file formats, and how to prepare or submit digital documentation.'],
            ['bi-mortarboard', 'Online Learning and Digital Skills Platforms', 'General navigation and registration help for education and digital-skills platforms, including the Five Million Ethiopian Coders program, access steps, and common user difficulties.'],
            ['bi-person-vcard', 'Fayda Digital Identity Service Guidance', 'Information on how to locate authorized Fayda National Digital ID registration, verification, and support channels; identity registration, verification, and approval remain with the responsible authority.'],
            ['bi-chat-dots', 'Institutional Systems and Remote Collaboration Access', 'Basic user help accessing institutional websites, digital communication channels, and approved video-conference or remote-meeting sessions.'],
        ],
        'services_statement' => 'Residents, students, public employees, and institutions across woredas, kebeles, schools, and health facilities can get practical, privacy-aware guidance on understanding and completing online forms and applications; locating and using official public-facing digital platforms including Ethiopian e-Services and MESOB one-stop service information; preparing electronic documents and common file formats; navigating online learning platforms and registration steps for initiatives such as the Five Million Ethiopian Coders program; finding authorized Fayda National Digital ID registration and verification channels; and accessing institutional websites, digital communication tools, and approved remote or video-conference meetings. Account approvals, identity decisions, and private credential entry remain solely with the user and the responsible authority.',
        'delivery' => [
            ['1', 'Explain where help is needed', 'Identify the platform or service and describe the step or technical difficulty without sharing private credentials.'],
            ['2', 'Receive practical guidance', 'The Office provides general navigation or basic technical guidance within its remit and available capacity.'],
            ['3', 'Use official support channels', 'Issues requiring account changes, identity decisions, eligibility checks, or service approval are referred to the responsible authority.'],
            ['4', 'Protect your information', 'Users remain in control of their accounts and must enter passwords and verification codes themselves through official channels.'],
        ],
        'outcomes' => [
            'Greater confidence locating and navigating official digital information and services.',
            'Fewer basic barriers when using online forms and electronic documents.',
            'Improved understanding of where to seek authorized help for account or service decisions.',
            'Safer use of digital platforms through privacy-aware guidance.',
        ],
        'guidance_note' => 'For your security, do not share passwords, one-time verification codes, or other private account credentials in a service request. The Office does not issue digital identities or make decisions on behalf of external platforms.',
        'conclusion' => 'If you need help accessing an online service or institutional system, submit a request describing the platform and the step where you need guidance. Do not include passwords or verification codes.',
    ],
];

$serviceImages = [
    'ICT & Digital Services' => [
        'src' => 'images/Home Hero/Hard wore repair.jpg',
        'alt' => 'ICT equipment repair and technical support',
    ],
    'Innovation & Technology Development' => [
        'src' => 'images/intiative/mesobb2.png',
        'alt' => 'Digital innovation initiative',
    ],
    'Emerging Technology Services' => [
        'src' => 'images/Home Hero/Hard wore repair.jpg',
        'alt' => 'Technical evaluation of electronic equipment',
    ],
    'Capacity Building & Training' => [
        'src' => 'images/Home Hero/Civil Servant Literacy Training Session.jpg',
        'alt' => 'Civil servants taking part in digital skills training',
    ],
    'Institutional & Community Support' => [
        'src' => 'images/intiative/national fayda.jpg',
        'alt' => 'Digital identity service information',
    ],
];

$pageContent = $serviceAreas[$selectedGroup] ?? null;
$isIctServices = $selectedGroup === 'ICT & Digital Services';
$isInnovationServices = $selectedGroup === 'Innovation & Technology Development';
$isEmergingTechnologyServices = $selectedGroup === 'Emerging Technology Services';
$isTrainingServices = $selectedGroup === 'Capacity Building & Training';
$isSupportServices = $selectedGroup === 'Institutional & Community Support';
$hasIctServicePresentation = $isIctServices
    || $selectedGroup === 'Capacity Building & Training'
    || $selectedGroup === 'Institutional & Community Support';
$serviceHeroVariants = [
    'ICT & Digital Services' => 'ict',
    'Innovation & Technology Development' => 'innovation',
    'Emerging Technology Services' => 'default',
    'Capacity Building & Training' => 'training',
    'Institutional & Community Support' => 'support',
];
$serviceHeroVariant = $serviceHeroVariants[$selectedGroup] ?? 'default';
$serviceHeroImage = $serviceImages[$selectedGroup] ?? [
    'src' => 'images/Home Hero/Civil Servant Literacy Training Session.jpg',
    'alt' => 'Civil servants participating in technology training',
];
$serviceHeroImageUrl = BASE_URL . str_replace('%2F', '/', rawurlencode($serviceHeroImage['src']));
$serviceGalleryImages = $isInnovationServices
    ? [
        ['path' => 'images/intiative/mesobb2.png', 'alt' => 'Digital innovation initiative'],
        ['path' => 'images/intiative/mesob3.png', 'alt' => 'MESOB digital public services initiative'],
        ['path' => 'images/intiative/mesob5.png', 'alt' => 'Digital services and innovation initiative'],
        ['path' => 'images/intiative/national fayda.jpg', 'alt' => 'National digital identity service'],
        ['path' => 'images/intiative/ethiocoders1.png', 'alt' => 'Digital skills and technology innovation program'],
    ]
    : [
        ['path' => 'images/Home Hero/Hard wore repair.jpg', 'alt' => 'Computer hardware repair and technical support'],
        ['path' => 'images/Home Hero/software instalation.jpg', 'alt' => 'Software installation and configuration'],
        ['path' => 'images/Home Hero/student aparantship practice.jpg', 'alt' => 'Students gaining practical technology experience'],
        ['path' => 'images/Home Hero/Civil Servant Literacy Training Session.jpg', 'alt' => 'Civil servants participating in digital skills training'],
        ['path' => 'images/alignment/office suport.jpg', 'alt' => 'Technical support for a public office'],
    ];
$pageTitle = $pageContent['title'] ?? 'Services and Support Areas';
$db = getDB();

$sql = "SELECT * FROM services WHERE status = 'active'";
$params = [];
if (!empty($selectedGroup) && in_array($selectedGroup, $groups)) {
    $sql .= " AND category_group = :grp";
    $params[':grp'] = $selectedGroup;
}
$sql .= " ORDER BY sort_order ASC, title ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();
$serviceIdsBySlug = array_column($services, 'id', 'slug');
$placementRequestUrl = BASE_URL . 'service_request.php';
if (isset($serviceIdsBySlug['student-apprenticeship-industrial-training'])) {
    $placementRequestUrl .= '?service_id=' . (int)$serviceIdsBySlug['student-apprenticeship-industrial-training'];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="service-page-hero service-page-hero--<?= htmlspecialchars($serviceHeroVariant, ENT_QUOTES, 'UTF-8') ?>"<?php if ($isInnovationServices): ?> style="--service-hero-image: url('<?= htmlspecialchars($serviceHeroImageUrl, ENT_QUOTES, 'UTF-8') ?>')"<?php endif; ?> aria-labelledby="service-page-heading">
    <div class="container">
        <div class="service-page-hero-layout<?= $isInnovationServices ? ' service-page-hero-layout--background' : '' ?>">
            <div class="service-page-hero-content">
                <h1 id="service-page-heading"><?= htmlspecialchars($pageContent['title'] ?? 'Services and Support Areas', ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="service-page-hero-intro"><?= htmlspecialchars(
                    $pageContent['intro'] ?? 'Explore the Office’s service areas in ICT, digital development, innovation, training, and practical support for accessing digital services.',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?></p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-warning rounded-pill px-4 py-2 fw-bold" href="<?= BASE_URL ?>service_request.php">
                        <i class="bi bi-send me-1" aria-hidden="true"></i> Submit a Service Request
                    </a>
                    <?php if ($isTrainingServices): ?>
                        <a class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold" href="<?= htmlspecialchars($placementRequestUrl, ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-briefcase me-1" aria-hidden="true"></i> Apply for Student Placement
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!$isInnovationServices): ?>
                <div class="service-page-hero-media">
                    <img src="<?= htmlspecialchars($serviceHeroImageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($serviceHeroImage['alt'], ENT_QUOTES, 'UTF-8') ?>" fetchpriority="high">
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="container py-5">
    <?php if ($pageContent): ?>
        <section class="mb-5 mx-2 mx-md-3" aria-labelledby="service-purpose-heading">
            <div class="row g-4">
                <div class="<?= $isInnovationServices ? 'col-lg-8' : 'col-lg-8' ?>" style="flex-basis: 77.5%; max-width: 77.5%;">
                    <article class="card h-100 border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                        <?php if (!$hasIctServicePresentation && !$isInnovationServices && !$isEmergingTechnologyServices): ?>
                            <span class="section-badge">Purpose and Importance</span>
                        <?php endif; ?>
                        <?php if ($isInnovationServices): ?>
                            <h2 class="h3 fw-bold text-navy mt-2" id="service-purpose-heading">How Digital Development and Innovation supports local needs</h2>
                            <p class="text-muted mb-3"><?= htmlspecialchars($pageContent['purpose'], ENT_QUOTES, 'UTF-8') ?></p>
                            <h3 class="h5 fw-bold text-navy mb-2">What this service area aims to advance</h3>
                            <p class="text-muted mb-0"><?= htmlspecialchars($pageContent['objectives_statement'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php else: ?>
                            <h2 class="h3 fw-bold text-navy <?= $hasIctServicePresentation ? '' : 'mt-2' ?>" id="service-purpose-heading">How this service supports the Office’s work</h2>
                            <p class="text-muted mb-0"><?= htmlspecialchars($pageContent['purpose'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </article>
                </div>
                <div class="col-lg-4 ms-lg-3" style="flex-basis: 20%; max-width: 20%;">
                    <article class="card border-0 rounded-4 p-3 bg-primary text-white shadow-lg overflow-hidden" style="box-shadow: 0 14px 28px rgba(13, 110, 253, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.22);">
                        <h2 class="h5 fw-bold mb-2 text-nowrap"><?= $isTrainingServices ? 'Training topics' : 'Who can benefit' ?></h2>
                        <?php if ($isTrainingServices && !empty($pageContent['training_topics'])): ?>
                            <ul class="small mb-0 ps-3" style="color: rgba(255, 255, 255, 0.88);">
                                <?php foreach ($pageContent['training_topics'] as $trainingTopic): ?>
                                    <li class="mb-1">
                                        <a class="text-white text-decoration-underline" href="<?= BASE_URL ?>service_request.php?service_id=<?= (int)($serviceIdsBySlug['digital-skills-ict-capacity-building'] ?? 6) ?>&amp;topic=<?= urlencode($trainingTopic) ?>">
                                            <?= htmlspecialchars($trainingTopic, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php elseif (!empty($pageContent['audience_items'])): ?>
                            <ul class="small mb-0 ps-3" style="color: rgba(255, 255, 255, 0.88);">
                                <?php foreach ($pageContent['audience_items'] as $audienceItem): ?>
                                    <li class="mb-1"><?= htmlspecialchars($audienceItem, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="small mb-0 text-break" style="color: rgba(255, 255, 255, 0.88);"><?= htmlspecialchars($pageContent['audience'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </article>
                </div>
            </div>
        </section>

        <?php if ($isIctServices): ?>
        <div class="row g-4 align-items-start mb-5">
            <div class="col-lg-9" style="flex-basis: 81.25%; max-width: 81.25%;">
        <?php endif; ?>
        <?php if (!$isTrainingServices && !$isSupportServices): ?>
        <section class="mb-5 mx-3 mx-md-4 <?= $isInnovationServices ? 'mt-5' : '' ?>" aria-labelledby="service-categories-heading">
            <div class="mb-4 <?= $hasIctServicePresentation ? 'text-center' : '' ?>">
                <?php if (!$hasIctServicePresentation && !$isInnovationServices && !$isEmergingTechnologyServices): ?>
                    <span class="section-badge">Service Categories</span>
                <?php endif; ?>
                <h2 class="section-title <?= $hasIctServicePresentation ? 'text-center' : ($isInnovationServices ? '' : 'mt-2') ?>" id="service-categories-heading"><?= $isInnovationServices ? 'What services you can get from us' : 'Ways the Office can help' ?></h2>
            </div>
            <?php if ($isInnovationServices): ?>
                <p class="text-secondary fs-5 mb-0"><?= htmlspecialchars($pageContent['services_statement'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($isEmergingTechnologyServices): ?>
                <div class="text-secondary fs-5 mx-2 mx-md-3">
                    <?php foreach ($pageContent['categories'] as [$icon, $title, $description]): ?>
                        <p class="mb-2"><strong class="text-navy"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <?php if (!empty($pageContent['categories_intro'])): ?>
                    <p class="text-secondary fs-5 mb-2 ms-3 ms-md-4"><?= htmlspecialchars($pageContent['categories_intro'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($isIctServices): ?>
                    <div class="text-secondary fs-5 ms-3 ms-md-4">
                        <?php foreach ($pageContent['categories'] as [$icon, $title, $description]): ?>
                            <p class="mb-2"><strong class="text-navy"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($pageContent['categories'] as [$icon, $title, $description]): ?>
                            <div class="col-md-6 col-xl-4">
                                <article class="card card-hover h-100 border-0 shadow-sm rounded-4 p-4 bg-white">
                                    <span class="icon-box-lg bg-primary bg-opacity-10 text-primary mb-3"><i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?> fs-3" aria-hidden="true"></i></span>
                                    <h3 class="h5 fw-bold text-navy"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p class="text-muted small mb-0"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ($isIctServices): ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($isInnovationServices): ?>
            <section class="my-5 mx-3 mx-md-4" aria-labelledby="innovation-activities-heading">
                <div class="mb-3">
                    <h2 class="section-title mt-2" id="innovation-activities-heading">Key Activities and Institutional Support Functions</h2>
                </div>
                <p class="text-secondary fs-5 mb-0"><?= htmlspecialchars($pageContent['activities_statement'], ENT_QUOTES, 'UTF-8') ?></p>
            </section>
        <?php endif; ?>

        <section class="<?= $isIctServices ? 'mb-0' : 'mb-5' ?>" aria-labelledby="service-delivery-heading">
            <div class="mb-4 <?= ($hasIctServicePresentation || $isInnovationServices) ? 'text-center' : '' ?>">
                <?php if (!$hasIctServicePresentation && !$isEmergingTechnologyServices): ?>
                    <span class="section-badge">Service Delivery</span>
                <?php endif; ?>
                <?php if (!$isEmergingTechnologyServices): ?>
                    <h2 class="section-title <?= ($hasIctServicePresentation || $isInnovationServices) ? 'text-center' : 'mt-2' ?>" id="service-delivery-heading">What to expect</h2>
                <?php endif; ?>
            </div>
            <div class="row <?= $isIctServices ? 'g-3' : 'g-4' ?>">
                <?php foreach ($pageContent['delivery'] as [$number, $title, $description]): ?>
                    <div class="<?= $isInnovationServices ? 'col-md-6 col-xl-3' : ($isIctServices ? 'col-md-6 col-xl-3' : 'col-md-6 col-xl-3') ?>">
                        <article class="card h-100 border-0 shadow-sm rounded-4 <?= $isInnovationServices ? 'px-2 py-2' : 'p-4' ?> bg-white <?= $hasIctServicePresentation ? 'text-center' : '' ?>">
                            <?php if (!$isEmergingTechnologyServices): ?>
                                <span class="badge rounded-pill bg-warning text-dark px-2 py-1 small <?= $hasIctServicePresentation ? 'align-self-center' : 'align-self-start' ?> <?= $isInnovationServices ? 'mb-1' : 'mb-3' ?>"><?= htmlspecialchars($number, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <h3 class="h6 fw-bold text-navy"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-muted small mb-0"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($isEmergingTechnologyServices): ?>
            <div class="row g-4 mb-5 mx-1 mx-md-2">
                <div class="col-lg-9" style="flex-basis: 72.5%; max-width: 72.5%;">
                    <section aria-labelledby="service-outcomes-heading">
                        <h2 class="h3 fw-bold text-navy mt-2 mb-3" id="service-outcomes-heading">Useful, locally grounded outcomes</h2>
                        <p class="text-secondary fs-5 mb-0"><?= htmlspecialchars(implode(' ', $pageContent['outcomes']), ENT_QUOTES, 'UTF-8') ?></p>
                    </section>
                </div>
                <?php if (!empty($pageContent['guidance_note'])): ?>
                    <div class="col-lg-3" style="flex-basis: 27.5%; max-width: 27.5%;">
                        <aside class="alert alert-info border-0 rounded-4 h-auto mb-0 p-3 text-break" role="note">
                            <i class="bi bi-shield-lock-fill me-2"></i><?= htmlspecialchars($pageContent['guidance_note'], ENT_QUOTES, 'UTF-8') ?>
                        </aside>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif (!$hasIctServicePresentation && !$isInnovationServices): ?>
            <section class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-light mb-5" aria-labelledby="service-outcomes-heading">
                <div class="row g-4">
                    <div class="col-lg-4">
                        <span class="section-badge"><?= $isInnovationServices ? 'Expected Contributions' : 'Expected Benefits' ?></span>
                        <h2 class="h3 fw-bold text-navy mt-2" id="service-outcomes-heading"><?= $isInnovationServices ? 'Potential Contributions to Local Development and Digital Transformation' : 'Useful, locally grounded outcomes' ?></h2>
                        <p class="text-muted mb-0"><?= htmlspecialchars($pageContent['contributions_intro'] ?? 'The specific outcome depends on the request, institutional context, and support available.', ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="col-lg-8">
                        <ul class="list-unstyled row g-3 mb-0">
                            <?php foreach ($pageContent['outcomes'] as $outcome): ?>
                                <li class="col-md-6 d-flex align-items-start gap-2">
                                    <i class="bi bi-check-circle-fill text-success mt-1" aria-hidden="true"></i>
                                    <span class="text-secondary"><?= htmlspecialchars($outcome, ENT_QUOTES, 'UTF-8') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </section>
        <?php endif; ?>

    <?php else: ?>
        <section class="mb-5" aria-labelledby="service-areas-heading">
            <div class="home-section-heading mb-4">
                <span class="section-badge">Office Service Areas</span>
                <h2 class="section-title mt-2" id="service-areas-heading">Support for institutional and community needs</h2>
                <p>Choose an area to learn about its purpose, service categories, beneficiaries, delivery approach, and expected outcomes.</p>
            </div>
            <div class="row g-4">
                <?php foreach ($serviceAreas as $group => $area): ?>
                    <div class="col-md-6">
                        <a class="card card-hover h-100 border-0 shadow-sm rounded-4 p-4 bg-white text-decoration-none" href="<?= BASE_URL ?>services.php?group=<?= urlencode($group) ?>">
                            <?php $areaImageUrl = BASE_URL . str_replace('%2F', '/', rawurlencode($serviceImages[$group]['src'])); ?>
                            <img class="service-area-card-image mb-4" src="<?= htmlspecialchars($areaImageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($serviceImages[$group]['alt'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <span class="icon-box-lg bg-primary bg-opacity-10 text-primary mb-3"><i class="bi <?= htmlspecialchars($area['categories'][0][0], ENT_QUOTES, 'UTF-8') ?> fs-3" aria-hidden="true"></i></span>
                            <h3 class="h4 fw-bold text-navy"><?= htmlspecialchars($area['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-muted small mb-0"><?= htmlspecialchars($area['intro'], ENT_QUOTES, 'UTF-8') ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($pageContent['services_statement']) && !$isInnovationServices && !$isEmergingTechnologyServices): ?>
        <section class="my-5 mx-3 mx-md-4" aria-labelledby="services-statement-heading">
            <div class="mb-4 text-center">
                <h2 class="section-title" id="services-statement-heading">What services you can get from us</h2>
            </div>
            <p class="text-secondary fs-5 mb-0"><?= htmlspecialchars($pageContent['services_statement'], ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    <?php elseif ($isEmergingTechnologyServices): ?>
        <section class="mb-5" aria-labelledby="emerging-technology-services-heading">
            <div class="mb-4 text-center">
                <h2 class="section-title" id="emerging-technology-services-heading">Request Specification, Equipment, or Safety Coordination</h2>
                <p class="text-muted mb-4">Request support for computer and other device specifications, equipment evaluation, renewable energy planning, or authorized radiation-safety coordination.</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a class="btn btn-primary rounded-pill px-4 py-2 fw-bold" href="<?= BASE_URL ?>service_request.php?service_id=14">
                        <i class="bi bi-clipboard-check me-1" aria-hidden="true"></i> Request Electronics Specification
                    </a>
                    <a class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold" href="<?= BASE_URL ?>service_request.php?service_id=16">
                        <i class="bi bi-shield-check me-1" aria-hidden="true"></i> Request Radiation Safety Review
                    </a>
                </div>
            </div>
        </section>
    <?php elseif ($services || !$pageContent): ?>
    <!-- Service Catalog Cards -->
    <section class="mb-5 mx-2 mx-md-4" aria-labelledby="catalog-heading">
        <div class="mb-4">
            <span class="section-badge">Requestable Services</span>
            <h2 class="section-title mt-2" id="catalog-heading"><?= $pageContent ? 'Services currently listed in this area' : 'Current Service Catalog' ?></h2>
            <p class="text-muted mb-0">Service scope and timing are confirmed after the request is reviewed.</p>
        </div>
    <div class="mx-2 mx-md-3">
        <?php foreach ($services as $srv): ?>
            <p class="text-secondary fs-5 mb-2">
                <strong class="text-navy"><?= htmlspecialchars($srv['title']) ?>:</strong>
                <?= htmlspecialchars($srv['short_description']) ?>
            </p>
        <?php endforeach; ?>
        <?php if (!$services && !$pageContent): ?>
            <div class="col-12">
                <div class="card border-0 rounded-4 p-4 bg-light">
                    <p class="text-muted mb-0">No individual catalog entries are currently listed for this area. You can still submit a request to discuss an appropriate need.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    </section>
    <?php endif; ?>

    <section class="mt-5" aria-labelledby="service-gallery-heading">
        <h2 class="section-title text-center mb-4" id="service-gallery-heading">Our Services in Action</h2>
        <div class="row g-3">
            <?php foreach ($serviceGalleryImages as $serviceImage): ?>
                <?php $serviceImageUrl = BASE_URL . str_replace('%2F', '/', rawurlencode($serviceImage['path'])); ?>
                <div class="col-6 col-md-4 col-xl">
                    <img
                        class="service-area-card-image rounded-3 shadow-sm"
                        src="<?= htmlspecialchars($serviceImageUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($serviceImage['alt'], ENT_QUOTES, 'UTF-8') ?>"
                        loading="lazy"
                    >
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($isTrainingServices): ?>
        <div class="d-flex flex-wrap justify-content-center gap-3 mt-5">
            <a class="btn btn-warning rounded-pill px-4 py-2 fw-bold" href="<?= BASE_URL ?>service_request.php?service_id=<?= (int)($serviceIdsBySlug['digital-skills-ict-capacity-building'] ?? 6) ?>">
                Submit a Training Request <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </a>
            <a class="btn btn-primary rounded-pill px-4 py-2 fw-bold" href="<?= htmlspecialchars($placementRequestUrl, ENT_QUOTES, 'UTF-8') ?>">
                Apply for Student Placement <i class="bi bi-briefcase ms-1" aria-hidden="true"></i>
            </a>
        </div>
    <?php elseif ($pageContent && !$isIctServices && !$isEmergingTechnologyServices): ?>
        <section class="card border-0 rounded-4 p-4 p-md-5 bg-navy text-white mt-5" aria-labelledby="service-next-step-heading">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="h3 fw-bold" id="service-next-step-heading"><?= $isInnovationServices ? 'Engage with the Office' : 'Start with a clear request' ?></h2>
                    <p class="text-light-50 mb-0"><?= htmlspecialchars($pageContent['conclusion'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="col-lg-4 text-lg-end d-flex flex-wrap justify-content-lg-end gap-2">
                    <a class="btn btn-warning rounded-pill px-4 py-2 fw-bold" href="<?= BASE_URL ?>service_request.php">Submit a Service Request <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                    <?php if ($isTrainingServices): ?>
                        <a class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold" href="<?= htmlspecialchars($placementRequestUrl, ENT_QUOTES, 'UTF-8') ?>">Apply for Student Placement <i class="bi bi-briefcase ms-1" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

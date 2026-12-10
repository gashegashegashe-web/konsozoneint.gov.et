-- ========================================================
-- Seed Data for Konso Zone Innovation and Technology Office
-- Database: konso_karat_innovation_db
-- ========================================================

USE `konso_karat_innovation_db`;

-- 1. ROLES
INSERT INTO `roles` (`id`, `role_name`, `display_name`, `description`) VALUES
(1, 'super_admin', 'Super Administrator', 'Full control over system settings, accounts, content, security and database.'),
(2, 'office_admin', 'Office Administrator', 'Manages public content, services, technologies, projects, experts and service requests.'),
(3, 'expert_contributor', 'Expert / Content Contributor', 'Updates assigned technical innovations, project reports, and views assigned service tickets.'),
(4, 'directorate_officer', 'Directorate Officer', 'Views service requests assigned to the officer''s directorate.'),
(5, 'woreda_office', 'Woreda Office', 'Submits office reports, plans, and resources and receives guidance from zonal administrators.');

INSERT INTO `woreda_offices` (`id`, `office_key`, `office_name`, `office_name_am`, `office_description`, `office_website`, `office_telegram`, `office_facebook`) VALUES
(1, 'karat-town', 'Karat Town Administrative Innovation and Technology Office', 'ካራት ከተማ አስተዳደር ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት', 'Coordinates digital administration, innovation support, ICT services, and technology-based public-service improvement for Karat Town and the municipal sector offices.', NULL, NULL, NULL),
(2, 'karat-zuria', 'Karat Zuria Woreda Innovation and Technology Office', 'ካራት ዙሪያ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት', 'Supports woreda institutions and rural communities through ICT infrastructure, digital systems, applied research, innovation support, and technology transfer.', NULL, 'https://t.me/kzInTD', 'https://www.facebook.com/profile.php?id=61596765226934'),
(3, 'kena', 'Kena Woreda Innovation and Technology Office', 'ከነ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት', 'Provides coordinated technology guidance and digital service support to public institutions, schools, health facilities, and communities in Kena Woreda.', NULL, NULL, NULL),
(4, 'zegen-zuria', 'Zegen Zuria Woreda Innovation and Technology Office', 'ዘጌን ዙሪያ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት', 'Promotes appropriate technology, ICT expansion, digital-skills development, and practical innovation across Zegen Zuria Woreda institutions and communities.', NULL, NULL, NULL),
(5, 'kolme', 'Kolme Woreda Innovation and Technology Office', 'ኮልሜ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት', 'Connects Kolme Woreda institutions, schools, youth, and communities with ICT support, local innovation, technology transfer, and technical problem-solving.', NULL, NULL, NULL);

-- Create the initial administrator with scripts/create_admin.php after importing.

-- 3. ORGANIZATION PROFILE
INSERT INTO `organization_profile` (
  `id`, `org_name_en`, `org_name_am`, `woreda`, `zone`, `region`, `country`,
  `head_name`, `head_title`, `head_message`, `head_image`,
  `vision`, `mission`, `strategic_objectives`, `core_values`,
  `background_history`, `establishment_responsibilities`,
  `regional_alignment_text`, `national_mint_alignment_text`,
  `address`, `phone_primary`, `phone_secondary`, `email_official`, `working_hours`,
  `facebook_url`, `telegram_url`, `youtube_url`
) VALUES (
  1,
  'Konso Zone Innovation Technology Office',
  'ኮንሶ ዞን ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት',
  'Konso Zone',
  'Konso Zone',
  'South Ethiopia Regional State',
  'Ethiopia',
  'Ato Basha Banchalo',
  'Head, Konso Zone Innovation Technology Office',
  'Welcome to the official digital portal of the Konso Zone Innovation Technology Office. In an era marked by rapid technological transformation, we are dedicated to empowering local communities, youth, farmers, and government institutions with modernized digital tools, indigenous technology enhancements, and sustainable engineering innovations.',
  'assets/images/head_profile.jpg',
  'By 2030, we aim to build the balanced and effective capacity to rapidly learn, develop, create, adapt, and use information technologies.',
  'To properly provide, utilize, and expand science and information technology activities that contribute significantly to the economic development of the information society, strengthen regional and national competitiveness, and create technology-driven work systems.',
  '1. Expand digital literacy and ICT infrastructure across all kebeles in Konso Zone.\n2. Support local innovators in developing agricultural and energy-efficient appropriate technologies.\n3. Digitalize woreda public service delivery for transparent, accessible e-governance.\n4. Foster technology transfer collaborations with TVET colleges, universities, and research institutes.\n5. Facilitate youth tech entrepreneurship and job creation through incubation and mentoring.',
  '• Good conscience and integrity\n• Love for work and dedication\n• Creativity, critical thinking, and imagination\n• Working together for change\n• Our successes and failures are shared\n• Problem-solving\n• Passion for information and continuous learning\n• Building a foundation for future generations\n• Continuous improvement and effective practice',
  '1994–1995: A Capacity Building Coordination Office was established under Proclamation Nos. 36/1994 and 64/1995.\n1996–2000: The ICT capacity-building program operated at division, department, and office levels.\n2002–2003: An IT Development Agency was established under Proclamation No. 127/2002 and reorganized as the Regional Communication and Information Technology Agency under Proclamation No. 133/2003.\n2009–2011: Existing centers were reorganized under Proclamation No. 182/2009 and Regulation No. 162/2011.\n2012 EC: Under Proclamation No. 180/2012, the ICT Agency and the Science and Technology Development Agency were merged into the Bureau of Science and Information Technology.\n2018 EC: The institutional structure was developed to give stronger priority to innovation and technology, establishing the Konso Zone Innovation Technology Office.',
  'The office develops regional and national innovation and technology capacity, coordinates information and technology initiatives, strengthens public-service delivery, and promotes scientific and information technologies that support the economic development of the community.',
  'The woreda office aligns its planning and implementation with the priorities of the South Ethiopia Regional State Bureau of Innovation and Technology. It adapts regional innovation, digital transformation, technology transfer, and capacity-building directives to the local needs of Konso Zone.',
  'The office follows federal innovation and technology policies, including MInT strategies for research and development, digital transformation, innovation incubation, intellectual property, and technology transfer. Local projects are aligned with measurable national development priorities.',
  'Karat Town, Konso Zone, South Ethiopia Regional State',
  '+251998596248',
  '+251 91 600 4432',
  'konsozoneinnovationtechnology@gmail.com',
  'Monday – Thursday: 8:30 AM – 5:30 PM, Friday: 8:30 AM – 11:30 AM & 1:30 PM – 5:30 PM',
  'https://www.facebook.com/profile.php?id=61596765226934',
  'https://t.me/kzInTD',
  'https://youtube.com/@KaratInnovation'
);

-- 4. TECHNOLOGY CATEGORIES
INSERT INTO `technology_categories` (`id`, `slug`, `name`, `description`, `icon_class`, `sort_order`) VALUES
(1, 'ict-software', 'Information and Communication Technology (ICT)', 'Digital infrastructure, network rollout, and digital communication tools.', 'bi-wifi', 1),
(2, 'software-web', 'Software and Website Development', 'Custom portals, citizen service systems, and database platforms.', 'bi-code-slash', 2),
(3, 'ai-analytics', 'Artificial Intelligence (AI)', 'Machine learning applications for agriculture diagnostics and data analytics.', 'bi-robot', 3),
(4, 'iot-telemetry', 'Internet of Things (IoT)', 'Sensors, smart monitoring, and remote agricultural telemetry.', 'bi-hdd-network', 4),
(5, 'robotics-automation', 'Robotics and Automation', 'Mechanized aids, automated watering, and micro-automation units.', 'bi-gear-wide', 5),
(6, 'electronics-embedded', 'Electronics and Embedded Systems', 'Microcontroller circuits, solar charge controllers, and repair engineering.', 'bi-cpu', 6),
(7, 'renewable-energy', 'Renewable Energy and Solar Technology', 'Solar micro-grids, solar water pumping, and bio-gas generators.', 'bi-sun', 7),
(8, 'agritech', 'Agricultural Technology', 'Terrace-friendly solar irrigation, grain threshers, and crop processing tools.', 'bi-tree', 8),
(9, 'manufacturing-engineering', 'Manufacturing and Engineering', 'Metal fabrication, precision workshop aids, and local tool engineering.', 'bi-tools', 9),
(10, 'digital-transformation', 'Digital Transformation and E-Government', 'Kebele digital records, citizen helpdesks, and paperless administrative workflows.', 'bi-laptop', 10),
(11, 'edtech', 'Educational Technology', 'Offline digital libraries, school computer lab setups, and STEM kits.', 'bi-book', 11),
(12, 'indigenous-technology', 'Local and Indigenous Technology', 'Scientific enhancement of Konso stone terracing, moringa processing, and water retention.', 'bi-shield-check', 12),
(13, 'research-development', 'Research and Development', 'Applied feasibility studies, technological adaptation trials, and patent scouting.', 'bi-journal-code', 13);

-- 5. TECHNOLOGIES
INSERT INTO `technologies` (
  `id`, `category_id`, `title`, `slug`, `short_introduction`, `problem_addressed`,
  `proposed_solution`, `technical_specifications`, `materials_equipment`, `development_process`,
  `benefits_applications`, `innovator_or_team`, `featured_image`, `development_date`,
  `status`, `is_featured`
) VALUES
(
  1, 8,
  'Solar-Powered Micro-Drip Irrigation for Konso Terrace Farming',
  'solar-powered-micro-drip-irrigation',
  'An innovative, low-cost solar-driven drip irrigation system customized for Konso UNESCO terraced landscapes.',
  'Steep hillsides and erratic rainfall patterns frequently threaten vegetable and cash crop production in rural kebeles of Konso Zone.',
  'A localized 12V DC solar pump paired with gravity-assisted emitter hoses, automated timer valves, and durable local fittings.',
  'Capacity: 1,800 Liters/hour; Operating Head: 25 meters; Solar PV: 2x 150W Monocrystalline; Automation: Arduino Nano with soil moisture probes.',
  '12V DC Submersible Brushless Pump, 300W Solar Panels, PVC & PE Polyethylene hoses, Relay triggers, Battery storage.',
  'Phase 1: Kebele soil survey; Phase 2: Prototype bench assembly; Phase 3: Field deployment at pilot terraced demonstration farm; Phase 4: Farmer training.',
  'Reduces water usage by 65%, allows year-round high-value vegetable harvesting, and reduces manual water hauling labor for women and youth.',
  'Konso Zone Agricultural & Engineering Taskforce (Lead: Eng. Binyam Kora)',
  'assets/images/tech_solar_irrigation.jpg',
  '2024-03-15', 'published', 1
),
(
  2, 10,
  'Konso Zone Kebele Digital Civil Registration & E-Service System',
  'kebele-digital-civil-registration-system',
  'A robust, localized web-based registration system digitizing kebele resident IDs, vital records, and clearance certificates.',
  'Manual paper records in remote kebeles suffered from loss, wear, slow citizen processing times, and lack of verified central statistics.',
  'A lightweight, responsive intranet/offline-capable portal with role-based access, barcode tracking, and encrypted MySQL data store.',
  'Architecture: PHP 8.2 PDO, MySQL, Bootstrap 5, QR Code generator; Local intranet sync capability with central Woreda servers.',
  'Local network servers, barcode/QR scanners, dual-monitor workstations, UPS backup units.',
  'Requirements gathering across 10 rural kebeles, UI prototyping with kebele managers, security testing, and staff training.',
  'Cuts resident certificate issuance from 3 days to under 8 minutes, eliminates duplicate records, and provides instant woreda population analytics.',
  'Woreda ICT Software Team (Lead: Tariku Tadesse)',
  'assets/images/tech_kebele_system.jpg',
  '2024-01-20', 'published', 1
),
(
  3, 7,
  'Hybrid Solar-Biomass Moringa Leaf Dryer for Women Cooperatives',
  'hybrid-solar-biomass-moringa-leaf-dryer',
  'A controlled-temperature convective drying chamber designed for Konso organic moringa stenopetala leaves.',
  'Open-air sun drying exposes nutrient-dense moringa to dust, insects, and solar UV radiation that degrades vitamin and medicinal content.',
  'A greenhouse-effect parabolic solar air heater supplemented with a clean bio-pellet heat exchanger maintaining optimal 45°C - 50°C drying.',
  'Drying Capacity: 50 kg fresh leaves per 6-hour cycle; Chamber volume: 2.4 m³; Thermal efficiency: 68%; Air flow: Solar DC ventilation fans.',
  'Polycarbonate UV-shield sheets, food-grade stainless mesh trays, copper heat exchanger, digital hygrometer.',
  'Joint collaboration with Karat Polytechnic College: thermodynamic calculations, fabrication, and test drying batches.',
  'Produces export-grade green moringa powder, boosts cooperative income by 140%, and reduces spoilage during rainy seasons.',
  'Appropriate Technology Innovation Unit (Lead: Eng. Marta Haile)',
  'assets/images/tech_moringa_dryer.jpg',
  '2023-11-10', 'published', 1
),
(
  4, 11,
  'Karat Woreda Offline Digital School STEM & ICT Hub',
  'karat-woreda-offline-digital-school-stem-hub',
  'A ruggedized offline educational micro-server delivering interactive STEM textbooks, coding lessons, and science simulations.',
  'Secondary schools in Konso Zone lack reliable broadband internet, leaving students disconnected from digital research and STEM materials.',
  'Low-power microcomputers loaded with localized encyclopedias, Khan Academy Lite, Python/Scratch courses, and Ethiopian curriculum e-books.',
  'Server: Octa-core SBC, 512GB SSD storage, 300Mbps local WiFi hotspot reaching up to 60 concurrent student tablets/laptops.',
  'Micro-servers, solar rechargeable batteries, recycled desktop monitors, WiFi AP antennae.',
  'Curriculum curation, server flashing, pilot classroom deployment at Karat Secondary, and teacher IT training.',
  'Over 1,200 students accessed digital science simulations and basic coding without requiring costly internet subscriptions.',
  'ICT Educational Technology Desk',
  'assets/images/tech_stem_hub.jpg',
  '2024-05-02', 'published', 0
);

-- 6. EXPERTS
INSERT INTO `experts` (
  `id`, `full_name`, `full_name_am`, `job_title`, `department`, `category`,
  `educational_qualification`, `specialization`, `work_experience_years`,
  `technical_skills`, `certifications`, `major_projects`, `research_interests`,
  `professional_biography`, `official_email`, `phone`, `photo_path`, `start_date`, `end_date`, `status`, `is_featured`, `sort_order`
) VALUES
(
  1,
  'Kasana Tilahun Yimer',
  'ካሳና ጥላሁን ይመር',
  'ኢንፎርሜሽን ኮሚዩኒኬሽን ቡድን መሪ (Information Communication Team Leader)',
  'ICT Infrastructure Development and Management Directorate',
  'ICT Expert',
  'Information and communication technology',
  'Team leadership, information communication, ICT coordination.',
  1,
  'Information communication, team coordination, ICT support.',
  '',
  'Information communication and team coordination',
  'Effective communication, ICT service coordination, and team development.',
  'ካሳና ጥላሁን ይመር leads the Information Communication Team and coordinates ICT communication activities.',
  '',
  '',
  NULL,
  CURRENT_DATE, NULL,
  'active', 1, 1
),
(
  2,
  'Gurasho Guyita Berisha',
  'ጉራሾ ጉይታ በርሻ',
  'የሳይንስና ቴክኖሎጂ ፈጠራ ሥራዎች ድጋፍ ክትትልና አቅም ግንባታ ቡድን መሪ (Head of the Science and Technology Innovation Support Monitoring and Capacity Building Team)',
  'Science and Technology Innovation Support, Monitoring and Capacity Building Directorate',
  'R&D Expert',
  'Science and technology innovation support',
  'Innovation support, monitoring, evaluation, and capacity building.',
  1,
  'Innovation support, monitoring, capacity building, research coordination.',
  '',
  'Science and technology innovation support and capacity-building programs',
  'Innovation management, technology transfer, capacity building, and monitoring.',
  'ጉራሾ ጉይታ በርሻ leads the Science and Technology Innovation Support Monitoring and Capacity Building Team.',
  '',
  '',
  NULL,
  CURRENT_DATE, NULL,
  'active', 1, 2
),
(
  3,
  'Endale Getachew Tesfaye',
  'እንዳለ ጌታቸው ተስፋዬ',
  'ሶፍትዌር እና ሲስተም ቡድን መሪ (Software & Systems Team Leader)',
  'Software and Web Development and Administration Directorate',
  'Software Developer',
  'Software engineering and information systems',
  'Software development, system administration, and team leadership.',
  1,
  'Software development, system administration, databases, and technical leadership.',
  '',
  'Institutional software systems and digital service platforms',
  'Software innovation, secure systems, e-government, and system integration.',
  'እንዳለ ጌታቸው ተስፋዬ leads the Software and Systems Team and coordinates software and system development activities.',
  '',
  '',
  NULL,
  CURRENT_DATE, NULL,
  'active', 1, 3
);

-- 7. SERVICES
INSERT INTO `services` (
  `id`, `category_group`, `title`, `slug`, `short_description`,
  `detailed_description`, `benefits`, `target_users`, `service_requirements`,
  `estimated_delivery_time`, `icon_class`, `status`, `is_featured`, `sort_order`
) VALUES
(
  1, 'ICT & Digital Services',
  'Institutional Website and Digital Systems Support',
  'institutional-website-digital-systems-support',
  'Support for institutional websites, web applications, databases, and digital service improvements.',
  'The Software and Web Development and Administration Directorate assesses institutional needs and supports the development, administration, maintenance, and improvement of websites, web platforms, databases, and software systems. Scope and delivery are agreed with the requesting office.',
  '• Supports access to institutional information\n• Helps improve digital workflows\n• Encourages reliable and maintainable information systems',
  'Woreda offices and public institutions in Konso Zone.',
  'Describe the website, software, or information-system need and provide a contact person. Further technical details or an institutional request may be requested during review.',
  'Confirmed after scope review',
  'bi-globe2', 'active', 1, 1
),
(
  2, 'ICT & Digital Services',
  'ICT Equipment Troubleshooting and Maintenance',
  'ict-equipment-troubleshooting-maintenance',
  'Troubleshooting, maintenance, and user support for office computers and related ICT equipment.',
  'The ICT Infrastructure Development and Management Directorate assesses reported equipment faults and provides troubleshooting, maintenance, and user guidance within available capacity. Repair scope, parts, and any further action are confirmed after review.',
  '• Helps restore the availability of office equipment\n• Supports careful maintenance and longer useful service\n• Provides users with practical technical guidance',
  'Woreda offices and public institutions in Konso Zone.',
  'Describe the equipment and fault, including its location and asset details where available. Supporting documents may be attached to the request.',
  'Confirmed after request review',
  'bi-tools', 'active', 1, 2
),
(
  3, 'ICT & Digital Services',
  'Network and Communication Infrastructure Support',
  'network-communication-infrastructure-support',
  'Assessment and support for office networks, internet connectivity, communication systems, and related infrastructure.',
  'The ICT Infrastructure Development and Management Directorate supports the planning, operation, troubleshooting, and maintenance of institutional networks and communication systems. Site assessment and any proposed changes are coordinated with the requesting institution.',
  '• Supports dependable connectivity for institutional work\n• Helps identify infrastructure and service issues\n• Promotes coordinated maintenance and technical support',
  'Woreda offices and public institutions in Konso Zone.',
  'Describe the connectivity or communication issue and the affected location. A site visit or additional technical information may be arranged during review.',
  'Confirmed after assessment',
  'bi-diagram-3', 'active', 1, 3
),
(
  4, 'Innovation & Technology Development',
  'Local Inventor & Innovator Support and Prototyping',
  'local-inventor-support-prototyping',
  'Guidance for local innovators, invention documentation, early prototype scoping, and intellectual-property or patent-pathway referrals.',
  'The Office can help innovators describe and document an idea, consider feasible early prototype steps, and understand general intellectual-property and patent pathways. Where appropriate, it can coordinate referrals to the Ethiopian Intellectual Property Authority (EIPA) or other qualified support. The Office does not determine patentability, provide legal representation, or grant patents. Technical assistance depends on available expertise, facilities, partnerships, and resources.',
  '• Helps innovators document ideas and clarify next steps\n• Builds awareness of intellectual-property and patent pathways\n• Can connect applicants with relevant qualified support',
  'Local inventors, innovators, researchers, students, entrepreneurs, and institutions developing an invention.',
  'Describe the invention at a high level, its development stage, and the guidance or referral requested. Avoid sharing confidential technical details until appropriate intellectual-property advice has been obtained.',
  'Confirmed after request review',
  'bi-lightbulb', 'active', 1, 4
),
(
  5, 'Emerging Technology Services',
  'Renewable Energy & Solar Water Pumping Consultation',
  'renewable-energy-solar-consultation',
  'Technical assessment, sizing, feasibility analysis, and inspection for solar power, irrigation pumps, and bio-energy systems.',
  'Our renewable energy specialists evaluate water yield, solar irradiation, electrical load demands, and specify optimal PV panels, inverters, and battery banks for off-grid rural kebeles.',
  '• Eliminates diesel generator fuel expenses\n• Clean eco-friendly energy\n• Long-term reliability\n• Sustainable water supply for livestock and farming',
  'Rural communities, farmers cooperatives, clinics, and clean water development committees.',
  'Water source test data, site location details, community representation letter.',
  '5 to 10 working days for full engineering report',
  'bi-sun-fill', 'active', 1, 5
),
(
  6, 'Capacity Building & Training',
  'Digital Skills and ICT Capacity Building',
  'digital-skills-ict-capacity-building',
  'Training and practical guidance to strengthen digital skills and institutional ICT capacity.',
  'The Office coordinates capacity-building activities for public institutions and community stakeholders based on identified needs and available resources. Topics, participants, schedule, and delivery arrangements are agreed during request review.',
  '• Strengthens practical digital skills\n• Supports effective use of institutional ICT\n• Encourages continued learning and responsible technology use',
  'Public employees, educational institutions, community groups, and other local stakeholders.',
  'Describe the requested topic, intended participants, approximate group size, and preferred schedule. Training arrangements are subject to review and availability.',
  'Scheduled after request review',
  'bi-mortarboard', 'active', 1, 6
),
(
  7, 'Institutional & Community Support',
  'Digital Service Access and Use Guidance',
  'digital-service-access-use-guidance',
  'General guidance for navigating official online services, digital forms, and institutional systems.',
  'The Office provides basic navigation and technical guidance for public-facing digital information and services where this falls within its local ICT support remit. Account decisions, identity verification, eligibility, and service approvals remain with the responsible authority.',
  '• Helps users understand online service steps\n• Supports access to digital information and electronic forms\n• Encourages privacy-aware use of official platforms',
  'Residents, students, public employees, institutions, and community groups in Konso Zone.',
  'Describe the platform and the step where guidance is needed. Do not include passwords or verification codes. The Office may refer requests to the responsible platform or authority.',
  'Confirmed after request review',
  'bi-headset', 'active', 0, 7
),
(
  8, 'Innovation & Technology Development',
  'Software and Application Development Support',
  'software-application-development-support',
  'Needs assessment and development support for institutional websites, web and mobile applications, databases, and tailored software.',
  'The Office can review requirements for web applications, mobile tools, database systems, and software suited to institutional processes. Scope, access, hosting, maintenance, integration, and delivery arrangements are agreed after technical review and depend on available expertise and resources.',
  '• Helps clarify user and system requirements\n• Supports more efficient institutional workflows\n• Can improve access to digital information and services',
  'Woreda offices, public institutions, schools, TVET institutions, and community organizations.',
  'Describe the problem, users, current workflow, required functions, and any known data, hosting, or integration needs. Provide an institutional contact for follow-up.',
  'Confirmed after scope review',
  'bi-code-slash', 'active', 0, 5
),
(
  9, 'Innovation & Technology Development',
  'Digital Transformation and E-Government Planning',
  'digital-transformation-egovernment-guidance',
  'Initial guidance for digitizing institutional processes and planning appropriate electronic public services.',
  'The Office can help institutions review workflows, paperless process opportunities, electronic document and information management needs, and e-government requirements. Platform integration and operational changes must be coordinated with the institutions responsible for those systems.',
  '• Helps institutions define digitization priorities\n• Supports clearer information and document workflows\n• Encourages coordinated planning for electronic services',
  'Woreda offices and public institutions seeking to improve institutional processes or digital service delivery.',
  'Describe the process or service, current tools and constraints, intended users, and the institutional contact responsible for the system.',
  'Confirmed after initial review',
  'bi-building-gear', 'active', 0, 6
),
(
  10, 'Innovation & Technology Development',
  'Emerging Technology and AI Awareness',
  'emerging-technology-ai-awareness',
  'Needs-led guidance to explore artificial intelligence, IoT, data analytics, and other emerging technologies.',
  'The Office can support preliminary discussion of possible technology uses, data and infrastructure needs, feasibility, and relevant safeguards. Specialized development or implementation is not implied and depends on technical expertise, authorization, partnerships, and available resources.',
  '• Encourages informed consideration of emerging technologies\n• Helps identify technical and data requirements\n• Promotes attention to privacy, safety, and feasibility',
  'Public institutions, researchers, educators, innovators, and community organizations exploring technology options.',
  'Describe the local challenge, intended users, available information or data, and the decision or service the technology may support.',
  'Confirmed after request review',
  'bi-cpu', 'active', 0, 7
),
(
  11, 'Innovation & Technology Development',
  'Digital Solutions for Development Sectors',
  'digital-solutions-development-sectors',
  'Early-stage scoping of digital approaches for agriculture, education, health, water, environment, trade, and community needs.',
  'The Office can help sector institutions describe needs and consider relevant digital tools, data, and workflows. Any proposed solution should be assessed with the responsible sector institution for suitability, accessibility, integration, maintenance, and available resources before implementation.',
  '• Helps sector offices clarify digital requirements\n• Supports coordination around user and service needs\n• Encourages practical and maintainable technology choices',
  'Sector offices, public institutions, community organizations, and other local stakeholders in Konso Zone.',
  'Describe the sector challenge, current process, intended users, and the responsible institution or technical contact.',
  'Confirmed after needs review',
  'bi-grid-3x3-gap', 'active', 0, 8
),
(
  12, 'Innovation & Technology Development',
  'Applied Research and Technology Transfer Guidance',
  'applied-research-technology-transfer-guidance',
  'Coordination guidance for local technology research needs, adaptation, knowledge sharing, and technology transfer.',
  'The Office can help clarify local research questions, connect relevant contributors, and discuss how research findings or technologies may be adapted and used. Collaboration, technical assessment, intellectual property matters, and transfer arrangements are handled with relevant institutions and expertise as needed.',
  '• Connects research questions with local development needs\n• Encourages knowledge sharing and technology adaptation\n• Helps identify relevant technical or institutional contributors',
  'Researchers, educational and TVET institutions, public offices, innovators, and community groups.',
  'Describe the research or technology need, prior findings where available, intended users, and any contributors already involved.',
  'Agreed after initial discussion',
  'bi-arrow-left-right', 'active', 0, 9
),
(
  13, 'Innovation & Technology Development',
  'Digital Entrepreneurship and Startup Guidance',
  'digital-entrepreneurship-startup-guidance',
  'Initial guidance for technology-based business ideas, youth-led innovation, and digital entrepreneurship.',
  'The Office can discuss the problem, intended users, and technology needs behind a digital business idea, and help identify possible mentors, incubators, stakeholders, or development opportunities where available. Funding, incubation, and business outcomes are not guaranteed.',
  '• Helps entrepreneurs clarify an idea and its technology needs\n• Supports connections with relevant expertise and stakeholders\n• Encourages locally grounded youth-led digital innovation',
  'Youth innovators, technology-based entrepreneurs, startup teams, and community business groups.',
  'Describe the idea, intended users, current stage, technology support needed, and any guidance or connections being sought.',
  'Confirmed after initial review',
  'bi-rocket-takeoff', 'active', 0, 10
),
(
  14, 'ICT & Digital Services',
  'Electronics Equipment Specification and Technical Evaluation',
  'electronics-equipment-specification-evaluation',
  'Prepare or review technical specifications and support comparison of electronic equipment against approved institutional requirements.',
  'The Office can help institutions define purpose-based technical requirements for computers, printers, network and audiovisual equipment, and other electronics. Where requested and appropriate, it may support a technical comparison of proposed or delivered equipment against approved specifications in coordination with the responsible institution. Procurement decisions, supplier selection, and awards remain with the responsible procurement authority and must follow applicable rules. Scope depends on available expertise and resources.',
  '• Helps institutions define fit-for-purpose equipment requirements\n• Supports clear technical comparisons against approved specifications\n• Encourages consideration of compatibility, maintenance, and lifecycle needs',
  'Woreda and public institutions, schools, health facilities, and other organizations planning or evaluating electronic equipment.',
  'Describe the intended use, equipment type and quantity, operating environment, compatibility needs, procurement stage, and approved requirements if available. Provide an institutional contact.',
  'Confirmed after request review',
  'bi-clipboard-check', 'active', 1, 0
),
(
  15, 'Innovation & Technology Development',
  'Invention Documentation and Patent Pathway Guidance',
  'patent-and-ip-guidance-referral',
  'Guidance to document local inventions and explore intellectual-property and patent pathways with the Ethiopian Intellectual Property Authority or other qualified support.',
  'The Office can help inventors organize a non-confidential description of an invention, understand general intellectual-property and patent-process steps, and identify appropriate support. Where suitable, it can coordinate a referral to the Ethiopian Intellectual Property Authority (EIPA) or qualified professionals. Patentability examination, legal representation, filing decisions, and patent grants remain with the competent authority and qualified professionals; outcomes are not guaranteed.',
  '• Helps inventors prepare to seek appropriate intellectual-property guidance\n• Raises awareness of general patent-pathway steps\n• Supports coordination with relevant authorities and qualified professionals',
  'Local inventors, innovators, researchers, students, entrepreneurs, and institutions developing an invention.',
  'Describe the invention at a high level, its development stage, and the guidance or referral requested. Avoid sharing confidential technical details until appropriate intellectual-property advice has been obtained.',
  'Confirmed after request review',
  'bi-lightbulb', 'active', 1, 0
),
(
  16, 'Emerging Technology Services',
  'Radiation Protection and Medical Imaging Equipment Assessment Coordination',
  'radiation-protection-medical-imaging-assessment',
  'Review and coordinate requests for radiation-safety and equipment-quality assessment of X-ray, fluoroscopy, and CT devices with qualified, authorized professionals.',
  'The Office can review institutional requests and, where appropriate, coordinate with qualified radiation-protection professionals and relevant health or regulatory authorities regarding X-ray, fluoroscopy, and CT equipment. The review may help identify suitable safety, quality-assurance, maintenance, or referral next steps. Any regulated inspection, testing, calibration, certification, or approval must be conducted by the authorized provider; the Office does not issue regulatory certification. Ultrasound (sonography) uses sound waves rather than ionizing radiation and may be referred separately for equipment performance assessment.',
  '• Helps health institutions identify appropriate radiation-safety review pathways\n• Supports coordination with qualified and authorized assessment providers\n• Clarifies the difference between ionizing-radiation devices and ultrasound equipment',
  'Hospitals, clinics, public health institutions, and projects responsible for medical imaging equipment.',
  'Provide the institution and equipment location, device type, manufacturer and model if known, the assessment requested, and relevant maintenance or inspection history. Do not attach patient-identifiable information.',
  'Confirmed after request review and authorization',
  'bi-shield-check', 'active', 1, 0
),
(
  17, 'Capacity Building & Training',
  'Student Apprenticeship and Industrial Training',
  'student-apprenticeship-industrial-training',
  'Apply online for a supervised practical placement related to your study program, subject to institutional coordination and available capacity.',
  'TVET, college, and university students may apply for a supervised apprenticeship or industrial-training placement related to the Office’s work. Applications are reviewed with the student and, where appropriate, their educational institution. Placement requires available supervision, capacity, and an agreed training plan; an application does not guarantee acceptance.',
  '• Connects classroom study with supervised workplace experience\n• Offers practical exposure related to ICT, software, networks, digital services, and innovation\n• Encourages coordination between students, the Office, and educational institutions',
  'TVET, college, and university students seeking a placement related to their field of study.',
  'Provide your educational institution, study level and year, field or program, requested placement duration, preferred start date, and learning goals. A CV or official student introduction letter may be attached.',
  'Confirmed after application review and institutional coordination',
  'bi-briefcase', 'active', 1, 0
);

-- 8. SERVICE REQUESTS (No sample requests; records come from public submissions)

-- 10. NEWS & ACTIVITIES
INSERT INTO `news` (
  `id`, `title`, `slug`, `news_type`, `summary`, `content`,
  `publication_date`, `status`, `views_count`, `author_id`
) VALUES
(
  1,
  'Konso Zone Hosts 2024 Annual Science, Technology and Innovation Exhibition',
  'annual-science-technology-innovation-exhibition-2024',
  'Exhibition',
  'Over 40 grassroots innovators, TVET students, and agricultural artisans gathered in Karat Town to showcase locally adapted technologies.',
  'The Konso Zone Innovation Technology Office successfully organized the 2024 Annual Science and Innovation Exhibition at the Karat Youth Center. Attended by administrative leaders, zone representatives, and delegates from the South Ethiopia Regional State Bureau of Innovation and Technology, the event celebrated outstanding inventions in solar water pumps, moringa leaf processing, and digital school software.\n\nSpeaking at the opening, Office Head Ato Basha Banchalo underlined that national transformation begins with empowering grassroots problem-solvers. Prizes and certificates of merit were awarded to the top three innovations, which will represent Konso Zone at the upcoming Regional Science Fair.',
  '2024-10-18', 'published', 450, NULL
),
(
  2,
  'Deployment of Kebele E-Service Portal Expanded to Five Additional Rural Kebeles',
  'kebele-e-service-portal-expansion',
  'Office Activity',
  'Civil servants and kebele managers undergo hands-on system training as the digital civil registration system spreads woreda-wide.',
  'Following the successful pilot in Karat Town Kebele 01 and Dokatu Kebele, the digital registration and citizen certificate system was rolled out to five additional rural kebeles this week. The ICT infrastructure team deployed power backup units, workstations, and local intranet nodes.\n\nResidents can now receive official identification verifications, vital event documentation, and agricultural clearance certificates in minutes, drastically reducing costly travel into Karat town center.',
  '2024-09-25', 'published', 320, NULL
),
(
  3,
  'High-Level Delegation from South Ethiopia Regional Innovation Bureau Visits Konso Zone',
  'regional-innovation-bureau-delegation-visit',
  'Official Announcement',
  'Regional leadership commends Konso Zone for pioneering solar terrace irrigation and youth coding incubation.',
  'A high-level technical delegation led by directorates from the South Ethiopia Regional State Bureau of Innovation and Technology (seitb.gov.et) visited Konso Zone to review ongoing tech transfer projects.\n\nThe delegation toured the Karat STEM lab, the Dokatu solar irrigation demonstration site, and the woreda server room. Both parties agreed on mutual frameworks to accelerate regional innovation grants to talented youth inventors across Konso Zone.',
  '2024-08-14', 'published', 580, NULL
);

-- 11. GALLERY
INSERT INTO `gallery` (`id`, `title`, `category`, `media_type`, `media_path`, `caption`, `event_date`, `is_featured`) VALUES
(1, '2024 Science Exhibition Opening', 'Innovation Exhibition', 'image', 'assets/images/gallery_exhibition_1.jpg', 'Woreda and Zone leaders inspecting youth innovations at Karat Youth Hall.', '2024-10-18', 1),
(2, 'Solar Drip Irrigation Testing on Terraced Farm', 'Project Implementation', 'image', 'assets/images/gallery_solar_irrigation.jpg', 'Testing water flow rate and emitter pressure on high-altitude vegetable terraces.', '2024-03-12', 1),
(3, 'Woreda Government LAN Server Rack Deployment', 'Expert Activity', 'image', 'assets/images/gallery_network_rack.jpg', 'Network engineers configuring core switches and pfSense firewall for woreda complex.', '2024-07-05', 1),
(4, 'Civil Servant Office Automation & Spreadsheet Training', 'Training Activity', 'image', 'assets/images/gallery_training_class.jpg', 'Over 30 kebele staff attending digital workflow capacity building at Karat IT center.', '2024-06-20', 1),
(5, 'Local Metal Artisans Prototyping Grain Thresher', 'Technology Demonstration', 'image', 'assets/images/gallery_workshop_artisan.jpg', 'Collaborative engineering workshop adapting post-harvest tools for local farmers.', '2024-05-18', 1),
(6, 'Girls in ICT Day Hands-On Arduino Coding Lab', 'Community Technology', 'image', 'assets/images/gallery_girls_ict.jpg', 'Secondary school female students assembling their first solar sensor circuit.', '2024-04-25', 1);

-- 12. CONTACT MESSAGES (Sample)
INSERT INTO `contact_messages` (`id`, `sender_name`, `sender_email`, `sender_phone`, `subject`, `message`, `is_read`, `created_at`) VALUES
(1, 'Kassahun Tsegaye', 'kassahun.t@arba-minch.edu.et', '+251 91 223 3445', 'Collaboration on Konso Terracing Spatial Research', 'Greetings from Arba Minch University. Our department of Hydraulic Engineering is interested in collaborating with your office on the terraced digital mapping project.', 1, '2024-10-20 09:30:00'),
(2, 'Genet Wondimu', 'genet.wondimu@yahoo.com', '+251 92 334 4556', 'Inquiry regarding basic computer training schedule', 'Hello, I would like to know when the next round of basic computer skills and internet training will start for university graduates in Karat town.', 0, '2024-11-01 14:15:00');

-- 13. RESEARCH AND DEVELOPMENT CONTENT
INSERT INTO `rd_categories` (`id`, `name`, `slug`, `icon`, `description`) VALUES
(1, 'Agriculture and Food Security', 'agriculture-food-security', 'Sprout', 'Drought-tolerant sorghum, terraced agro-ecology, and climate-resilient farming.'),
(2, 'Water Resources and Irrigation', 'water-resources-irrigation', 'Droplets', 'Groundwater recharge, stone terrace runoff retention, solar pumping, and watershed restoration.'),
(3, 'Information Technology and Artificial Intelligence', 'it-artificial-intelligence', 'Cpu', 'Digital governance, crop diagnostics, tele-education, and local language technology.'),
(4, 'Health and Medical Technology', 'health-medical-technology', 'HeartPulse', 'Rural clinic telemetry, solar cold chains, and community health technology.'),
(5, 'Engineering and Manufacturing', 'engineering-manufacturing', 'Wrench', 'Agricultural machinery, local manufacturing, and engineering standards.'),
(6, 'Renewable Energy', 'renewable-energy', 'Sun', 'Solar power, community micro-grids, and renewable energy applications.'),
(7, 'Environment and Climate Change', 'environment-climate-change', 'TreePine', 'Climate monitoring, reforestation, and sustainable environmental management.'),
(8, 'Education and TVET Development', 'education-tvet-development', 'GraduationCap', 'Technical skills, digital fabrication, and vocational technology development.'),
(9, 'Indigenous Knowledge and Traditional Technology', 'indigenous-knowledge', 'Flame', 'Konso stone masonry, indigenous practices, and heritage technology preservation.'),
(10, 'Tourism and Cultural Heritage', 'tourism-cultural-heritage', 'Landmark', 'Digital documentation of cultural routes, heritage, and sustainable tourism.');

INSERT INTO `rd_publications` (
  `id`, `title`, `authors`, `institution`, `category_slug`, `category_name`,
  `abstract`, `keywords`, `publication_date`, `doi_or_ref`, `status`
) VALUES
(
  1,
  'Agro-ecological Soil Moisture Dynamics of Konso Terraced Landscapes Under Changing Monsoons',
  'Dr. Yohannes Tsegaye, Eng. Kassa Tulu',
  'Arba Minch University, College of Water Resources',
  'agriculture-food-security',
  'Agriculture and Food Security',
  'Evaluation of water infiltration in traditional multi-level stone terrace walls in Konso Zone.',
  'terracing, soil moisture, Konso, water retention',
  '2024-11-15',
  'KZ-RD-PUB-2024-001',
  'Published'
),
(
  2,
  'Micro-Solar Pumping Integration for High-Relief Terraced Smallholder Plots in Southern Ethiopia',
  'Eng. Meron Haile, Dr. Dawit Wolde',
  'South Ethiopia Regional Innovation and Technology Bureau',
  'renewable-energy',
  'Renewable Energy',
  'Performance analysis of solar pumping for terraced smallholder plots in Konso Zone.',
  'solar pumping, irrigation, microgrid',
  '2025-01-20',
  'KZ-RD-PUB-2025-002',
  'Published'
),
(
  3,
  'Morphological and Genetic Characterization of Indigenous Drought-Tolerant Sorghum Landraces in Konso',
  'Dr. Aster Mengesha, Bekele Kuma',
  'South Agricultural Research Institute (SARI)',
  'agriculture-food-security',
  'Agriculture and Food Security',
  'Characterization of drought-tolerant sorghum varieties preserved by Konso communities.',
  'sorghum, drought, food security',
  '2024-09-08',
  'KZ-RD-PUB-2024-003',
  'Published'
);

INSERT INTO `services` (
  `category_group`, `title`, `slug`, `short_description`, `detailed_description`,
  `benefits`, `target_users`, `service_requirements`, `estimated_delivery_time`,
  `icon_class`, `status`, `is_featured`, `sort_order`
) VALUES
(
  'Innovation & Technology Development',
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
  'Innovation & Technology Development',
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
  'Innovation & Technology Development',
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
  'Innovation & Technology Development',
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
  'Innovation & Technology Development',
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
  'Innovation & Technology Development',
  'Digital Entrepreneurship and Startup Guidance',
  'digital-entrepreneurship-startup-guidance',
  'Initial guidance for technology-based business ideas, youth-led innovation, and digital entrepreneurship.',
  'The Office can discuss the problem, intended users, and technology needs behind a digital business idea, and help identify possible mentors, incubators, stakeholders, or development opportunities where available. Funding, incubation, and business outcomes are not guaranteed.',
  '• Helps entrepreneurs clarify an idea and its technology needs\n• Supports connections with relevant expertise and stakeholders\n• Encourages locally grounded youth-led digital innovation',
  'Youth innovators, technology-based entrepreneurs, startup teams, and community business groups.',
  'Describe the idea, intended users, current stage, technology support needed, and any guidance or connections being sought.',
  'Confirmed after initial review',
  'bi-rocket-takeoff', 'active', 0, 10
)
ON DUPLICATE KEY UPDATE
  `category_group` = VALUES(`category_group`),
  `title` = VALUES(`title`),
  `short_description` = VALUES(`short_description`),
  `detailed_description` = VALUES(`detailed_description`),
  `benefits` = VALUES(`benefits`),
  `target_users` = VALUES(`target_users`),
  `service_requirements` = VALUES(`service_requirements`),
  `estimated_delivery_time` = VALUES(`estimated_delivery_time`),
  `icon_class` = VALUES(`icon_class`),
  `status` = VALUES(`status`),
  `is_featured` = VALUES(`is_featured`),
  `sort_order` = VALUES(`sort_order`);

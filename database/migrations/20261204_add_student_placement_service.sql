INSERT INTO `services` (
  `category_group`, `title`, `slug`, `short_description`, `detailed_description`,
  `benefits`, `target_users`, `service_requirements`, `estimated_delivery_time`,
  `icon_class`, `status`, `is_featured`, `sort_order`
) VALUES (
  'Capacity Building & Training',
  'Student Apprenticeship and Industrial Training',
  'student-apprenticeship-industrial-training',
  'Apply online for a supervised practical placement related to your study program, subject to institutional coordination and available capacity.',
  'TVET, college, and university students may apply for a supervised apprenticeship or industrial-training placement related to the Office’s work. Applications are reviewed with the student and, where appropriate, their educational institution. Placement requires available supervision, capacity, and an agreed training plan; an application does not guarantee acceptance.',
  '• Connects classroom study with supervised workplace experience\n• Offers practical exposure related to ICT, software, networks, digital services, and innovation\n• Encourages coordination between students, the Office, and educational institutions',
  'TVET, college, and university students seeking a placement related to their field of study.',
  'Provide your educational institution, study level and year, field or program, requested placement duration, preferred start date, and learning goals. A CV or official student introduction letter may be attached.',
  'Confirmed after application review and institutional coordination',
  'bi-briefcase', 'active', 1, 0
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

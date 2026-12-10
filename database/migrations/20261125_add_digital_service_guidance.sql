INSERT INTO `services` (
  `category_group`, `title`, `slug`, `short_description`, `detailed_description`,
  `benefits`, `target_users`, `service_requirements`, `estimated_delivery_time`,
  `icon_class`, `status`, `is_featured`, `sort_order`
) VALUES (
  'Institutional & Community Support',
  'Digital Service Access and Use Guidance',
  'digital-service-access-use-guidance',
  'General guidance for navigating official online services, digital forms, and institutional systems.',
  'The Office provides basic navigation and technical guidance for public-facing digital information and services where this falls within its local ICT support remit. Account decisions, identity verification, eligibility, and service approvals remain with the responsible authority.',
  '• Helps users understand online service steps\n• Supports access to digital information and electronic forms\n• Encourages privacy-aware use of official platforms',
  'Residents, students, public employees, institutions, and community groups in Konso Zone.',
  'Describe the platform and the step where guidance is needed. Do not include passwords or verification codes. The Office may refer requests to the responsible platform or authority.',
  'Confirmed after request review',
  'bi-headset', 'active', 0, 7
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

UPDATE `services`
SET
  `short_description` = 'Guidance for local innovators, invention documentation, early prototype scoping, and intellectual-property or patent-pathway referrals.',
  `detailed_description` = 'The Office can help innovators describe and document an idea, consider feasible early prototype steps, and understand general intellectual-property and patent pathways. Where appropriate, it can coordinate referrals to the Ethiopian Intellectual Property Authority (EIPA) or other qualified support. The Office does not determine patentability, provide legal representation, or grant patents. Technical assistance depends on available expertise, facilities, partnerships, and resources.',
  `benefits` = '• Helps innovators document ideas and clarify next steps\n• Builds awareness of intellectual-property and patent pathways\n• Can connect applicants with relevant qualified support',
  `service_requirements` = 'Describe the invention or idea, its intended use, development stage, and the guidance requested. Do not publicly disclose confidential invention details before seeking appropriate intellectual-property advice.',
  `estimated_delivery_time` = 'Confirmed after request review'
WHERE `slug` = 'local-inventor-support-prototyping';

INSERT INTO `services` (
  `category_group`, `title`, `slug`, `short_description`, `detailed_description`,
  `benefits`, `target_users`, `service_requirements`, `estimated_delivery_time`,
  `icon_class`, `status`, `is_featured`, `sort_order`
) VALUES
(
  'ICT & Digital Services',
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
  'Innovation & Technology Development',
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
  'Emerging Technology Services',
  'Radiation Protection and Medical Imaging Equipment Assessment Coordination',
  'radiation-protection-medical-imaging-assessment',
  'Review and coordinate requests for radiation-safety and equipment-quality assessment of X-ray, fluoroscopy, and CT devices with qualified, authorized professionals.',
  'The Office can review institutional requests and, where appropriate, coordinate with qualified radiation-protection professionals and relevant health or regulatory authorities regarding X-ray, fluoroscopy, and CT equipment. The review may help identify suitable safety, quality-assurance, maintenance, or referral next steps. Any regulated inspection, testing, calibration, certification, or approval must be conducted by the authorized provider; the Office does not issue regulatory certification. Ultrasound (sonography) uses sound waves rather than ionizing radiation and may be referred separately for equipment performance assessment.',
  '• Helps health institutions identify appropriate radiation-safety review pathways\n• Supports coordination with qualified and authorized assessment providers\n• Clarifies the difference between ionizing-radiation devices and ultrasound equipment',
  'Hospitals, clinics, public health institutions, and projects responsible for medical imaging equipment.',
  'Provide the institution and equipment location, device type, manufacturer and model if known, the assessment requested, and relevant maintenance or inspection history. Do not attach patient-identifiable information.',
  'Confirmed after request review and authorization',
  'bi-shield-check', 'active', 1, 0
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

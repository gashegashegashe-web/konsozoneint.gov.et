ALTER TABLE `service_requests`
  ADD COLUMN `directorate_id` TINYINT UNSIGNED NOT NULL DEFAULT 4 AFTER `service_id`;

UPDATE `service_requests` sr
LEFT JOIN `services` s ON s.`id` = sr.`service_id`
SET sr.`directorate_id` = CASE s.`slug`
  WHEN 'institutional-website-digital-systems-support' THEN 1
  WHEN 'website-and-web-application-development' THEN 1
  WHEN 'ict-equipment-troubleshooting-maintenance' THEN 2
  WHEN 'computer-hardware-maintenance-troubleshooting' THEN 2
  WHEN 'network-communication-infrastructure-support' THEN 2
  WHEN 'networking-infrastructure-design-installation' THEN 2
  WHEN 'electronics-equipment-specification-evaluation' THEN 2
  WHEN 'radiation-protection-medical-imaging-assessment' THEN 2
  WHEN 'local-inventor-support-prototyping' THEN 3
  WHEN 'renewable-energy-solar-consultation' THEN 3
  WHEN 'digital-skills-ict-capacity-building' THEN 3
  WHEN 'digital-literacy-ict-skills-training' THEN 3
  WHEN 'emerging-technology-ai-awareness' THEN 3
  WHEN 'applied-research-technology-transfer-guidance' THEN 3
  WHEN 'digital-entrepreneurship-startup-guidance' THEN 3
  WHEN 'patent-and-ip-guidance-referral' THEN 3
  WHEN 'digital-service-access-use-guidance' THEN 1
  WHEN 'software-application-development-support' THEN 1
  WHEN 'digital-transformation-egovernment-guidance' THEN 1
  WHEN 'digital-solutions-development-sectors' THEN 1
  WHEN 'student-apprenticeship-industrial-training' THEN 5
  ELSE 4
END;

-- Replace comma-separated expert profile copy with clear complete sentences.

UPDATE `experts`
SET
  `specialization` = 'Software engineering is a core area. The work focuses on web applications and database management.',
  `technical_skills` = 'The role includes software design and development. It also covers web platform maintenance and application support.',
  `research_interests` = 'Research focuses on software innovation. It also explores e-government and secure digital services.',
  `professional_biography` = 'Gashe Genene develops and maintains software and web platforms for the office. He also supports digital services.'
WHERE `id` = 1;

UPDATE `experts`
SET
  `specialization` = 'Executive leadership is a core area. The role also covers institutional coordination and public administration.',
  `technical_skills` = 'The work includes institutional planning. It also strengthens team coordination and inter-office collaboration.',
  `research_interests` = 'Research focuses on institutional innovation. It also explores technology adoption and improved public services.',
  `professional_biography` = 'Halkeyo Binino leads the office. He coordinates its directorates and programs and advances public-service improvement.'
WHERE `id` = 2;

UPDATE `experts`
SET
  `specialization` = 'Computer repair is a core area. The role also covers hardware maintenance and ICT support.',
  `technical_skills` = 'The work includes diagnosing computer faults. It also covers hardware maintenance and user support.',
  `research_interests` = 'Research focuses on reliable ICT equipment. It also explores ways to improve technical support.',
  `professional_biography` = 'Kusse Kambiro maintains office computers and ICT equipment. He diagnoses faults and supports users.'
WHERE `id` = 3;

UPDATE `experts`
SET
  `educational_qualification` = 'Development planning and budget preparation. Performance monitoring and evaluation.',
  `specialization` = 'Development planning is a core area. The role also covers budget preparation and performance evaluation.',
  `technical_skills` = 'The work includes monitoring plans and budgets. It also covers performance analysis and reporting.',
  `research_interests` = 'Research focuses on results-based planning. It also explores ways to improve institutional performance.',
  `professional_biography` = 'Zinabo Zenebe supports development planning and budget preparation. The role includes performance monitoring and evaluation.'
WHERE `id` = 4;

UPDATE `experts`
SET
  `educational_qualification` = 'Bachelor of Science in Information Systems. Postgraduate Diploma in Technical Education.',
  `specialization` = 'Digital literacy is a core area. The role also covers civil-service training and youth technology incubation.',
  `technical_skills` = 'The work includes designing digital-literacy courses. It also involves training public servants and mentoring youth in STEM.',
  `research_interests` = 'Research focuses on digital inclusion. It also explores equitable STEM education in pastoral and agro-pastoral communities.',
  `professional_biography` = 'Selamawit Alemu develops professional training for government staff. She leads robotics and coding programs for youth in Karat.'
WHERE `id` = 5;

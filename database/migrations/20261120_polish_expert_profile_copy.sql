-- Refine the public expert profile copy for clarity and a consistent tone.

UPDATE `experts`
SET
  `specialization` = 'Key areas include software engineering, web application development, and database management.',
  `technical_skills` = 'Core responsibilities include designing software, maintaining web platforms and databases, and supporting applications.',
  `research_interests` = 'Research interests include software innovation, e-government, and secure digital services.',
  `professional_biography` = 'Gashe Genene develops and maintains the office’s software, web platforms, and digital services.'
WHERE `id` = 1;

UPDATE `experts`
SET
  `specialization` = 'Key areas include executive leadership, institutional coordination, and public administration.',
  `technical_skills` = 'Core responsibilities include leading institutional planning, coordinating office teams, and strengthening inter-office collaboration.',
  `research_interests` = 'Research interests include institutional innovation, technology adoption, and improved public services.',
  `professional_biography` = 'Halkeyo Binino leads the office and coordinates its directorates, institutional programs, and service-improvement initiatives.'
WHERE `id` = 2;

UPDATE `experts`
SET
  `specialization` = 'Key areas include computer repair, hardware maintenance, and ICT support.',
  `technical_skills` = 'Core responsibilities include diagnosing computer faults, maintaining hardware and peripherals, and supporting users.',
  `research_interests` = 'Professional interests include reliable ICT equipment and responsive technical support.',
  `professional_biography` = 'Kusse Kambiro maintains office computers and ICT equipment, diagnoses technical faults, and supports users.'
WHERE `id` = 3;

UPDATE `experts`
SET
  `specialization` = 'Key areas include development planning, budget preparation, and performance evaluation.',
  `technical_skills` = 'Core responsibilities include monitoring plans and budgets, analyzing performance, and preparing reports.',
  `research_interests` = 'Professional interests include results-based planning and improved institutional performance.',
  `professional_biography` = 'Zinabo Zenebe supports development planning and budget preparation through monitoring, evaluation, and performance reporting.'
WHERE `id` = 4;

UPDATE `experts`
SET
  `specialization` = 'Digital literacy, civil-service training, and youth technology incubation.',
  `technical_skills` = 'Core responsibilities include designing digital-literacy courses, training public servants, and mentoring youth in STEM.',
  `research_interests` = 'Research interests include digital inclusion and equitable STEM education in pastoral and agro-pastoral communities.',
  `professional_biography` = 'Selamawit Alemu designs professional development for government staff and leads robotics and coding programs for youth in Karat.'
WHERE `id` = 5;

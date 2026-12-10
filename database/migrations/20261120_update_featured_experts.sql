-- Update the four public featured expert profiles.

UPDATE `experts`
SET
  `full_name` = 'Eng. Gashe Genene',
  `job_title` = 'Software Developer Expert III',
  `department` = 'Software and Web Development and Administration Directorate',
  `category` = 'Software Developer',
  `educational_qualification` = 'Software development and information technology',
  `specialization` = 'Software engineering, web application development, and database systems',
  `work_experience_years` = 1,
  `technical_skills` = 'Software design and development, web systems, databases, and application support',
  `certifications` = '',
  `major_projects` = 'Institutional software systems and digital service development',
  `research_interests` = 'Software innovation, e-government, and secure public-service applications',
  `professional_biography` = 'Gashe Genene serves as a Software Developer Expert III and supports the development and maintenance of institutional software and digital service applications.',
  `official_email` = '',
  `phone` = '',
  `photo_path` = 'images/expert/Eng. Gashe Genene.jpg',
  `status` = 'active',
  `is_featured` = 1,
  `sort_order` = 1
WHERE `id` = 1;

UPDATE `experts`
SET
  `full_name` = 'Mr. Halkeyo Binino',
  `job_title` = 'Head of Office',
  `department` = 'Office of the Head',
  `category` = 'ICT Expert',
  `educational_qualification` = 'Office leadership and institutional administration',
  `specialization` = 'Executive leadership, institutional coordination, and public administration',
  `work_experience_years` = 1,
  `technical_skills` = 'Strategic leadership, institutional planning, and inter-office coordination',
  `certifications` = '',
  `major_projects` = 'Office leadership and executive coordination',
  `research_interests` = 'Institutional innovation, technology adoption, and public-service improvement',
  `professional_biography` = 'Mr. Halkeyo Binino leads the Konso Zone Innovation Technology Office and coordinates institutional programs, directorates, and public-service innovation activities.',
  `official_email` = '',
  `phone` = '',
  `photo_path` = 'images/expert/Mr.Halikeyo benino.jpg',
  `status` = 'active',
  `is_featured` = 1,
  `sort_order` = 2
WHERE `id` = 2;

UPDATE `experts`
SET
  `full_name` = 'Mr. Kusse Kambiro',
  `job_title` = 'Computer Repair Technician Professional III',
  `department` = 'ICT Infrastructure Development and Management Directorate',
  `category` = 'Engineering & Manufacturing',
  `educational_qualification` = 'Computer maintenance and technical support',
  `specialization` = 'Computer repair, maintenance, and ICT equipment support',
  `work_experience_years` = 1,
  `technical_skills` = 'Computer troubleshooting, hardware maintenance, peripherals, and user technical support',
  `certifications` = '',
  `major_projects` = 'Office computer maintenance and ICT technical support',
  `research_interests` = 'Reliable ICT equipment and institutional technical support',
  `professional_biography` = 'Mr. Kusse Kambiro serves as a Computer Repair Technician Professional III and provides hardware maintenance, fault diagnosis, and ICT user support.',
  `official_email` = '',
  `phone` = '',
  `photo_path` = 'images/expert/kusse kambiro.jpg',
  `status` = 'active',
  `is_featured` = 1,
  `sort_order` = 3
WHERE `id` = 3;

UPDATE `experts`
SET
  `full_name` = 'Zinabo Zenebe',
  `job_title` = 'Monitoring and Evaluation of Planning and Budget Preparation Expert III',
  `department` = 'Development Planning and Budget Preparation Management Directorate',
  `category` = 'R&D Expert',
  `educational_qualification` = 'Planning, monitoring, evaluation, and budget preparation',
  `specialization` = 'Development planning, results monitoring, evaluation, and budget preparation',
  `work_experience_years` = 1,
  `technical_skills` = 'Monitoring and evaluation, planning, reporting, and budget performance analysis',
  `certifications` = '',
  `major_projects` = 'Woreda planning, budget preparation, monitoring, and evaluation',
  `research_interests` = 'Results-based planning and institutional performance improvement',
  `professional_biography` = 'Zinabo Zenebe serves as Monitoring and Evaluation of Planning and Budget Preparation Expert III and supports planning, monitoring, reporting, and budget performance.',
  `official_email` = '',
  `phone` = '',
  `photo_path` = 'images/expert/zinabow zenebe.jpg',
  `status` = 'active',
  `is_featured` = 1,
  `sort_order` = 4
WHERE `id` = 4;

UPDATE `experts`
SET `status` = 'inactive', `is_featured` = 0
WHERE `id` > 4;

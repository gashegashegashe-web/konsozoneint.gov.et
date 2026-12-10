ALTER TABLE `woreda_offices`
  ADD COLUMN `office_name_am` VARCHAR(180) NOT NULL DEFAULT '' AFTER `office_name`,
  ADD COLUMN `office_description` TEXT NULL AFTER `office_name_am`;

UPDATE `woreda_offices`
SET
  `office_name_am` = CASE `office_key`
    WHEN 'karat-town' THEN 'ካራት ከተማ አስተዳደር ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት'
    WHEN 'karat-zuria' THEN 'ካራት ዙሪያ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት'
    WHEN 'kena' THEN 'ከነ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት'
    WHEN 'zegen-zuria' THEN 'ዘጌን ዙሪያ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት'
    WHEN 'kolme' THEN 'ኮልሜ ወረዳ ኢኖቬሽንና ቴክኖሎጂ ጽ/ቤት'
    ELSE `office_name_am`
  END,
  `office_description` = CASE `office_key`
    WHEN 'karat-town' THEN 'Coordinates digital administration, innovation support, ICT services, and technology-based public-service improvement for Karat Town and the municipal sector offices.'
    WHEN 'karat-zuria' THEN 'Supports woreda institutions and rural communities through ICT infrastructure, digital systems, applied research, innovation support, and technology transfer.'
    WHEN 'kena' THEN 'Provides coordinated technology guidance and digital service support to public institutions, schools, health facilities, and communities in Kena Woreda.'
    WHEN 'zegen-zuria' THEN 'Promotes appropriate technology, ICT expansion, digital-skills development, and practical innovation across Zegen Zuria Woreda institutions and communities.'
    WHEN 'kolme' THEN 'Connects Kolme Woreda institutions, schools, youth, and communities with ICT support, local innovation, technology transfer, and technical problem-solving.'
    ELSE `office_description`
  END;

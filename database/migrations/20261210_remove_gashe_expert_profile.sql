DELETE FROM `experts`
WHERE `id` = 1
  AND (
    `full_name` LIKE '%Gashe Genene%'
    OR `full_name_am` LIKE '%ጋሸ%'
  );

ALTER TABLE `news`
  MODIFY `news_type` ENUM(
    'Office Activity',
    'Exhibition',
    'Competition',
    'Training',
    'Workshop',
    'Research',
    'Community',
    'Official Announcement',
    'Vacancy'
  ) DEFAULT 'Office Activity';

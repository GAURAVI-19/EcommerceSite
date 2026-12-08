-- Populate missing category slug for Smart Phones on existing databases.
UPDATE `category`
SET `cat_slug` = 'smart-phones'
WHERE `id` = 4 AND (`cat_slug` IS NULL OR `cat_slug` = '');

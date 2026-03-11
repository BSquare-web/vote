-- ============================================
-- Run this to fix election_settings table
-- ============================================
USE university_voting;

DELETE FROM election_settings;

INSERT INTO election_settings (election_name, start_date, end_date, is_active)
VALUES (
  'SRC General Elections 2024',
  CONCAT(CURDATE(), ' 06:00:00'),
  CONCAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY), ' 18:00:00'),
  IF(HOUR(NOW()) >= 6 AND HOUR(NOW()) < 18, 1, 0)
);

SELECT 
  election_name,
  start_date,
  end_date,
  is_active,
  CASE 
    WHEN HOUR(NOW()) >= 6 AND HOUR(NOW()) < 18 
    THEN '🟢 Voting is OPEN right now'
    ELSE '🔴 Voting is CLOSED right now'
  END AS current_status,
  CONCAT('Opens at 6:00 AM | Closes at 6:00 PM daily') AS schedule
FROM election_settings;

-- ========================================================
-- DATABASE FINAL PROJECT PBD: DIGITAL SANCTUARY
-- ========================================================
-- Requirements: 
-- 1. Min 5 Tabel
-- 2. Min 3 Query Complex (JOIN, subquery)
-- 3. Min 2 View
-- 4. Min 2 Function
-- 5. Min 2 Trigger
-- ========================================================

CREATE DATABASE IF NOT EXISTS `db_digital_sanctuary`;
USE `db_digital_sanctuary`;

-- ========================================================
-- 1. TABLES (5 Tabel)
-- ========================================================

-- Table 1: users
CREATE TABLE IF NOT EXISTS `users` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `total_scans` INT DEFAULT 0
) ENGINE=InnoDB;

-- Table 2: user_settings
CREATE TABLE IF NOT EXISTS `user_settings` (
    `setting_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `dark_mode` BOOLEAN DEFAULT TRUE,
    `auto_detect` BOOLEAN DEFAULT FALSE,
    `language` VARCHAR(10) DEFAULT 'en',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table 3: moods
CREATE TABLE IF NOT EXISTS `moods` (
    `mood_id` INT AUTO_INCREMENT PRIMARY KEY,
    `mood_name` VARCHAR(50) NOT NULL,
    `color_hex` VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

-- Table 4: playlists
CREATE TABLE IF NOT EXISTS `playlists` (
    `playlist_id` INT AUTO_INCREMENT PRIMARY KEY,
    `mood_id` INT NOT NULL,
    `playlist_name` VARCHAR(100) NOT NULL,
    `spotify_embed_id` VARCHAR(100) NOT NULL,
    FOREIGN KEY (`mood_id`) REFERENCES `moods`(`mood_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table 5: mood_history
CREATE TABLE IF NOT EXISTS `mood_history` (
    `history_id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `mood_id` INT NOT NULL,
    `scanned_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `note` TEXT,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`mood_id`) REFERENCES `moods`(`mood_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ========================================================
-- DUMMY DATA INSERTION
-- ========================================================

INSERT INTO `moods` (`mood_name`, `color_hex`) VALUES
('Calm', '#4edea3'),
('Energetic', '#ff5722'),
('Melancholic', '#3f51b5'),
('Radiant', '#ffeb3b');

INSERT INTO `playlists` (`mood_id`, `playlist_name`, `spotify_embed_id`) VALUES
(1, 'Calm Vibes', '37i9dQZF1DWZq91oLsHZvy'),
(2, 'Energy Booster', '37i9dQZF1DX76Wlfdnj7AP'),
(3, 'Melancholic Days', '37i9dQZF1DX3rxVfibe1L0'),
(4, 'Radiant Morning', '37i9dQZF1DXcBWIGoYBM5M');

INSERT INTO `users` (`username`, `email`, `password`, `total_scans`) VALUES
('Ahmad_Sanctuary', 'ahmad@example.com', 'hashedpwd123', 0),
('Budi_Music', 'budi@example.com', 'hashedpwd456', 0),
('Citra_Mood', 'citra@example.com', 'hashedpwd789', 0);

-- Note: The settings and total_scans will actually be handled by the triggers below when tested.
-- But for dummy data completeness, we insert history manually (which triggers count update).

-- ========================================================
-- 5. TRIGGERS (Min 2)
-- ========================================================
DELIMITER $$

-- Trigger 1: Automatically add a default settings row when a new user registers
CREATE TRIGGER `trg_after_user_insert`
AFTER INSERT ON `users`
FOR EACH ROW
BEGIN
    INSERT INTO `user_settings` (`user_id`, `dark_mode`, `auto_detect`, `language`)
    VALUES (NEW.user_id, TRUE, FALSE, 'en');
END$$

-- Trigger 2: Automatically increment user's total_scans when history is inserted
CREATE TRIGGER `trg_after_history_insert`
AFTER INSERT ON `mood_history`
FOR EACH ROW
BEGIN
    UPDATE `users` 
    SET `total_scans` = `total_scans` + 1 
    WHERE `user_id` = NEW.user_id;
END$$

DELIMITER ;

-- Insert History to activate trigger (this will also update total_scans)
INSERT INTO `mood_history` (`user_id`, `mood_id`, `note`) VALUES
(1, 1, 'Feeling peaceful today.'),
(1, 4, 'Very happy morning.'),
(1, 1, 'Calm evening.'),
(2, 2, 'Need energy for workout!');


-- ========================================================
-- 4. FUNCTIONS (Min 2)
-- ========================================================
DELIMITER $$

-- Function 1: Get the most dominant mood name for a specific user
CREATE FUNCTION `fn_get_dominant_mood`(p_user_id INT) 
RETURNS VARCHAR(50)
DETERMINISTIC
BEGIN
    DECLARE v_dominant_mood VARCHAR(50);
    
    SELECT m.mood_name INTO v_dominant_mood
    FROM `mood_history` mh
    JOIN `moods` m ON mh.mood_id = m.mood_id
    WHERE mh.user_id = p_user_id
    GROUP BY m.mood_name
    ORDER BY COUNT(*) DESC
    LIMIT 1;
    
    RETURN IFNULL(v_dominant_mood, 'No Mood Data');
END$$

-- Function 2: Count how many scans a user did in a specific month and year
CREATE FUNCTION `fn_count_scans_by_month`(p_user_id INT, p_month INT, p_year INT) 
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE v_total INT;
    
    SELECT COUNT(*) INTO v_total
    FROM `mood_history`
    WHERE `user_id` = p_user_id 
      AND MONTH(`scanned_at`) = p_month 
      AND YEAR(`scanned_at`) = p_year;
      
    RETURN v_total;
END$$

DELIMITER ;


-- ========================================================
-- 3. VIEWS (Min 2)
-- ========================================================

-- View 1: Summary of user activities
CREATE VIEW `vw_user_mood_summary` AS
SELECT 
    u.user_id, 
    u.username, 
    u.total_scans,
    MAX(mh.scanned_at) AS last_scanned_at
FROM `users` u
LEFT JOIN `mood_history` mh ON u.user_id = mh.user_id
GROUP BY u.user_id, u.username, u.total_scans;

-- View 2: Human readable recent timeline activity
CREATE VIEW `vw_recent_activity` AS
SELECT 
    u.username,
    m.mood_name,
    m.color_hex,
    mh.scanned_at,
    mh.note
FROM `mood_history` mh
JOIN `users` u ON mh.user_id = u.user_id
JOIN `moods` m ON mh.mood_id = m.mood_id
ORDER BY mh.scanned_at DESC;


-- ========================================================
-- 2. COMPLEX QUERIES (Min 3)
-- (These can be tested/run manually by the grader)
-- ========================================================

-- Complex Query 1: Find the most dominant mood for a specific user in the current month using JOIN, GROUP BY, ORDER BY, LIMIT
-- (E.g., for user_id = 1)
-- SELECT m.mood_name, COUNT(mh.history_id) AS scan_count
-- FROM users u
-- JOIN mood_history mh ON u.user_id = mh.user_id
-- JOIN moods m ON mh.mood_id = m.mood_id
-- WHERE u.user_id = 1 AND MONTH(mh.scanned_at) = MONTH(CURRENT_DATE())
-- GROUP BY m.mood_id
-- ORDER BY scan_count DESC
-- LIMIT 1;

-- Complex Query 2: Subquery with NOT IN to find inactive users (Users who have never used the scanner)
-- SELECT user_id, username, email 
-- FROM users 
-- WHERE user_id NOT IN (SELECT DISTINCT user_id FROM mood_history);

-- Complex Query 3: Nested Subquery in SELECT with JOIN to list all users, their total scans, and their VERY LATEST mood name
-- SELECT 
--     u.username,
--     u.total_scans,
--     (
--         SELECT m.mood_name 
--         FROM mood_history mh2 
--         JOIN moods m ON mh2.mood_id = m.mood_id 
--         WHERE mh2.user_id = u.user_id 
--         ORDER BY mh2.scanned_at DESC 
--         LIMIT 1
--     ) AS latest_mood_name
-- FROM users u
-- ORDER BY u.total_scans DESC;

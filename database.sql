-- ============================================
-- UNIVERSITY VOTING SYSTEM - DATABASE SCHEMA
-- Drop and recreate all tables cleanly
-- ============================================

CREATE DATABASE IF NOT EXISTS university_voting;
USE university_voting;

-- Drop tables in correct order (foreign keys first)
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS candidates;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS election_settings;

-- ============================================
-- STUDENTS TABLE
-- ============================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    index_number VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    department VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    has_voted TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_index_number (index_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CANDIDATES TABLE
-- ============================================
CREATE TABLE candidates (
    candidate_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    department VARCHAR(100),
    bio TEXT,
    photo_path VARCHAR(255) DEFAULT 'uploads/default.png',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- VOTES TABLE
-- ============================================
CREATE TABLE votes (
    vote_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    candidate_id INT NOT NULL,
    position VARCHAR(100) NOT NULL,
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(candidate_id) ON DELETE CASCADE,
    UNIQUE KEY unique_vote_per_position (student_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- ADMINS TABLE
-- ============================================
CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(150),
    full_name VARCHAR(100),
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- ELECTION SETTINGS TABLE
-- ============================================
CREATE TABLE election_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_name VARCHAR(200) DEFAULT 'SRC Elections 2024',
    start_date DATETIME,
    end_date DATETIME,
    is_active TINYINT(1) DEFAULT 0,
    results_published TINYINT(1) DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- ANNOUNCEMENTS TABLE
-- ============================================
CREATE TABLE announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_published TINYINT(1) DEFAULT 1,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- LOGIN ATTEMPTS TABLE (Brute Force Protection)
-- ============================================
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    index_number VARCHAR(20) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attempts (index_number, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SEED DATA
-- ============================================

-- Default Admin
-- Username: admin | Password: Admin@2024
INSERT INTO admins (username, password_hash, email, full_name) VALUES
('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@university.edu.gh', 'System Administrator');

-- Election Settings (active, runs for 7 days from now)
INSERT INTO election_settings (election_name, start_date, end_date, is_active) VALUES
('SRC General Elections 2024', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), 1);

-- ============================================
-- CANDIDATES SEED DATA
-- ============================================

-- SRC President
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Emmanuel Asante', 'SRC President', 'Computer Science', 'A dedicated leader with 3 years of student governance experience.', 'uploads/default.png'),
('Abena Mensah', 'SRC President', 'Business Administration', 'Passionate about student welfare and academic excellence.', 'uploads/default.png'),
('Kwame Boateng', 'SRC President', 'Engineering', 'Committed to building bridges between students and faculty.', 'uploads/default.png');

-- Vice SRC President
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Ama Owusu', 'Vice SRC President', 'Law', 'Experienced student advocate focused on rights and representation.', 'uploads/default.png'),
('Daniel Appiah', 'Vice SRC President', 'Medicine', 'Dedicated to improving student health and wellness programs.', 'uploads/default.png');

-- SRC Treasurer
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Grace Adomako', 'SRC Treasurer', 'Accounting', 'Finance professional with strong budgeting and auditing skills.', 'uploads/default.png'),
('Samuel Tetteh', 'SRC Treasurer', 'Economics', 'Experienced in managing student fund allocations effectively.', 'uploads/default.png');

-- Financial Secretary
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Akosua Frimpong', 'Financial Secretary', 'Banking & Finance', 'Detail-oriented with strong financial management skills.', 'uploads/default.png'),
('Yaw Ansah', 'Financial Secretary', 'Accounting', 'Transparent and accountable in all financial dealings.', 'uploads/default.png');

-- Sports Secretary
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Michael Agyei', 'Sports Secretary', 'Physical Education', 'Former national athlete passionate about campus sports development.', 'uploads/default.png'),
('Nana Akua Bonsu', 'Sports Secretary', 'Computer Science', 'Fitness enthusiast and sports events organizer.', 'uploads/default.png');

-- Entertainment Secretary
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Josephine Larbi', 'Entertainment Secretary', 'Fine Arts', 'Creative director with experience organizing campus events.', 'uploads/default.png'),
('Prince Darko', 'Entertainment Secretary', 'Communications', 'Campus DJ and event planner with 2 years experience.', 'uploads/default.png');

-- Women's Commissioner
INSERT INTO candidates (name, position, department, bio, photo_path) VALUES
('Priscilla Osei', 'Womens Commissioner', 'Social Work', 'Champion for gender equality and women empowerment on campus.', 'uploads/default.png'),
('Maame Ama Duah', 'Womens Commissioner', 'Nursing', 'Dedicated to creating safe spaces for women in academia.', 'uploads/default.png');

-- ============================================
-- ANNOUNCEMENTS SEED DATA
-- ============================================
INSERT INTO announcements (title, message, created_by) VALUES
('Voter Registration Now Open', 'All eligible students with index numbers between 5230100800 and 5230100899 can now register to vote in the upcoming SRC elections. Visit the registration page to create your account.', 1),
('Election Guidelines Published', 'Please review the official election guidelines and code of conduct before casting your vote. Fair and transparent elections are our priority. Contact the electoral commission for any queries.', 1),
('Voting Period Begins', 'The voting window is now officially open. Students have 7 days to cast their votes. Ensure you vote responsibly and encourage your fellow students to participate!', 1);

-- ============================================
-- VERIFY SETUP
-- ============================================
SELECT 'Setup complete!' AS Status;
SELECT COUNT(*) AS Total_Candidates FROM candidates;
SELECT COUNT(*) AS Total_Admins FROM admins;
SELECT COUNT(*) AS Total_Announcements FROM announcements;

-- ============================================
-- FIX: Set election with automatic time-based voting
-- Run this if election_settings is empty or needs reset
-- ============================================
DELETE FROM election_settings;
INSERT INTO election_settings (election_name, start_date, end_date, is_active) VALUES
('SRC General Elections 2024', 
 CONCAT(CURDATE(), ' 06:00:00'),
 CONCAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY), ' 18:00:00'),
 IF(HOUR(NOW()) >= 6 AND HOUR(NOW()) < 18, 1, 0));

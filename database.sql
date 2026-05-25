

CREATE DATABASE IF NOT EXISTS quiz_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quiz_platform;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('student', 'admin') DEFAULT 'student',
    is_expired TINYINT(1) DEFAULT 0,
    expiry_date DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_slug VARCHAR(100) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    category ENUM('general_knowledge', 'technical', 'aptitude', 'logical_reasoning', 'writing_task1', 'writing_task2', 'general') NOT NULL,
    question_text TEXT NOT NULL,
    time_limit_minutes INT DEFAULT 20,
    min_words INT DEFAULT 150,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS test_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    test_id INT NOT NULL,
    answer_text TEXT,
    word_count INT DEFAULT 0,
    score DECIMAL(3,1) NULL,
    status ENUM('submitted', 'scored', 'expired') DEFAULT 'submitted',
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email_type VARCHAR(50) NOT NULL,
    status ENUM('sent', 'failed') DEFAULT 'sent',
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, sent_at)
);

INSERT INTO tests (test_slug, title, category, question_text, time_limit_minutes, min_words) VALUES
('general-knowledge-1', 'General Knowledge - Test 1', 'general_knowledge',
 'What is the capital of France? Explain its historical significance in at least 150 words.', 20, 150),
('technical-test-1', 'Technical Skills - Test 1', 'technical',
 'Explain the difference between REST and GraphQL APIs. Discuss their pros and cons. Write at least 200 words.', 30, 200),
('aptitude-test-1', 'Aptitude - Logical Reasoning', 'aptitude',
 'A train travels at 60 km/h. How long will it take to cover 300 km? Show your working.', 15, 100),
('logical-reasoning-1', 'Logical Reasoning - Test 1', 'logical_reasoning',
 'If all roses are flowers and some flowers fade quickly, can we conclude that some roses fade quickly? Explain your reasoning.', 20, 150),
('writing-task1-1', 'Writing Task 1 - Chart Analysis', 'writing_task1',
 'The chart below shows the percentage of households in owned and rented accommodation in England and Wales between 1918 and 2011. Summarise the information by selecting and reporting the main features. Write at least 150 words.', 20, 150),
('writing-task2-1', 'Writing Task 2 - Essay', 'writing_task2',
 'In many countries, the amount of crime is increasing. What do you think are the main causes of crime? How can we deal with those causes? Write at least 250 words.', 40, 250);

INSERT INTO users (name, email, password, role, expiry_date) VALUES
('Admin User', 'admin@quizplatform.com', '$2y$10$n0RH7csDz0wxxrga8YVol.NZRdF0q42oknvMGB/SMJHC74NfsQhPm', 'admin', NULL);

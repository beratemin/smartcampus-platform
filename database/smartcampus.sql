-- smartcampus.sql - Veritabanı şeması, varsayılan kanallar ve demo veriler
-- phpMyAdmin > İçe Aktar veya: mysql -u root < smartcampus.sql

CREATE DATABASE IF NOT EXISTS smartcampus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartcampus;

-- Kullanıcılar (öğrenci / öğretmen / admin)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'teacher', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Sohbet kanalları
CREATE TABLE IF NOT EXISTS channels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Kanal mesajları
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    channel_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_channel_created (channel_id, created_at)
) ENGINE=InnoDB;

-- Duyurular
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    author_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Ödevler (son teslim tarihi ile)
CREATE TABLE IF NOT EXISTS assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    teacher_id INT NOT NULL,
    deadline DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Yüklenen dosya meta verileri
CREATE TABLE IF NOT EXISTS uploaded_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) DEFAULT NULL,
    uploader_id INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploader_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Varsayılan kanallar
INSERT IGNORE INTO channels (name, description) VALUES
('general-announcement', 'General campus announcements and discussion'),
('web-programming', 'Web programming course channel'),
('database', 'Database systems channel'),
('algorithm', 'Algorithms and data structures'),
('project-help', 'Project help and collaboration');

-- Demo kullanıcılar (tüm şifreler: password123)
INSERT IGNORE INTO users (username, email, password, role) VALUES
('admin', 'admin@smartcampus.edu', '$2y$10$FvWOeuSCy.mv94avBUzgsO/L9b82EhJFLphv8cFYc7TeJhzQxBgFu', 'admin'),
('teacher1', 'teacher@smartcampus.edu', '$2y$10$FvWOeuSCy.mv94avBUzgsO/L9b82EhJFLphv8cFYc7TeJhzQxBgFu', 'teacher'),
('student1', 'student@smartcampus.edu', '$2y$10$FvWOeuSCy.mv94avBUzgsO/L9b82EhJFLphv8cFYc7TeJhzQxBgFu', 'student');

-- Örnek duyuru (yalnızca yoksa ekle)
INSERT INTO announcements (title, content, author_id)
SELECT 'Welcome to SmartCampus',
       'Campus platform is now live. Check assignments and chat channels regularly.',
       u.id
FROM users u
WHERE u.email = 'admin@smartcampus.edu'
  AND NOT EXISTS (SELECT 1 FROM announcements WHERE title = 'Welcome to SmartCampus')
LIMIT 1;

-- Örnek ödev (yalnızca yoksa ekle)
INSERT INTO assignments (title, description, teacher_id, deadline)
SELECT 'Introduction Essay',
       'Write a 500-word essay introducing yourself and your goals.',
       u.id,
       DATE_ADD(NOW(), INTERVAL 14 DAY)
FROM users u
WHERE u.email = 'teacher@smartcampus.edu'
  AND NOT EXISTS (SELECT 1 FROM assignments WHERE title = 'Introduction Essay')
LIMIT 1;

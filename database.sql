-- ============================================================
-- NoteShare Platform - Database Schema
-- Import this file in phpMyAdmin or run via MySQL CLI:
--   mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS noteshare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE noteshare;

-- -------------------------
-- Table: users
-- -------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)        NOT NULL,
    email       VARCHAR(150)        NOT NULL UNIQUE,
    password    VARCHAR(255)        NOT NULL,
    avatar      VARCHAR(255)        DEFAULT NULL,
    bio         TEXT                DEFAULT NULL,
    created_at  DATETIME            DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------
-- Table: notes
-- -------------------------
CREATE TABLE IF NOT EXISTS notes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT                 NOT NULL,
    title       VARCHAR(200)        NOT NULL,
    description TEXT                DEFAULT NULL,
    file_path   VARCHAR(500)        NOT NULL,
    file_name   VARCHAR(255)        NOT NULL,
    file_type   VARCHAR(50)         NOT NULL,
    file_size   INT                 NOT NULL DEFAULT 0,
    category    VARCHAR(100)        NOT NULL,
    tags        VARCHAR(300)        DEFAULT NULL,
    downloads   INT                 DEFAULT 0,
    is_public   TINYINT(1)          DEFAULT 1,
    created_at  DATETIME            DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_category (category),
    INDEX idx_user_id  (user_id),
    FULLTEXT INDEX ft_search (title, description, tags)
) ENGINE=InnoDB;

-- -------------------------
-- Table: likes
-- -------------------------
CREATE TABLE IF NOT EXISTS likes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    note_id     INT     NOT NULL,
    user_id     INT     NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (note_id, user_id),
    FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------
-- Table: comments
-- -------------------------
CREATE TABLE IF NOT EXISTS comments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    note_id     INT     NOT NULL,
    user_id     INT     NOT NULL,
    content     TEXT    NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (note_id) REFERENCES notes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------
-- Sample Data
-- -------------------------
-- Password for all sample users: "Password123"
INSERT INTO users (name, email, password) VALUES
('Anjali Sharma',  'anjali@example.com',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Rahul Verma',    'rahul@example.com',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Priya Patel',    'priya@example.com',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO notes (user_id, title, description, file_path, file_name, file_type, file_size, category, tags) VALUES
(1, 'Machine Learning Basics',          'Intro to ML: supervised, unsupervised, reinforcement learning concepts.', 'uploads/sample1.pdf', 'sample1.pdf', 'pdf', 102400, 'Computer Science', 'ML,AI,algorithms'),
(1, 'Data Structures & Algorithms',     'Complete DSA notes covering arrays, trees, graphs, sorting, DP.',          'uploads/sample2.pdf', 'sample2.pdf', 'pdf', 204800, 'Computer Science', 'DSA,Java,C++'),
(2, 'Operating Systems Notes',          'Process management, memory management, file systems, deadlocks.',          'uploads/sample3.pdf', 'sample3.pdf', 'pdf', 153600, 'Computer Science', 'OS,GATE,Linux'),
(2, 'Database Management Systems',      'ER diagrams, normalization, SQL queries, transactions, ACID.',             'uploads/sample4.pdf', 'sample4.pdf', 'pdf', 184320, 'Computer Science', 'DBMS,SQL,MySQL'),
(3, 'Engineering Mathematics',          'Calculus, linear algebra, probability and statistics for GATE.',           'uploads/sample5.pdf', 'sample5.pdf', 'pdf', 122880, 'Mathematics',      'Maths,GATE,Calculus'),
(3, 'Computer Networks',                'OSI model, TCP/IP, routing protocols, subnetting, HTTP/HTTPS.',           'uploads/sample6.pdf', 'sample6.pdf', 'pdf', 94208,  'Computer Science', 'Networks,CN,GATE');

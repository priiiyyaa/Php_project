CREATE DATABASE IF NOT EXISTS gbu_notice_board;
USE gbu_notice_board;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    gender VARCHAR(20) NOT NULL,
    dob DATE NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    department VARCHAR(100) DEFAULT NULL,
    course VARCHAR(100) DEFAULT NULL,
    rollno VARCHAR(50) DEFAULT NULL,
    current_year VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notice_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (notice_id, user_id),
    FOREIGN KEY (notice_id) REFERENCES notices(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO users (name, username, gender, dob, role, department, course, rollno, current_year, password)
VALUES (
    'GBU Administrator',
    'admin',
    'Other',
    '1990-01-01',
    'admin',
    'Administration',
    NULL,
    NULL,
    NULL,
    '$2y$10$FXmufAtL8D8qRtyPlV9d4O7MHuvb6jVWeItPxX2VINeodIZ6Tn6P.'
)
ON DUPLICATE KEY UPDATE username = username;

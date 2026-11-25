CREATE DATABASE IF NOT EXISTS detourdash_db;
USE detourdash_db;

CREATE TABLE IF NOT EXISTS role (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES role(role_id)
);

-- Seed default roles based on System Users & Stakeholders
INSERT IGNORE INTO role (role_id, role_name) VALUES
(1, 'Student Commuter'),
(2, 'Ordinary Commuter'),
(3, 'Administrator');
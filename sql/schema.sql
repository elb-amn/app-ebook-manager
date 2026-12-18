CREATE DATABASE IF NOT EXISTS ebook_manager
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ebook_manager;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS genres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    couleur VARCHAR(7) NOT NULL DEFAULT '#1f4e78'
);

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    genre_id INT NULL,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    file_format ENUM('PDF', 'EPUB', 'MOBI', 'TXT', 'OTHER') DEFAULT 'PDF',
    file_path VARCHAR(500) NULL,
    original_filename VARCHAR(255) NULL,
    mime_type VARCHAR(127) NULL,
    file_size BIGINT UNSIGNED NULL,
    status ENUM('TO_READ', 'READING', 'COMPLETED') DEFAULT 'TO_READ',
    description TEXT NULL,
    is_favorite TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE SET NULL
);

INSERT IGNORE INTO genres (nom, couleur) VALUES
('Roman', '#1f4e78'),
('Science-fiction', '#1f4e78'),
('Histoire', '#1f4e78'),
('Développement personnel', '#1f4e78'),
('Informatique', '#1f4e78');

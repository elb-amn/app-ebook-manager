-- À exécuter une seule fois sur la base ebook_manager existante.
USE ebook_manager;

ALTER TABLE books
    MODIFY COLUMN file_format ENUM('PDF', 'EPUB', 'MOBI', 'TXT', 'OTHER') DEFAULT 'PDF',
    ADD COLUMN file_path VARCHAR(500) NULL AFTER file_format,
    ADD COLUMN original_filename VARCHAR(255) NULL AFTER file_path,
    ADD COLUMN mime_type VARCHAR(127) NULL AFTER original_filename,
    ADD COLUMN file_size BIGINT UNSIGNED NULL AFTER mime_type;

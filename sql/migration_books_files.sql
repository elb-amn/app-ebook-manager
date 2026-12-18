-- Migration idempotente : peut être relancée sans recréer les colonnes.
USE ebook_manager;

ALTER TABLE books
    MODIFY COLUMN file_format ENUM('PDF', 'EPUB', 'MOBI', 'TXT', 'OTHER') DEFAULT 'PDF';

SET @db = DATABASE();
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='books' AND column_name='file_path')=0,
    'ALTER TABLE books ADD COLUMN file_path VARCHAR(500) NULL AFTER file_format', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='books' AND column_name='original_filename')=0,
    'ALTER TABLE books ADD COLUMN original_filename VARCHAR(255) NULL AFTER file_path', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='books' AND column_name='mime_type')=0,
    'ALTER TABLE books ADD COLUMN mime_type VARCHAR(127) NULL AFTER original_filename', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=@db AND table_name='books' AND column_name='file_size')=0,
    'ALTER TABLE books ADD COLUMN file_size BIGINT UNSIGNED NULL AFTER mime_type', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

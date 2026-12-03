-- Run once in phpMyAdmin (sass_db > SQL tab) to enable the upload checks:
--   * file_hash       : fingerprint of the uploaded file (detects the same file submitted twice)
--   * submission_text : text read from the PDF/DOCX (used to detect copied work and by the Copy Checker page)
-- Safe to run more than once on XAMPP (MariaDB).
USE sass_db;

ALTER TABLE `submissions`
  ADD COLUMN IF NOT EXISTS `file_hash` CHAR(64) DEFAULT NULL AFTER `file_path`,
  ADD COLUMN IF NOT EXISTS `submission_text` MEDIUMTEXT DEFAULT NULL AFTER `file_hash`,
  ADD INDEX IF NOT EXISTS `idx_assignment_hash` (`assignment_id`, `file_hash`);

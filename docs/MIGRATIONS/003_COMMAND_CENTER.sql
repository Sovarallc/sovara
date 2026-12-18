-- Apply once when upgrading an already-installed Sovara database.
-- New installations receive this table through sovara_private/sql/schema.sql.
-- Back up the database before making changes. The statement is idempotent.
CREATE TABLE IF NOT EXISTS community_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporter_id BIGINT UNSIGNED NOT NULL,
 category ENUM('player','nation','content','technical','other') NOT NULL,
 subject VARCHAR(160) NOT NULL,
 details TEXT NOT NULL,
 status ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_reports_status_created (status,created_at),
 INDEX idx_reports_reporter_time (reporter_id,created_at),
 CONSTRAINT fk_report_sender FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

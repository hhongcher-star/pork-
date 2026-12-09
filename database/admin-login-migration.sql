-- Run once on an existing installation that already has the admins table.
CREATE TABLE IF NOT EXISTS admin_login_attempts (ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, attempts INT UNSIGNED NOT NULL DEFAULT 0, window_started TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

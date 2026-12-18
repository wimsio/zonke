-- Reconstructed security DDL from supplied schema-only export.
CREATE TABLE IF NOT EXISTS secure_mail_queue (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient` varchar(254) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `body_box` mediumblob DEFAULT NULL,
  `status` enum('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `available_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `leased_until` datetime DEFAULT NULL,
  `lease_id` char(32) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `result_code` varchar(40) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_secure_mail_ready` (`status`,`available_at`,`id`),
  KEY `idx_secure_mail_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS admin_access (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `access_role` enum('owner','moderator','support','content','auditor','none') NOT NULL DEFAULT 'none',
  `changed_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  CONSTRAINT `admin_access_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS mfa_recovery_codes (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `code_hash` binary(32) NOT NULL,
  `used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`user_id`,`code_hash`),
  CONSTRAINT `mfa_recovery_codes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS user_mfa (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `secret_box` varbinary(512) NOT NULL,
  `last_step` bigint(20) NOT NULL DEFAULT -1,
  `enabled_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  CONSTRAINT `user_mfa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS attachment_checks (
  `attachment_id` bigint(20) UNSIGNED NOT NULL,
  `scan_status` enum('basic','clean') NOT NULL,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`attachment_id`),
  CONSTRAINT `attachment_checks_ibfk_1` FOREIGN KEY (`attachment_id`) REFERENCES `attachments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
UPDATE email_outbox SET status='failed',body='',leased_until=NULL WHERE status IN ('pending','sending','failed') OR body<>'';

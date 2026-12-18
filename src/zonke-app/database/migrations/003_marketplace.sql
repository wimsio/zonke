-- Zonke Native v0.3.0. Additive, restartable; no old schema changes, deletes, or financial writes.
CREATE TABLE IF NOT EXISTS market_job_details (
 job_id BIGINT UNSIGNED NOT NULL,
 work_mode ENUM('remote','hybrid','onsite','flexible') NOT NULL DEFAULT 'flexible',
 experience ENUM('any','entry','intermediate','expert') NOT NULL DEFAULT 'any',
 location VARCHAR(120) NOT NULL DEFAULT '',
 proposal_deadline DATE NULL,
 PRIMARY KEY (job_id),
 KEY idx_market_job_close (proposal_deadline,job_id),
 KEY idx_market_job_mode (work_mode,experience,job_id),
 CONSTRAINT fk_market_job_details FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS market_profiles (
 user_id BIGINT UNSIGNED NOT NULL,
 hourly_minor BIGINT UNSIGNED NULL,
 availability ENUM('available','limited','unavailable') NOT NULL DEFAULT 'available',
 experience_years SMALLINT UNSIGNED NULL,
 PRIMARY KEY (user_id),
 KEY idx_market_availability (availability,hourly_minor,user_id),
 CONSTRAINT fk_market_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS profile_avatars (
 user_id BIGINT UNSIGNED NOT NULL,
 jpeg MEDIUMBLOB NOT NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id),
 CONSTRAINT fk_market_avatar_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS job_invitations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 job_id BIGINT UNSIGNED NOT NULL,
 freelancer_id BIGINT UNSIGNED NOT NULL,
 message VARCHAR(1000) NOT NULL,
 status ENUM('pending','accepted','declined','revoked') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 responded_at DATETIME NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_market_invite (job_id,freelancer_id),
 KEY idx_market_invite_recipient (freelancer_id,status,id),
 CONSTRAINT fk_market_invite_job FOREIGN KEY (job_id) REFERENCES jobs(id),
 CONSTRAINT fk_market_invite_user FOREIGN KEY (freelancer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS saved_jobs (
 user_id BIGINT UNSIGNED NOT NULL,
 job_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id,job_id),
 KEY idx_market_saved_job (job_id),
 CONSTRAINT fk_market_saved_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_market_saved_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS milestone_plans (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 project_id BIGINT UNSIGNED NOT NULL,
 proposed_by BIGINT UNSIGNED NOT NULL,
 plan_json TEXT NOT NULL,
 status ENUM('pending','accepted','declined','withdrawn') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 decided_at DATETIME NULL,
 PRIMARY KEY (id),
 KEY idx_market_plan_project (project_id,status,id),
 KEY idx_market_plan_actor (proposed_by),
 CONSTRAINT fk_market_plan_project FOREIGN KEY (project_id) REFERENCES projects(id),
 CONSTRAINT fk_market_plan_actor FOREIGN KEY (proposed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS milestone_activity (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 milestone_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 event_type ENUM('submitted','changes_requested','accepted') NOT NULL,
 note TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_market_milestone_activity (milestone_id,id),
 KEY idx_market_milestone_actor (actor_id),
 CONSTRAINT fk_market_activity_milestone FOREIGN KEY (milestone_id) REFERENCES milestones(id),
 CONSTRAINT fk_market_activity_actor FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS trial_details (
 trial_id BIGINT UNSIGNED NOT NULL,
 deadline DATE NULL,
 amount_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (trial_id),
 CONSTRAINT fk_market_trial_details FOREIGN KEY (trial_id) REFERENCES trial_tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS trial_activity (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 trial_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(40) NOT NULL,
 note TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_market_trial_activity (trial_id,id),
 KEY idx_market_trial_actor (actor_id),
 CONSTRAINT fk_market_trial_activity FOREIGN KEY (trial_id) REFERENCES trial_tasks(id),
 CONSTRAINT fk_market_trial_actor FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS message_attachments (
 message_id BIGINT UNSIGNED NOT NULL,
 owner_id BIGINT UNSIGNED NOT NULL,
 storage_key CHAR(64) CHARACTER SET ascii NOT NULL,
 original_name VARCHAR(180) NOT NULL,
 media_type VARCHAR(100) NOT NULL,
 byte_size BIGINT UNSIGNED NOT NULL,
 sha256 BINARY(32) NOT NULL,
 scan_status ENUM('basic','clean') NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (message_id),
 UNIQUE KEY uq_market_message_storage (storage_key),
 KEY idx_market_message_owner (owner_id),
 CONSTRAINT fk_market_message_attachment FOREIGN KEY (message_id) REFERENCES messages(id),
 CONSTRAINT fk_market_message_owner FOREIGN KEY (owner_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

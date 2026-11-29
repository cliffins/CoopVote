-- Additive migration: existing administrators retain their current access (NULL).
-- Newly invited officers receive an explicit list, defaulting to no write responsibilities.
ALTER TABLE users ADD COLUMN IF NOT EXISTS officer_permissions TEXT DEFAULT NULL;
CREATE TABLE IF NOT EXISTS election_action_requests (
 request_id INT AUTO_INCREMENT PRIMARY KEY,
 election_id INT NOT NULL,
 action ENUM('close','release') NOT NULL,
 fingerprint CHAR(64) NOT NULL,
 required_approvals INT NOT NULL,
 requested_by INT NOT NULL,
 reason VARCHAR(1000) NOT NULL,
 state ENUM('pending','executed','superseded') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 executed_at DATETIME NULL, executed_by INT NULL,
 FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE,
 FOREIGN KEY (requested_by) REFERENCES users(user_id),
 FOREIGN KEY (executed_by) REFERENCES users(user_id),
 KEY idx_action_request (election_id,action,state)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS election_action_decisions (
 request_id INT NOT NULL, admin_id INT NOT NULL,
 decision ENUM('approve','reject') NOT NULL, note VARCHAR(1000) NULL,
 decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (request_id,admin_id),
 FOREIGN KEY (request_id) REFERENCES election_action_requests(request_id) ON DELETE CASCADE,
 FOREIGN KEY (admin_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

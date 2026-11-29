-- Additive staging proposal. No existing election or ballot is changed.
CREATE TABLE IF NOT EXISTS ballot_print_config (
 election_id INT NOT NULL PRIMARY KEY,
 public_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 agent_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 mode ENUM('simulation','hardware') NOT NULL DEFAULT 'simulation',
 FOREIGN KEY (election_id) REFERENCES elections(election_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ballot_print_jobs (
 job_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 election_id INT NOT NULL,
 code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 sealed_payload MEDIUMBLOB NOT NULL,
 payload_mac CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 state ENUM('QUEUED','AUTHORIZED','CLAIMED','OUTCOME_UNCERTAIN','PRINTED','DEPOSITED') NOT NULL DEFAULT 'QUEUED',
 generation INT UNSIGNED NOT NULL DEFAULT 1,
 audit_seq INT UNSIGNED NOT NULL DEFAULT 0,
 state_mac CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 audit_head CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
 INDEX(election_id,state),
 FOREIGN KEY (election_id) REFERENCES ballot_print_config(election_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ballot_print_attempts (
 job_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 generation INT UNSIGNED NOT NULL,
 state ENUM('AUTHORIZED','CLAIMED','OUTCOME_UNCERTAIN','PRINTED','VOID') NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 expires_at BIGINT NULL,
 payload_released TINYINT NOT NULL DEFAULT 0,
 PRIMARY KEY(job_id,generation),
 FOREIGN KEY(job_id) REFERENCES ballot_print_jobs(job_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ballot_print_recovery (
 job_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 generation INT UNSIGNED NOT NULL,
 officer_id INT NOT NULL,
 accounting ENUM('NO_OUTPUT_CONFIRMED','ORIGINAL_RECOVERED_VOID') NOT NULL,
 evidence_ref VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 PRIMARY KEY(job_id,generation,officer_id),
 FOREIGN KEY(job_id,generation) REFERENCES ballot_print_attempts(job_id,generation),
 FOREIGN KEY(officer_id) REFERENCES users(user_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ballot_print_audit (
 job_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 sequence_no INT UNSIGNED NOT NULL,
 generation INT UNSIGNED NOT NULL,
 event VARCHAR(40) NOT NULL,
 actor VARCHAR(24) NOT NULL,
 event_day DATE NOT NULL,
 detail VARCHAR(160) NOT NULL DEFAULT '',
 previous_mac CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 event_mac CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 PRIMARY KEY(job_id,sequence_no),
 FOREIGN KEY(job_id) REFERENCES ballot_print_jobs(job_id)
) ENGINE=InnoDB;

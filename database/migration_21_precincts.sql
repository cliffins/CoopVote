-- Additive, disabled by default. Back up before apply. Rollback: restore code first,
-- archive precinct records, then drop devices, assignments, precincts and the flag.
ALTER TABLE elections ADD COLUMN precinct_required TINYINT(1) NOT NULL DEFAULT 0, ALGORITHM=INSTANT, LOCK=NONE;
CREATE TABLE election_precincts (
 precinct_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 election_id INT NOT NULL,
 name VARCHAR(80) NOT NULL,
 location VARCHAR(160) NOT NULL,
 UNIQUE KEY uq_precinct_name (election_id,name),
 UNIQUE KEY uq_precinct_context (precinct_id,election_id),
 FOREIGN KEY (election_id) REFERENCES elections(election_id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE precinct_assignments (
 election_id INT NOT NULL,
 user_id INT NOT NULL,
 precinct_id INT NOT NULL,
 PRIMARY KEY (election_id,user_id),
 FOREIGN KEY (precinct_id,election_id) REFERENCES election_precincts(precinct_id,election_id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE precinct_devices (
 device_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 precinct_id INT NOT NULL,
 label VARCHAR(80) NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_device_token (token_hash),
 FOREIGN KEY (precinct_id) REFERENCES election_precincts(precinct_id) ON DELETE CASCADE
) ENGINE=InnoDB;

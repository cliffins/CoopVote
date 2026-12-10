-- Additive online migration; existing ballots remain NULL (not reconstructed).
-- Take an authenticated private backup first. Use a short metadata-lock timeout.
SET SESSION lock_wait_timeout=3;
ALTER TABLE ballots ADD COLUMN voter_copy MEDIUMBLOB NULL DEFAULT NULL, ALGORITHM=INSTANT, LOCK=NONE;
-- Rollback: restore the previous application files; RETAIN this nullable column
-- so new encrypted copies are not destroyed. No automatic DROP or vote restore.

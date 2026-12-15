-- Accept a committed rename without its ledger entry, but never silently skip a missing column.
IF NOT EXISTS (
  SELECT 1 FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'logins' AND COLUMN_NAME IN ('l_u_id', 'l_chat_id')
  HAVING COUNT(*) = 1 AND MAX(COLUMN_TYPE) = 'int(11)' AND MAX(IS_NULLABLE) = 'NO'
) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unexpected logins columns. Check the schema before retrying 0010.';
END IF;

ALTER TABLE `logins` WAIT 2
  RENAME COLUMN IF EXISTS `l_u_id` TO `l_chat_id`,
  ALGORITHM=INSTANT, LOCK=NONE;

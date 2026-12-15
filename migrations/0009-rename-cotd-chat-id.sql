-- Accept a committed rename without its ledger entry, but never silently skip a missing column.
IF NOT EXISTS (
  SELECT 1 FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cotd' AND COLUMN_NAME IN ('c_u_id', 'c_chat_id')
  HAVING COUNT(*) = 1 AND MAX(COLUMN_TYPE) = 'int(11)' AND MAX(IS_NULLABLE) = 'NO'
) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unexpected cotd columns. Check the schema before retrying 0009.';
END IF;

ALTER TABLE `cotd` WAIT 2
  RENAME COLUMN IF EXISTS `c_u_id` TO `c_chat_id`,
  ALGORITHM=INSTANT, LOCK=NONE;

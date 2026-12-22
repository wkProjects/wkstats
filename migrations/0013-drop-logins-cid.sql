-- Nothing reads logins.l_cid, and the code deployed with this no longer writes it. Between the new container serving
-- and this migration running, logins aren't counted (the column has no default); accepted.
-- INSTANT changes only metadata, so logins, the biggest table, isn't rebuilt; it fails at once if MariaDB can't.
ALTER TABLE `logins` DROP COLUMN IF EXISTS `l_cid`, ALGORITHM=INSTANT;

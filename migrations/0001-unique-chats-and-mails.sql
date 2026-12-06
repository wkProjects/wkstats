ALTER TABLE `userData` ADD COLUMN IF NOT EXISTS `u_mail_key` varchar(100) AS (NULLIF(`u_mail`, '')) VIRTUAL COMMENT 'u_mail, NULL without address: unique, but any number of accounts may have none';
CREATE UNIQUE INDEX IF NOT EXISTS `mail` ON `userData` (`u_mail_key`);
CREATE UNIQUE INDEX IF NOT EXISTS `chat` ON `userData` (`u_server`, `u_chat`);

ALTER TABLE `logins` ADD INDEX IF NOT EXISTS `nickname_cooldown` (`l_u_id`, `l_user`, `l_valid`, `l_timestamp`), ALGORITHM=INPLACE, LOCK=NONE;

-- Only under maintenance before any application writes. Check the original tables first.
ALTER TABLE `logins` WAIT 2 RENAME COLUMN IF EXISTS `l_chat_id` TO `l_u_id`, ALGORITHM=INSTANT, LOCK=NONE;
ALTER TABLE `cotd` WAIT 2 RENAME COLUMN IF EXISTS `c_chat_id` TO `c_u_id`, ALGORITHM=INSTANT, LOCK=NONE;
DROP TABLE IF EXISTS `user_chats`, `chats`, `users`, `reset_requests`;

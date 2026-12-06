ALTER TABLE `userData` DROP CONSTRAINT IF EXISTS `chat_name`, ADD CONSTRAINT `chat_name` CHECK (`u_chat` COLLATE utf8mb4_bin REGEXP '^[a-z0-9][a-z0-9_-]{1,18}[a-z0-9]$');

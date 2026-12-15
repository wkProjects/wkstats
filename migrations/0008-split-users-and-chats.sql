-- Writers must be stopped. Run db:audit-nicks first (see migrations/README.md).
-- Guard the six bytes trimmed by Users::normalizeNick(), including NUL.
IF EXISTS (SELECT 1 FROM userData WHERE ASCII(u_nick) IN (0,9,10,11,13,32)
           OR ASCII(RIGHT(u_nick, 1)) IN (0,9,10,11,13,32)) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unresolved nicknames. Run db:audit-nicks before migrating.';
END IF;
IF NOT (FIND_IN_SET('STRICT_TRANS_TABLES', @@sql_mode) OR FIND_IN_SET('STRICT_ALL_TABLES', @@sql_mode)) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The account copy requires strict SQL mode.';
END IF;

CREATE TABLE IF NOT EXISTS `reset_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `login` varchar(100) NOT NULL,
  `requested_at` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nick` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `password_version` int(10) unsigned NOT NULL DEFAULT 0,
  `mail` varchar(100) NOT NULL,
  `mail_key` varchar(100) GENERATED ALWAYS AS (nullif(`mail`,'')) VIRTUAL
    COMMENT 'mail, NULL without address: unique, but any number of accounts may have none',
  `banned` tinyint(1) NOT NULL DEFAULT 0,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `reset_hash` char(64) DEFAULT NULL,
  `reset_expires` int(11) DEFAULT NULL,
  `login_failures` int(11) NOT NULL DEFAULT 0,
  `login_locked_until` int(11) DEFAULT NULL,
  `last_news` int(11) NOT NULL DEFAULT 0,
  `style` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nick` (`nick`),
  UNIQUE KEY `mail` (`mail_key`),
  KEY `idx_reset_hash` (`reset_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `chats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `server` tinyint(1) NOT NULL,
  `chat` varchar(20) NOT NULL,
  `banned` tinyint(1) NOT NULL DEFAULT 0,
  `master_id` int(11) NOT NULL DEFAULT 0,
  `counting_since` int(11) NOT NULL,
  `invisible` tinyint(1) NOT NULL DEFAULT 0,
  `page` varchar(200) NOT NULL DEFAULT '',
  `title` varchar(100) NOT NULL DEFAULT '',
  `name` varchar(12) NOT NULL DEFAULT '',
  `embed_key` char(32) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `embed_key` (`embed_key`),
  UNIQUE KEY `chat` (`server`,`chat`),
  KEY `idx_chats_invisible` (`invisible`,`id`),
  CONSTRAINT `chat_name` CHECK (`chat` COLLATE utf8mb4_bin REGEXP '^[a-z0-9][a-z0-9_-]{1,18}[a-z0-9]$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=1;

CREATE TABLE IF NOT EXISTS `user_chats` (
  `user_id` int(11) NOT NULL,
  `chat_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`chat_id`),
  KEY `chat_id` (`chat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- IF NOT EXISTS may have reused empty tables after interrupted DDL. All four must support rollback.
IF (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME IN ('users', 'chats', 'user_chats', 'reset_requests') AND ENGINE = 'InnoDB') <> 4 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unexpected account table engines. Check the schema before retrying 0008.';
END IF;

-- Never merge with existing data or reset counters on a committed copy whose ledger entry is missing.
IF EXISTS (SELECT 1 FROM users) OR EXISTS (SELECT 1 FROM chats)
   OR EXISTS (SELECT 1 FROM user_chats) OR EXISTS (SELECT 1 FROM reset_requests) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nonempty account tables. Check the copy before retrying 0008.';
END IF;

-- Preserve IDs of deleted accounts as gaps in both independent sequences.
SET @old_next = COALESCE(
  (SELECT `AUTO_INCREMENT` FROM `information_schema`.`TABLES`
   WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'userData'),
  1
);
SET @min_next = COALESCE((SELECT MAX(`u_id`) + 1 FROM `userData`), 1);
SET @next_id = GREATEST(@old_next, @min_next);
EXECUTE IMMEDIATE CONCAT('ALTER TABLE `users` AUTO_INCREMENT=', @next_id);
EXECUTE IMMEDIATE CONCAT('ALTER TABLE `chats` AUTO_INCREMENT=', @next_id);

START TRANSACTION;

INSERT INTO users
  (id, nick, password, password_version, mail, banned, registered_at, last_login,
   reset_hash, reset_expires, login_failures, login_locked_until, last_news, style)
SELECT u_id, u_nick, u_pass, u_password_version, u_mail, u_banned, u_registered_at, u_last_login,
       u_reset_hash, u_reset_expires, u_login_failures, u_login_locked_until, u_lastnews, u_style
FROM userData;

INSERT INTO chats
  (id, server, chat, banned, master_id, counting_since, invisible, page, title, name, embed_key)
SELECT u_id, u_server, u_chat, u_banned, u_id, u_time, u_invisible, u_page, u_title, u_name, u_embed_key
FROM userData;

INSERT INTO user_chats (user_id, chat_id) SELECT u_id, u_id FROM userData;
INSERT INTO reset_requests (id, login, requested_at) SELECT r_id, r_login, r_time FROM resetRequests;

COMMIT;

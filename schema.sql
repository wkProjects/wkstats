/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `chats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `chats` (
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
  CONSTRAINT `chat_name` CHECK (`chat` collate utf8mb4_bin regexp '^[a-z0-9][a-z0-9_-]{1,18}[a-z0-9]$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cotd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotd` (
  `c_id` int(11) NOT NULL AUTO_INCREMENT,
  `c_chat_id` int(11) NOT NULL,
  `c_time` int(11) NOT NULL,
  PRIMARY KEY (`c_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Chat der Woche';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cron_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cron_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `command` varchar(64) NOT NULL,
  `message` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `logins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `logins` (
  `l_id` int(11) NOT NULL AUTO_INCREMENT,
  `l_chat_id` int(11) NOT NULL,
  `l_server` tinyint(1) NOT NULL,
  `l_cid` varchar(20) NOT NULL,
  `l_user` varchar(20) NOT NULL,
  `l_gast` varchar(20) NOT NULL,
  `l_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `l_valid` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`l_id`),
  KEY `idx_logins_timestamp_valid_user` (`l_timestamp`,`l_valid`,`l_chat_id`),
  KEY `chat_stats` (`l_chat_id`,`l_valid`,`l_gast`,`l_timestamp`,`l_user`),
  KEY `idx_logins_server` (`l_valid`,`l_server`,`l_gast`,`l_chat_id`),
  KEY `nickname_cooldown` (`l_chat_id`,`l_user`,`l_valid`,`l_timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci PACK_KEYS=1 COMMENT='Logindaten';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `news` (
  `n_id` int(11) NOT NULL AUTO_INCREMENT,
  `n_author` int(11) NOT NULL,
  `n_time` int(11) NOT NULL,
  `n_title` varchar(100) NOT NULL,
  `n_content` text NOT NULL,
  PRIMARY KEY (`n_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=0 COMMENT='News';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `resetRequests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `resetRequests` (
  `r_id` int(11) NOT NULL AUTO_INCREMENT,
  `r_login` varchar(100) NOT NULL,
  `r_time` int(11) NOT NULL,
  PRIMARY KEY (`r_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reset_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reset_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `login` varchar(100) NOT NULL,
  `requested_at` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `name` varchar(100) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `sess_id` varbinary(128) NOT NULL,
  `sess_data` blob NOT NULL,
  `sess_lifetime` int(10) unsigned NOT NULL COMMENT 'expires at (Unix time)',
  `sess_time` int(10) unsigned NOT NULL COMMENT 'last written (Unix time)',
  PRIMARY KEY (`sess_id`),
  KEY `sess_lifetime_idx` (`sess_lifetime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Login-Sitzungen (WkStats\\Session)';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `userData`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `userData` (
  `u_id` int(11) NOT NULL AUTO_INCREMENT,
  `u_nick` varchar(20) NOT NULL,
  `u_banned` tinyint(1) NOT NULL DEFAULT 0,
  `u_server` tinyint(1) NOT NULL,
  `u_chat` varchar(20) NOT NULL,
  `u_pass` varchar(255) NOT NULL,
  `u_password_version` int(10) unsigned NOT NULL DEFAULT 0,
  `u_mail` varchar(100) NOT NULL,
  `u_time` int(11) NOT NULL,
  `u_registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `u_last_login` timestamp NULL DEFAULT NULL,
  `u_lastnews` int(11) NOT NULL DEFAULT 0,
  `u_invisible` tinyint(1) NOT NULL DEFAULT 0,
  `u_style` tinyint(1) NOT NULL DEFAULT 0,
  `u_page` varchar(200) NOT NULL DEFAULT '',
  `u_title` varchar(100) NOT NULL DEFAULT '',
  `u_name` varchar(12) NOT NULL DEFAULT '',
  `u_reset_hash` char(64) DEFAULT NULL,
  `u_reset_expires` int(11) DEFAULT NULL,
  `u_login_failures` int(11) NOT NULL DEFAULT 0,
  `u_login_locked_until` int(11) DEFAULT NULL,
  `u_embed_key` char(32) NOT NULL,
  `u_mail_key` varchar(100) GENERATED ALWAYS AS (nullif(`u_mail`,'')) VIRTUAL COMMENT 'u_mail, NULL without address: unique, but any number of accounts may have none',
  PRIMARY KEY (`u_id`),
  UNIQUE KEY `nick` (`u_nick`),
  UNIQUE KEY `embed_key` (`u_embed_key`),
  UNIQUE KEY `chat` (`u_server`,`u_chat`),
  UNIQUE KEY `mail` (`u_mail_key`),
  KEY `idx_users_invisible` (`u_invisible`,`u_id`),
  KEY `idx_reset_hash` (`u_reset_hash`),
  CONSTRAINT `chat_name` CHECK (`u_chat` collate utf8mb4_bin regexp '^[a-z0-9][a-z0-9_-]{1,18}[a-z0-9]$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_chats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_chats` (
  `user_id` int(11) NOT NULL,
  `chat_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`chat_id`),
  KEY `chat_id` (`chat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nick` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `password_version` int(10) unsigned NOT NULL DEFAULT 0,
  `mail` varchar(100) NOT NULL,
  `mail_key` varchar(100) GENERATED ALWAYS AS (nullif(`mail`,'')) VIRTUAL COMMENT 'mail, NULL without address: unique, but any number of accounts may have none',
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
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `schema_migrations` (`name`) VALUES
('0001-unique-chats-and-mails.sql'),
('0002-index-logins-by-nickname.sql'),
('0003-tighten-chat-name-check.sql'),
('0004-create-sessions.sql'),
('0005-drop-user-desc.sql'),
('0006-password-version.sql'),
('0007-last-login.sql'),
('0008-split-users-and-chats.sql'),
('0009-rename-cotd-chat-id.sql'),
('0010-rename-logins-chat-id.sql');
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;


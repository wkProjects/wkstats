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
DROP TABLE IF EXISTS `cotd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotd` (
  `c_id` int(11) NOT NULL AUTO_INCREMENT,
  `c_u_id` int(11) NOT NULL,
  `c_time` int(11) NOT NULL,
  PRIMARY KEY (`c_id`)
) ENGINE=InnoDB AUTO_INCREMENT=866 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Chat der Woche';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `daily`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `daily` (
  `year` varchar(4) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `month` varchar(2) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `day` varchar(2) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `logins` int(11) NOT NULL,
  PRIMARY KEY (`year`,`month`,`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `logins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `logins` (
  `l_id` int(11) NOT NULL AUTO_INCREMENT,
  `l_u_id` int(11) NOT NULL,
  `l_server` tinyint(1) NOT NULL,
  `l_cid` varchar(20) NOT NULL,
  `l_user` varchar(20) NOT NULL,
  `l_gast` varchar(20) NOT NULL,
  `l_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `l_valid` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`l_id`),
  KEY `idx_logins_timestamp_valid_user` (`l_timestamp`,`l_valid`,`l_u_id`),
  KEY `chat_stats` (`l_u_id`,`l_valid`,`l_gast`,`l_timestamp`,`l_user`)
) ENGINE=InnoDB AUTO_INCREMENT=4067262 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci PACK_KEYS=1 COMMENT='Logindaten';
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=0 COMMENT='News';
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
DROP TABLE IF EXISTS `stats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stats` (
  `s_server` enum('1','2','3','4') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `s_logins` int(11) NOT NULL DEFAULT 0,
  `s_rlogins` int(11) NOT NULL DEFAULT 0,
  `s_glogins` int(11) NOT NULL DEFAULT 0,
  `s_chats` int(11) NOT NULL DEFAULT 0,
  `s_tlogins` int(11) NOT NULL DEFAULT 0,
  `s_trlogins` int(11) NOT NULL DEFAULT 0,
  `s_tglogins` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`s_server`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Mediadaten';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `statsMonth`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `statsMonth` (
  `day` varchar(10) CHARACTER SET latin1 COLLATE latin1_german1_ci NOT NULL,
  `logins` int(11) NOT NULL,
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stats_new`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stats_new` (
  `s_server` enum('1','2','3','4') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `s_logins` int(11) NOT NULL DEFAULT 0,
  `s_rlogins` int(11) NOT NULL DEFAULT 0,
  `s_glogins` int(11) NOT NULL DEFAULT 0,
  `s_chats` int(11) NOT NULL DEFAULT 0,
  `s_tlogins` int(11) NOT NULL DEFAULT 0,
  `s_trlogins` int(11) NOT NULL DEFAULT 0,
  `s_tglogins` int(11) NOT NULL DEFAULT 0,
  `s_tchats` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`s_server`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Mediadaten';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `userData`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `userData` (
  `u_id` int(11) NOT NULL AUTO_INCREMENT,
  `u_nick` varchar(20) NOT NULL,
  `u_aktiv` tinyint(1) NOT NULL DEFAULT 1,
  `u_banned` tinyint(1) NOT NULL DEFAULT 0,
  `u_server` tinyint(1) NOT NULL,
  `u_chat` varchar(20) NOT NULL,
  `u_pass` varchar(255) NOT NULL,
  `u_mail` varchar(100) NOT NULL,
  `u_time` int(11) NOT NULL,
  `u_registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `u_lastnews` int(11) NOT NULL DEFAULT 0,
  `u_invisible` tinyint(1) NOT NULL DEFAULT 0,
  `u_style` tinyint(1) NOT NULL DEFAULT 0,
  `u_page` varchar(200) NOT NULL DEFAULT '',
  `u_title` varchar(100) NOT NULL DEFAULT '',
  `u_name` varchar(12) NOT NULL DEFAULT '',
  `u_desc` mediumtext NOT NULL,
  `u_reset_hash` char(64) DEFAULT NULL,
  `u_reset_expires` int(11) DEFAULT NULL,
  `u_login_failures` int(11) NOT NULL DEFAULT 0,
  `u_login_locked_until` int(11) DEFAULT NULL,
  `u_embed_key` char(32) NOT NULL,
  PRIMARY KEY (`u_id`),
  UNIQUE KEY `nick` (`u_nick`),
  UNIQUE KEY `embed_key` (`u_embed_key`),
  KEY `idx_users_invisible` (`u_invisible`,`u_id`),
  KEY `idx_reset_hash` (`u_reset_hash`),
  CONSTRAINT `chat_name` CHECK (`u_chat` regexp '^[a-zA-Z0-9_-]{2,20}$')
) ENGINE=InnoDB AUTO_INCREMENT=746 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=1;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;


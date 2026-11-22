SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


CREATE TABLE `cotd` (
  `c_id` int(11) NOT NULL,
  `c_u_id` int(11) NOT NULL,
  `c_time` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Chat der Woche';

CREATE TABLE `daily` (
  `year` varchar(4) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `month` varchar(2) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `day` varchar(2) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `logins` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `logins` (
  `l_id` int(11) NOT NULL,
  `l_u_id` int(11) NOT NULL,
  `l_server` tinyint(1) NOT NULL,
  `l_cid` varchar(10) NOT NULL,
  `l_user` varchar(20) NOT NULL,
  `l_gast` varchar(20) NOT NULL,
  `l_time` int(11) NOT NULL,
  `l_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `l_valid` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Logindaten' PACK_KEYS=1;

CREATE TABLE `news` (
  `n_id` int(11) NOT NULL,
  `n_author` int(11) NOT NULL,
  `n_time` int(11) NOT NULL,
  `n_title` varchar(100) NOT NULL,
  `n_content` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='News' PACK_KEYS=0;

CREATE TABLE `resetRequests` (
  `r_id` int(11) NOT NULL,
  `r_login` varchar(100) NOT NULL,
  `r_time` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stats` (
  `s_server` enum('1','2','3','4') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `s_logins` int(11) NOT NULL DEFAULT 0,
  `s_rlogins` int(11) NOT NULL DEFAULT 0,
  `s_glogins` int(11) NOT NULL DEFAULT 0,
  `s_chats` int(11) NOT NULL DEFAULT 0,
  `s_tlogins` int(11) NOT NULL DEFAULT 0,
  `s_trlogins` int(11) NOT NULL DEFAULT 0,
  `s_tglogins` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Mediadaten';

CREATE TABLE `statsMonth` (
  `day` varchar(10) CHARACTER SET latin1 COLLATE latin1_german1_ci NOT NULL,
  `logins` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `stats_new` (
  `s_server` enum('1','2','3','4') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `s_logins` int(11) NOT NULL DEFAULT 0,
  `s_rlogins` int(11) NOT NULL DEFAULT 0,
  `s_glogins` int(11) NOT NULL DEFAULT 0,
  `s_chats` int(11) NOT NULL DEFAULT 0,
  `s_tlogins` int(11) NOT NULL DEFAULT 0,
  `s_trlogins` int(11) NOT NULL DEFAULT 0,
  `s_tglogins` int(11) NOT NULL DEFAULT 0,
  `s_tchats` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Mediadaten';

CREATE TABLE `userData` (
  `u_id` int(11) NOT NULL,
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
  `u_embed_key` char(32) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=1;


ALTER TABLE `cotd`
  ADD PRIMARY KEY (`c_id`);

ALTER TABLE `daily`
  ADD PRIMARY KEY (`year`,`month`,`day`);

ALTER TABLE `logins`
  ADD PRIMARY KEY (`l_id`),
  ADD KEY `chat` (`l_server`,`l_cid`),
  ADD KEY `timestamp` (`l_timestamp`),
  ADD KEY `u_id` (`l_u_id`),
  ADD KEY `u_id_valid_gast` (`l_u_id`,`l_valid`,`l_gast`),
  ADD KEY `valid_timestamp` (`l_valid`,`l_timestamp`),
  ADD KEY `idx_timestamp_user` (`l_timestamp`,`l_u_id`),
  ADD KEY `idx_logins_timestamp_valid_user` (`l_timestamp`,`l_valid`,`l_u_id`),
  ADD KEY `idx_logins_user_valid` (`l_u_id`,`l_valid`),
  ADD KEY `idx_server_gast_timestamp_cid` (`l_server`,`l_gast`,`l_timestamp`,`l_cid`);

ALTER TABLE `news`
  ADD PRIMARY KEY (`n_id`);

ALTER TABLE `resetRequests`
  ADD PRIMARY KEY (`r_id`);

ALTER TABLE `stats`
  ADD PRIMARY KEY (`s_server`);

ALTER TABLE `statsMonth`
  ADD PRIMARY KEY (`day`);

ALTER TABLE `stats_new`
  ADD PRIMARY KEY (`s_server`);

ALTER TABLE `userData`
  ADD PRIMARY KEY (`u_id`),
  ADD UNIQUE KEY `nick` (`u_nick`),
  ADD UNIQUE KEY `embed_key` (`u_embed_key`),
  ADD KEY `idx_users_invisible` (`u_invisible`,`u_id`),
  ADD KEY `idx_reset_hash` (`u_reset_hash`);


ALTER TABLE `cotd`
  MODIFY `c_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `logins`
  MODIFY `l_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `news`
  MODIFY `n_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `resetRequests`
  MODIFY `r_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `userData`
  MODIFY `u_id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

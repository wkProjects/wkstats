<?php

namespace WkStats;

/** "Chat der Woche" box on the start page (chosen by cron/chatderwoche.php into table cotd). */
final class FeaturedChat
{
    /** HTML for the box, or "" if there is no featured chat (yet) or it was deleted. */
    public static function render(): string
    {
        $cotd = Database::fetch(Database::query("SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1"));
        if (!$cotd) {
            return "";
        }
        $chat = Database::fetch(Database::query("SELECT `u_nick`,`u_server`,`u_chat`,`u_page`,`u_title` FROM `userData` WHERE `u_id`=?", [$cotd['c_u_id']]));
        if (!$chat) {
            return "";
        }
        $logins = Database::fetch(Database::query("SELECT count(1) AS anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$cotd['c_u_id']]));
        $today = Database::fetch(Database::query("SELECT count(1) AS anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$cotd['c_u_id']]));

        $url = Toplist::chatUrl($chat['u_server'], $chat['u_chat'], $chat['u_page']);
        $label = ($chat['u_title'] != "") ? e($chat['u_title']) : $url;
        $cstring = e("server" . $chat['u_server'] . "/" . $chat['u_chat']);
        $link = "<div style=\"width: 468px; margin: auto;\"><div class='no_banner'><span class='top_no_banner'><a href='$url' target='_blank'>" . $cstring . "</a></span><br /></div><a href='$url' target='_blank'>$label</a></div>";
        $online = intval(@file_get_contents("http://server" . (int)$chat['u_server'] . ".webkicks.de/" . rawurlencode($chat['u_chat']) . "/active/text"));

        return "<div align='center'><table><tr><td>Besitzer:</td><td><strong>" . e($chat['u_nick']) . "</strong></td></tr>"
            . "<tr><td>Logins bisher:</td><td>" . (int)($logins['anzahl'] ?? 0) . "</td></tr>"
            . "<tr><td>Logins heute:</td><td>" . (int)($today['anzahl'] ?? 0) . "</td></tr>"
            . "<tr><td>Momentan online:</td><td>" . $online . " User</td></tr></table></div><br />" . $link;
    }
}

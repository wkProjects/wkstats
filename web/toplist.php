<?php
use WkStats\Database;
use WkStats\Toplist;
require("_header.inc.php"); ?>
<?php
$toplist = Database::query("SELECT l.l_u_id, userData.u_server, userData.u_chat, userData.u_page, userData.u_title, userData.u_name, COUNT(*) as logins, COUNT(*) / 90.0 as avg_daily_logins, ( SELECT COUNT(*) FROM logins l2 WHERE l2.l_u_id = userData.u_id AND l2.l_valid = 1 ) as total_logins FROM logins l INNER JOIN userData ON l.l_u_id = userData.u_id WHERE l.l_timestamp >= NOW() - INTERVAL 90 DAY AND l.l_valid = 1 AND userData.u_invisible = 0 GROUP BY userData.u_id, userData.u_server, userData.u_chat ORDER BY logins DESC LIMIT 10;");
$ids = [];
$entries = [];
while ($entry = Database::fetch($toplist)) {
  $entries[$entry['l_u_id']] = $entry;
}

?>
<div id="content">
	<div id="eintraege">
		<div class="post">
			<div class="post_head"></div>
			<div class="post_content" id="toplist_content">
				<p style="text-align: center;"><strong>Die folgenden Chats waren in den letzten <?=Toplist::DAYS?> Tagen am aktivsten:</strong></p>
				<br />
				<br />
				<table style="border: 0px; width: 100%" cellpadding="1" cellspacing="1">
					<tr><th valign="top" width="15%">Platz</th><th valign="top" width="65%">Link</th><th valign="top" width="20%">Logins pro Tag (Gesamt)</th></tr>
					<?php $i = 1; foreach($entries as $entry): ?>
					<?php
						$url = Toplist::chatUrl($entry['u_server'], $entry['u_chat'], $entry['u_page']);
						$title = Toplist::chatTitle($entry['u_server'], $entry['u_chat'], $entry['u_title']);
						$name = Toplist::chatName($entry['u_server'], $entry['u_chat'], $entry['u_name']);
//					?>
					<tr class="hover_blue">
						<td><?=$i++?>.</td>
						<td>
							<div class="no_banner">
								<span class="top_no_banner"><a href="<?=$url?>" target="_blank"><?=$name?></a></span><br />
							</div>
							<a href="<?=$url?>" target="_blank"><?=$title?></a>
						</td>
						<td style="text-align: center;"><?=round($entry['avg_daily_logins'],2)?> (<?=$entry['total_logins']?>)</td>
					</tr>
					<tr class="platzhalter"><td></td><td></td><td></td></tr>
					<?php endforeach; ?>
				</table>
			</div>
			<div class="post_foot"></div>
		</div>
	</div>
</div>

<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>

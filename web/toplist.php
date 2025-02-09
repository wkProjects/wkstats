<?php require("_header.inc.php"); ?>
<?php
//$toplist = dbquery("SELECT count(1)/90 as avg, logins.l_u_id, userData.u_server, userData.u_chat, userData.u_invisible, userProfiles.* FROM `logins` JOIN userData JOIN userProfiles ON logins.l_u_id = userData.u_id AND logins.l_u_id = userProfiles.u_id WHERE u_invisible = 0 AND l_valid=1 AND l_timestamp > NOW() - INTERVAL ".TOPLIST_DAYS." Day GROUP BY l_u_id ORDER BY avg DESC LIMIT 20");
//$toplist = dbquery("SELECT count(1)/90 as avg, view_toplist.l_u_id, userData.u_server, userData.u_chat, userData.u_invisible, userProfiles.* FROM `view_toplist` JOIN userData JOIN userProfiles ON view_toplist.l_u_id = userData.u_id AND view_toplist.l_u_id = userProfiles.u_id WHERE u_invisible = 0 GROUP BY l_u_id ORDER BY avg DESC LIMIT 20");
$toplist = dbquery("SELECT l.l_u_id, userData.u_server, userData.u_chat, userProfiles.*, COUNT(*) as logins, COUNT(*) / 90.0 as avg_daily_logins, ( SELECT COUNT(*) FROM logins l2 WHERE l2.l_u_id = userData.u_id AND l2.l_valid = 1 ) as total_logins FROM logins l INNER JOIN userData ON l.l_u_id = userData.u_id INNER JOIN userProfiles ON l.l_u_id = userProfiles.u_id WHERE l.l_timestamp >= NOW() - INTERVAL 90 DAY AND l.l_valid = 1 AND userData.u_invisible = 0 GROUP BY userData.u_id, userData.u_server, userData.u_chat ORDER BY logins DESC LIMIT 10;");
$ids = [];
$entries = [];
while ($entry = dbarray($toplist)) {
  $entries[$entry['l_u_id']] = $entry;
}

?>
<div id="content">
	<div id="eintraege">
		<div class="post">
			<div class="post_head"></div>
			<div class="post_content" id="toplist_content">
				<p style="text-align: center;"><strong>Die folgenden Chats waren in den letzten <?=TOPLIST_DAYS?> Tagen am aktivsten:</strong></p>
				<br />
				<br />
				<table style="border: 0px; width: 100%" cellpadding="1" cellspacing="1">
					<tr><th valign="top" width="15%">Platz</th><th valign="top" width="65%">Link</th><th valign="top" width="20%">Logins pro Tag (Gesamt)</th></tr>
								<!--
if(false && banner!=""){
                        link="<a href=""+link+"" target="_blank"><img src=""+banner+"" alt=""+titel+"" class="topliste_image" width="468px" height="60px"/><br />"+titel+"</a>";
                }else{
                        link="<div class="no_banner"><span class="top_no_banner"><a href=""+link+"" target="_blank">"+chat+"</a></span><br /></div><a href=""+link+"" target="_blank">"+titel+"</a>";
                }
                con+="<tr class="hover_blue"><td>"+id2+pos+".</td><td>"+link+"</td><td>"+stats+"</td></tr><tr class="platzhalter"><td></td><td></td><td></td></tr>";

-->
					<?php $i = 1; foreach($entries as $entry): ?>
					<?php
						$url = generateChatUrl($entry['u_server'], $entry['u_chat'], $entry['u_page']);
						$title = generateChatTitle($entry['u_server'], $entry['u_chat'], $entry['u_title']);
						$name = generateChatName($entry['u_server'], $entry['u_chat'], $entry['u_name']);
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

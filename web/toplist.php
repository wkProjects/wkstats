<?php require("_header.inc.php"); ?>
<?php
$toplist = dbquery("SELECT u_logins as anzahl, count(1)/90 as avg, userData.u_server, userData.u_chat, userData.u_invisible, userProfiles.* FROM `logins` JOIN userData JOIN userProfiles JOIN userLogins ON logins.l_u_id = userData.u_id AND logins.l_u_id = userLogins.u_id AND logins.l_u_id = userProfiles.u_id WHERE u_invisible = 0 AND l_valid=1 AND l_timestamp > NOW() - INTERVAL ".TOPLIST_DAYS." Day GROUP BY l_u_id ORDER BY avg DESC LIMIT 20");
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
					<?php $i = 1; while ($entry = dbarray($toplist)): ?>
					<?php
						$url = generateChatUrl($entry['u_server'], $entry['u_chat'], $entry['u_page']);
						$title = generateChatTitle($entry['u_server'], $entry['u_chat'], $entry['u_title']);
						$name = generateChatName($entry['u_server'], $entry['u_chat'], $entry['u_name']);
					?>
					<tr class="hover_blue">
						<td><?=$i++?>.</td>
						<td>
							<div class="no_banner">
								<span class="top_no_banner"><a href="<?=$url?>" target="_blank"><?=$name?></a></span><br />
							</div>
							<a href="<?=$url?>" target="_blank"><?=$title?></a>
						</td>
						<td style="text-align: center;"><?=round($entry['avg'],2)?> (<?=$entry['anzahl']?>)</td>
					</tr>
					<tr class="platzhalter"><td></td><td></td><td></td></tr>
					<?php endwhile; ?>
				</table>
			</div>
			<div class="post_foot"></div>
		</div>
	</div>
</div>

<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>

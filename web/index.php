<?php
require_once("_header.inc.php");
require_once("includes/News.php");
$news = News::getNews(10);
?>
<div id="content">
<?php if(isset($_SESSION['angemeldet']) && $_SESSION['angemeldet']): ?>
<?php if ($news[0]->getId() > $_SESSION['u_lastnews']) { require("_newnews.inc.php"); } ?>
<?php require_once("includes/getcotw.inc.php"); ?>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Chat der Woche</h3>
			<?=$ausgabe?>
		</div>
		<div class="post_foot"></div>
	</div>
<?php if (isset($_SESSION['u_admin']) && $_SESSION['u_admin']==1): ?>
        <div class="post"><div class="post_head"></div><div class="post_content"><p class="center"><img src="style/images/pfeil.png" alt="" /> <a href="news/admin">Neuen Newspost schreiben!</a></p></div><div class="post_foot"></div></div>
<?php endif; ?>
<?php if (count($news) == 0): ?>
        <div class="post"><div class="post_head"></div><div class="post_content"><p class="center">Keine News vorhanden!</p></div><div class="post_foot"></div></div>
<?php endif; ?>
<?php foreach($news as $n): ?>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3><?=$n->getTitle()?></h3>
			<p><?=$n->getContent()?></p>
			<p>&nbsp;</p>
			<p class="time"><?=$n->getDate()?> von <span class="nick"><?=e($n->getAuthor())?></span></p>
		</div>
		<div class="post_foot"></div>
	</div>
<?php endforeach; ?>
<?php else: ?>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>WKstats.de - was ist das?</h3>
			<p>Hallo! Dieses kostenlose Tool für deinen Webkicks-Chat zeigt dir, was in deinem Chat so los ist, auch, wenn du nicht online bist. Ausserdem werden alle registrierten Chats in der Topliste der besten Chats geführt. Auf diese Art kannst du auch noch Werbung für deinen Chat machen.</p>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Was kann dieses Tool?</h3>
			<p>Dieses Tool zeigt dir, was in deinem Chat, z.B. heute, los war. Zusätzlich zeigt es auch noch an, was in deinem Chat allgemein schon los war und welcher Nutzer am häufigsten einloggt (Insgesamt & Heute). Zusätzlich wird dein Chat mit Banner & allem was dazu gehört in eine Topliste der bestbesuchten Chats aufgenommen.</p>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Wieso sollte ich keinen einfachen Counter dafür nehmen?</h3>
			<p>Das Tool ist kein Ersatz für einen Counter. Es ist dafür gedacht, dass der Admin eines Chats sehen kann welcher Nutzer ziemlich oft in den Chat einloggt und wieviele Nutzer insgesamt einloggen. Das hilft zum Beispiel beim Aussuchen von qualifizierten Moderatoren, da jeder Login nur einmal gezählt wird.</p>
		</div>
		<div class="post_foot"></div>
	</div>
<?php endif;  ?>
</div>

<?php
require("_sidebar.inc.php");
require("_footer.inc.php");
?>

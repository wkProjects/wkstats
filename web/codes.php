<?php
require("_header.inc.php");
if (!$_SESSION['angemeldet']){
    require("_notloggedin.inc.php");
	require("_sidebar.inc.php");
    require("_footer.inc.php");
    die();
}
$userstring=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']);
?>
<script type='text/javascript' language='JavaScript'>
function farben(select){
	document.getElementById('test').src = "<?=URL?>graphic/<?=$userstring;?>_"+select.value+".png";
	document.getElementById('code').innerHTML = "&lt;img src='<?=URL?>graphic/<?=$userstring;?>_"+select.value+".png' alt='' /&gt;";

}

</script>
<div id="content">
<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Scripts zum Einbetten in den Chat!</h3>
        <p>Hier findet ihr alle Scripts die ihr in euren Chat einfügen könnt (Admin-Menü -> Ankündigung). Diese Scripts funktionieren nur in eurem Chat um eventuelle Manipulationen ausszuschließen ;-)!</p>
    </div>
    <div class="post_foot"></div>
</div>

<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Grundscript</h3>
        <p><strong>Info:</strong> Dieses Script zählt die Logins in eurem Chat. Ohne dieses Script funktioniert wkstats.de nicht! Sollen auch Gastlogins gezählt werden, muss es natürlich auch in die Gastankündigung.</p>
        
        <textarea cols="80" rows="5" class="scripts" onfocus="this.select()"><script type="text/javascript">(function(){if(parent.LoginCounted!=1){var s=document.createElement('script');s.type='text/javascript';s.async=true;s.referrerPolicy='no-referrer-when-downgrade';s.src='<?=URL?>__count.php';var x=document.getElementsByTagName('script')[0];x.parentNode.insertBefore(s, x);parent.LoginCounted=1;}})();</script></textarea>
    </div>
    <div class="post_foot"></div>
</div>

<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Scripts für eure Webseite</h3>
        <p>Die folgenden Scripts sind speziell für eure Webseite gemacht. Wenn ihr möchtet, könnt ihr sie aber auch in eurem Chat einbauen.</p>
    </div>
    <div class="post_foot"></div>
</div>

<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Textanzeige der eingeloggten User heute</h3>
        <p>Dieses Script zeigt euch als Text an, wieviele User sich heute schon in den Chat eingeloggt haben. Die Schriftfarbe, Größe usw. ist durch HTML anpassbar (passiert in der Regel automatisch).</p>

        <textarea cols="80" rows="5" class="scripts" onfocus="this.select()"><script type="text/javascript" src="<?=URL?>textausgabe/<?=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']);?>/all/today/"></script></textarea>
		<p>Um diese Daten aufzuteilen, ersetze "all" durch "reg", um nur die Zahl der Registrierten auszugeben, oder "guest", um nur die Gäste auszugeben.</p>
	</div>
    <div class="post_foot"></div>
</div>

<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Textanzeige der eingeloggten User insgesamt</h3>
        <p>Zeigt euch an, wieviele User sich seit eurer Registrierung bei wkstats.de eingeloggt haben.</p>

		<textarea cols="80" rows="5" class="scripts" onfocus="this.select()"><script type="text/javascript" src="<?=URL?>textausgabe/<?=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']);?>/all"></script></textarea>
		<p>Um diese Daten aufzuteilen, ersetze "all" durch "reg", um nur die Zahl der Registrierten auszugeben, oder "guest", um nur die Gäste auszugeben.</p>
	</div>
    <div class="post_foot"></div>
</div>

<!--<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Grafische Anzeige aller Daten</h3>
        <p>Zeigt euch alle bisher gesammelten Informationen über euren Chat in einer Grafik.</p>

        <textarea cols="80" rows="5" class="scripts" onfocus="this.select()"><img src="<?=URL?>chart/<?=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']);?>.png" /></textarea><br /><br />
		<p>Für vergrößerte Ansicht klicken</p>
		<a href="<?=URL?>chart/<?= md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']); ?>.png"><img width="352" height="122" src="<?=URL?>chart/<?=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']); ?>.png" /></a>
    </div>
    <div class="post_foot"></div>
</div>-->

<div class="post">
    <div class="post_head"></div>
    <div class="post_content">
        <h3>Grafische Anzeige aller Daten <small>(Danke Zischdings :-))</small></h3>

        Wähle eine Farbe:<br />
        <select name="farbe" style="padding: 3px; width: 250px;" onchange="farben(this);">
            <option value="aqua">Aqua</option>
            <option value="braun">Braun</option>
            <option value="hellblau">Hellblau</option>
            <option value="blau">Blau</option>
            <option value="gelb">Gelb</option>
            <option value="hellgrau">Hellgrau</option>
            <option value="dunkelgrau">Dunkelgrau</option>
            <option value="dunkelgruen">Dunkelgrün</option>
            <option value="gruen">Grün</option>
            <option value="lila">Lila</option>
            <option value="oliv">Oliv</option>
            <option value="orange">Orange</option>
            <option value="pink">Pink</option>
            <option value="rose">Rose</option>
            <option value="rot">Rot</option>
            <option value="weiss">Weiss</option>
            <option value="schwarz">Schwarz</option>
        </select>
        <br /><br />
        <div style="width: 260px; margin: auto;">
        <img src="<?=URL?>graphic/<?=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat']); ?>_aqua.png" id="test" style="width: 250px; height: 100px;" />
        </div>
        <br />
        <b>Dein Code:</b><br />
        <code id="code">&lt;img src='<?=URL?>graphic/<?=md5($_SESSION['u_nick']."%".$_SESSION['u_server']."%".$_SESSION['u_chat'])?>_aqua.png' alt='' /&gt;</code>
    </div>
    <div class="post_foot"></div>
</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>

<!-- Sidebar -->
<div id="sidebar">
	<!-- Loginbox -->
	<div class="sidebar_head"></div>
	<div class="sidebar_content">
		<?php
		if (!isset($_SESSION['angemeldet']) || !$_SESSION['angemeldet']){ 
			echo "
		<h3>Login:</h3> 
        <div class=\"login\"> 
            <form method=\"post\" action=\"login\"> 
                <label for=\"nickname\">Nickname:</label><br /> 
                <input type=\"text\" value=\"\" name=\"nickname\" id=\"nickname\" class=\"input_login\" /><br /><br /> 
 
                <label for=\"password\">Passwort:</label><br /> 
                <input type=\"password\" value=\"\" name=\"password\" id=\"password\" class=\"input_login\" /><br /> 
				<p style=\"text-align: right;\"><input type=\"submit\" value=\"Login\" /></p>
			</form>
            &raquo; <a href='passwort'>Passwort vergessen?</a>  
        </div>";
		}else{
			$lpd_result = dbquery("SELECT count(1) as anzahl, count(1)/".TOPLIST_DAYS." as avg FROM logins WHERE l_valid=1 AND l_u_id='".dbescape($_SESSION['u_id'])."' AND l_timestamp > NOW() - INTERVAL ".TOPLIST_DAYS." Day");
			$lpd = dbarray($lpd_result);
			echo "
				<h3>Willkommen {$_SESSION['u_nick']}:</h3> 
				<table>
					<tr><td>Dein Chat:</td><td>server{$_SESSION['u_server']} / {$_SESSION['u_chat']}</td></tr>
					<tr><td>Loginz&auml;hlung seit:</td><td>".strftime("%d.%m.%Y", $counttime)."</td></tr>
					<tr><td>Logins in diesem Chat:</td><td>".$mylogins."</td></tr>";
					if ($mylogins>0){
						echo "<tr><td style='padding-left:20px;'>Davon registriert:</td><td>".$myrlogins." <span style='font-size:x-small;'>(".round(($myrlogins/$mylogins)*100,1)."%)</span></td></tr>";
						echo "<tr><td style='padding-left:20px;'>Davon G&auml;ste:</td><td>".$myglogins." <span style='font-size:x-small;'>(".round(($myglogins/$mylogins)*100,1)."%)</span></td></tr>";
						echo "<tr><td>Logins heute:</td><td>".$mytlogins."</td></tr>";
						if ($mytlogins>0){
							echo "<tr><td style='padding-left:20px;'>Davon registriert:</td><td>".$mytrlogins." <span style='font-size:x-small;'>(".round(($mytrlogins/$mytlogins)*100,1)."%)</span></td></tr>";
							echo "<tr><td style='padding-left:20px;'>Davon G&auml;ste:</td><td>".$mytglogins." <span style='font-size:x-small;'>(".round(($mytglogins/$mytlogins)*100,1)."%)</span></td></tr>";
						}
						echo "<tr><td>Logins pro Tag:</td><td>".round($lpd['avg'],2)."</td></tr>";
						echo "<tr><td>&nbsp;</td><td>&nbsp;</td></tr>";
					}
					echo "<tr><td>&raquo; <a href='ucp'>Daten &auml;ndern</a></td><td>&nbsp;</td></tr>";
					echo "<tr><td>&raquo; <a href='logout'>Ausloggen</a></td><td>&nbsp;</td></tr>";
				echo "</table>";
		} 
		?>
		
    </div>
	<div class="sidebar_footer"></div>
	<!-- Loginbox Ende -->
</div>
<!-- Sidebar Ende -->

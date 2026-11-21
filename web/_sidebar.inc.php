<?php
use WkStats\Database;
use WkStats\Toplist;

/** @var int $counttime set by _header.inc.php (start of counting for the logged-in chat) */
?>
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
			$today = [];
			$today['guests'] = 0;
			$today['regs'] = 0;
			$total = [];
			$total['guests'] = 0;
			$total['regs'] = 0;
			$logins_today = Database::query("SELECT count(1) as total, l_gast FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY GROUP BY l_gast", [$_SESSION['u_id']]);
			$logins_total = Database::query("SELECT count(1) as total, l_gast FROM `logins` WHERE l_valid = 1 AND l_u_id = ? GROUP BY l_gast", [$_SESSION['u_id']]);
			while($d = Database::fetch($logins_today)) {
				if ($d['l_gast']) {
					$today['guests'] = $d['total'];
				} else {
					$today['regs'] = $d['total'];
				}
			}
                        while($d = Database::fetch($logins_total)) {
                                if ($d['l_gast']) {
                                        $total['guests'] = $d['total'];
                                } else {
                                        $total['regs'] = $d['total'];
                                }
                        }
			$lpd_result = Database::query("SELECT count(1) as anzahl, count(1)/".Toplist::DAYS." as avg FROM logins WHERE l_valid=1 AND l_u_id=? AND l_timestamp > NOW() - INTERVAL ".Toplist::DAYS." Day", [$_SESSION['u_id']]);
			$lpd = Database::fetch($lpd_result);
			echo "
				<h3>Willkommen ".e($_SESSION['u_nick']).":</h3>
				<table>
					<tr><td>Dein Chat:</td><td>server".e($_SESSION['u_server'])." / ".e($_SESSION['u_chat'])."</td></tr>
     <tr><td>Loginzählung seit:</td><td>".date("d.m.Y", $counttime)."</td></tr>
					<tr><td>Logins in diesem Chat:</td><td>".array_sum($total)."</td></tr>";
					if (array_sum($total)>0){
						echo "<tr><td style='padding-left:20px;'>Davon registriert:</td><td>".$total['regs']." <span style='font-size:x-small;'>(".round(($total['regs']/array_sum($total))*100,1)."%)</span></td></tr>";
						echo "<tr><td style='padding-left:20px;'>Davon Gäste:</td><td>".$total['guests']." <span style='font-size:x-small;'>(".round(($total['guests']/array_sum($total))*100,1)."%)</span></td></tr>";
						echo "<tr><td>Logins heute:</td><td>".array_sum($today)."</td></tr>";
						if (array_sum($today)>0){
							echo "<tr><td style='padding-left:20px;'>Davon registriert:</td><td>".$today['regs']." <span style='font-size:x-small;'>(".round(($today['regs']/array_sum($today))*100,1)."%)</span></td></tr>";
							echo "<tr><td style='padding-left:20px;'>Davon Gäste:</td><td>".$today['guests']." <span style='font-size:x-small;'>(".round(($today['guests']/array_sum($today))*100,1)."%)</span></td></tr>";
						}
						echo "<tr><td>Logins pro Tag:</td><td>".round($lpd['avg'],2)."</td></tr>";
						echo "<tr><td>&nbsp;</td><td>&nbsp;</td></tr>";
					}
					echo "<tr><td>&raquo; <a href='ucp'>Daten ändern</a></td><td>&nbsp;</td></tr>";
					echo "<tr><td>&raquo; <a href='logout'>Ausloggen</a></td><td>&nbsp;</td></tr>";
				echo "</table>";
		}
		?>

    </div>
	<div class="sidebar_footer"></div>
	<!-- Loginbox Ende -->
</div>
<!-- Sidebar Ende -->

<?php
use WkStats\Database;
use WkStats\Session;

header('Content-type: text/xml');
require_once __DIR__ . '/../../../../bootstrap.php';
$tlnum=min(50, max(1, intval($_POST['tlnum'] ?? 10)));
$U_ID=Session::userId();
if ($U_ID === null) {
	http_response_code(403);
	exit;
}
$ur=Database::query("SELECT `u_time` FROM `userData` WHERE `u_id`=?", [$U_ID]);
$ud=Database::fetch($ur);
$since=$ud['u_time'];
$hnm=date("H");
$mnm=date("i");
$snm=date("s");
$zeitheute=$hnm*60*60+$mnm*60+$snm;
$heute=time()-$zeitheute;

$result_top_total=Database::query("SELECT `l_user`, COUNT(`l_u_id`) as anzahl
FROM `logins`
WHERE `l_u_id` = ? AND `l_gast`=0 AND `l_time`>=? AND `l_valid`=1 AND `l_user` != '- anonym -'
GROUP BY `l_user`
ORDER BY COUNT(l_u_id) DESC
LIMIT 0, $tlnum", [$U_ID, $since]);
$result_top_heute=Database::query("SELECT `l_user`, COUNT(`l_u_id`) as anzahl
FROM `logins`
WHERE `l_u_id` = ? AND `l_gast`=0 AND `l_time`>=? AND `l_time`>=? AND `l_valid`=1 AND `l_user` != '- anonym -'
GROUP BY `l_user`
ORDER BY COUNT(l_u_id) DESC
LIMIT 0, $tlnum", [$U_ID, $since, $heute]);
$i=$j=1;
?>
<?xml version="1.0" encoding="UTF-8"?>
<stats>
<toplist type="total">
<?php while ($data_top_total=Database::fetch($result_top_total)): ?>
	<user place="<?= $i ?>" num="<?= $data_top_total['anzahl'] ?>"><?= htmlspecialchars($data_top_total['l_user'], ENT_QUOTES | ENT_XML1) ?></user>
<?php $i++; endwhile; ?>
</toplist>
<toplist type="today">
<?php while ($data_top_heute=Database::fetch($result_top_heute)): ?>
	<user place="<?= $j ?>" num="<?= $data_top_heute['anzahl'] ?>"><?= htmlspecialchars($data_top_heute['l_user'], ENT_QUOTES | ENT_XML1) ?></user>
<?php $j++; endwhile; ?>
</toplist>
</stats>

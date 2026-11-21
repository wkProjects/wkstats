<?php
require_once __DIR__ . '/../../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->safeLoad();

header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src * data:; object-src 'none'; frame-ancestors https://*.webkicks.de; form-action 'self'; base-uri 'self'; manifest-src 'self'");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
$locale  = setlocale(LC_TIME, 'de_DE.utf8');
$folder_level = "";
$i = 0;
// On the command line (cron) there is no document root and no request, hence the fallbacks
define("BASE", (!empty($_SERVER["DOCUMENT_ROOT"]) ? $_SERVER["DOCUMENT_ROOT"] : dirname(__DIR__))."/");
//define("INC", BASE."includes");
// Public address from the environment (COOLIFY_URL / DDEV_PRIMARY_URL, see siteUrl()), never from request
// headers like Host or X-Forwarded-*: those can be forged and would end up in <base href>, redirects and links.
if (siteUrl() === null && PHP_SAPI !== 'cli') {
  error_log("Neither COOLIFY_URL nor DDEV_PRIMARY_URL is set; URL falls back to '/' and absolute links (e.g. embed codes) will be wrong");
}
define("URL", siteUrl() ?? "/");
const STYLESHEETS = ["blue","gray","green","orange","pink","red"];
const STYLENAMES = ["Blau","Grau","Grün","Orange","Pink","Rot"];

/**
 * Start the session with the same cookie settings everywhere. Different settings in different
 * places create two PHPSESSID cookies (with and without Domain), and PHP then reads the wrong one.
 * With $onlyIfCookie, no session (and no cookie) is created for visitors who don't have one yet.
 */
function startSession(bool $onlyIfCookie = true): void {
	if (session_status() !== PHP_SESSION_NONE || ($onlyIfCookie && !isset($_COOKIE[session_name()]))) {
		return;
	}
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'domain' => '',      // host-only cookie
		'secure' => true,
		'httponly' => true,
	]);
	session_start();
}

/**
 * Public address of the site for links in e-mails, or null if not configured.
 * Never taken from request headers (Host / X-Forwarded-*), and also works in cron (CLI).
 * Sources, first one set wins (container variables, hence getenv() first):
 *  - COOLIFY_URL: set by Coolify; with several domains a comma-separated list, the first entry is used
 *  - DDEV_PRIMARY_URL: set by DDEV for local development
 */
function siteUrl(): ?string {
	foreach (['COOLIFY_URL', 'DDEV_PRIMARY_URL'] as $name) {
		$value = (string)(getenv($name) ?: ($_ENV[$name] ?? ($_SERVER[$name] ?? '')));
		$first = trim(explode(",", $value)[0]);
		if ($first !== '') {
			return rtrim($first, "/") . "/";
		}
	}
	return null;
}

/**
 * Delete the session cookie the old login code set with Domain=<SERVER_NAME>.
 * Browsers keep it next to the host-only cookie and may send it first.
 */
function deleteLegacySessionCookie(): void {
	if (!empty($_SERVER['SERVER_NAME'])) {
		setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'domain' => $_SERVER['SERVER_NAME'], 'secure' => true, 'httponly' => true]);
	}
}

/**
 * ID of the logged-in chat whose statistics the current request may read, or null if not logged in.
 */
function statsUserId(): ?int {
	startSession();
	if (empty($_SESSION['angemeldet']) || empty($_SESSION['u_id'])) {
		return null;
	}
	return (int)$_SESSION['u_id'];
}

function dbconnect(): PDO {
	$port = intval($_ENV["DB_PORT"] ?? 0) ?: 3306;
	$dsn = "mysql:host=" . $_ENV["DB_HOST"] . ";port=" . $port . ";dbname=" . $_ENV["DB_NAME"] . ";charset=utf8mb4";
	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH,
		PDO::ATTR_EMULATE_PREPARES => false,
		// Keep the mysqli behaviour of returning every column as a string.
		PDO::ATTR_STRINGIFY_FETCHES => true,
	];
	if (intval($_ENV["DB_SSL"] ?? 0) === 1 && !in_array($_ENV['DB_HOST'], ["127.0.0.1", "localhost"])) {
		$options[Pdo\Mysql::ATTR_SSL_CA] = $_ENV["DB_SSL_CA_FILE"];
		$options[Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
	}
	try {
		return new PDO($dsn, $_ENV["DB_USER"], $_ENV["DB_PASS"], $options);
	} catch (PDOException $e) {
		error_log("Database connection failed: " . $e->getMessage());
		die("<div style='font-family:Verdana;text-align:center;'><strong>Konnte keine Datenbankverbindung aufbauen</strong></div>");
	}
}


$dblink = dbconnect();

/**
 * Runs a query. Pass user-supplied values as positional `?` parameters, never by
 * concatenating them into $query. Returns false on error (logged).
 */
function dbquery(string $query, array $params = []): PDOStatement|false {
	global $dblink;
	try {
		if ($params === []) {
			return $dblink->query($query);
		}
		$stmt = $dblink->prepare($query);
		$stmt->execute(array_values($params));
		return $stmt;
	} catch (PDOException $e) {
		error_log("Database query failed: " . $e->getMessage() . " -- " . $query);
		return false;
	}
}

function dbrows(PDOStatement|false $result): int {
	return $result === false ? 0 : $result->rowCount();
}

function dbarray(PDOStatement|false $result): array|false {
	return $result === false ? false : $result->fetch(PDO::FETCH_BOTH);
}

function getNameById($id){
	$result_name=dbquery("SELECT `u_nick` FROM `userData` WHERE `u_id`=? LIMIT 1", [$id]);
        $data_name=dbarray($result_name);
        $name=$data_name['u_nick'];
	return $name;
}

function convertByte($num){
	if ($num<1024){
		return $num." B";
	}elseif ($num/1024 < 1024){
		return round($num/1024,2)." KB";
	}elseif ($num/(1024*1024) < 1024){
		return round($num/(1024*1024),2)." MB";
	}elseif ($num/(1024*1024*1024) < 1024){
		return round($num/(1024*1024*1024),2)." GB";
	}
}

/**
 * Escape a value for HTML text and attributes. Existing entities are kept as they are,
 * because older rows (e.g. u_page) were stored already entity-encoded.
 */
function e($value): string {
	return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

/**
 * Return $url if it is a valid http(s) URL, otherwise "". Blocks javascript:, data:,
 * file paths and PHP stream wrappers (php://, phar:// ...) for links and server-side fetches.
 */
function safeUrl($url): string {
	$url = trim(html_entity_decode((string)$url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
	if (!preg_match('~^https?://~i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
		return "";
	}
	return $url;
}

/**
 * Allow cron scripts only from the command line, or over HTTP with the secret from CRON_TOKEN
 * sent as "X-Cron-Token" header. IP-based rules alone don't work behind a reverse proxy.
 */
function requireCronAccess(): void {
	if (PHP_SAPI === 'cli') {
		return;
	}
	$token = (string)($_ENV['CRON_TOKEN'] ?? '');
	$given = (string)($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
	if ($token === '' || !hash_equals($token, $given)) {
		http_response_code(403);
		exit("Forbidden\n");
	}
}

function redirect($location, $script = true) {
	if (!$script) {
		header("Location: ".str_replace("&amp;", "&", $location));
		exit;
	} else {
		// Output has usually started already, so fall back to a meta refresh (no inline script, CSP-safe)
		$location = str_replace("&amp;", "&", $location);
		if (!headers_sent()) {
			header("Location: ".$location);
			exit;
		}
		$url = htmlspecialchars($location);
		die("<meta http-equiv=\"refresh\" content=\"0;url=$url\" /><p><a href=\"$url\">Weiter</a></p>\n");
	}
}

function checkchat($s,$c) {
	$result=dbquery("SELECT `u_id` FROM `userData` WHERE `u_server`=? AND `u_chat`=? LIMIT 1", [$s, $c]);
	return dbrows($result)==1;
}

function checkuser($str) {
	$result=dbquery("SELECT `u_id` FROM `userData` WHERE `u_nick`=?", [$str]);
	return dbrows($result)>0;
}

function checkmail($str) {
	// No address is not "already in use" (the e-mail address is optional)
	if ((string)$str === '') {
		return false;
	}
	$result=dbquery("SELECT `u_id` FROM `userData` WHERE `u_mail`=?", [$str]);
	return dbrows($result)>0;
}

function showgraph($x,$y) {
	if ($x==0 && $y==0){
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td style='width:100%;border:1px solid #000;text-align:center;'><small style='font-weight: bold;'>Keine Logins gezählt :(</small></td></tr></table>";
	}elseif ($x==0){
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td class='guest_graph' style='width:100%;'><small style='font-weight: bold;'>100%</small></td></tr></table>";
	}elseif ($y==0){
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td class='reg_graph' style='width:100%;'><small style='font-weight: bold;'>100%</small></td></tr></table>";
	}else{
		$total=$x+$y;
		$a=round(($x/$total)*100);
		$b=round(($y/$total)*100);
		$a=str_replace(",",".",$a);
		$b=str_replace(",",".",$b);
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td class='reg_graph' style='width:".$a."%;'><small style='font-weight: bold;'>".$a."%</small></td><td class='guest_graph' style='width:".$b."%;'><small style='font-weight: bold;'>".$b."%</small></td></tr></table>";
	}
	return $graph;
}

function parse_smilies($inhalt) {
	$inhalt = preg_replace("/:-?\)/si", "$1<img src=\"style/images/smileys/happy.png\" alt=\":-)\" />", $inhalt);
	$inhalt = preg_replace("/:-?\(/si", "<img src=\"style/images/smileys/unhappy.png\" alt=\":-(\" />", $inhalt);
	$inhalt = preg_replace("/:-?D/si", "<img src=\"style/images/smileys/lach.png\" alt=\":-D\" />", $inhalt);
	$inhalt = preg_replace("/:-?P/si", "<img src=\"style/images/smileys/zunge.png\" alt=\":-P\" />", $inhalt);
	$inhalt = preg_replace("/;-?\)/si", "<img src=\"style/images/smileys/zwinker.png\" alt=\";-)\" />", $inhalt);
	return $inhalt;
}

function formatExistTime(DateInterval $interval) {
    $result = "";
    if ($interval->y) { $result .= $interval->format("%y Jahren"); }
    if ($interval->m) { $result .= $interval->format(", %m Monaten"); }
    if ($interval->d) { $result .= $interval->format(" und %d Tagen "); }

    return $result;
}

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/passwords.inc.php';
require_once __DIR__ . '/toplist.inc.php';

<?php
use WkStats\Session;
use WkStats\Url;

require_once __DIR__ . '/../bootstrap.php';
Session::end();
Url::redirect(URL);

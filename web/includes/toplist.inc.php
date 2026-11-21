<?php
const TOPLIST_DAYS = 90;

// All three return HTML-escaped strings, ready for output.
function generateChatUrl($server, $cid, $page="") {
    $page = safeUrl($page);
    return e($page !== "" ? $page : "https://server".(int)$server.".webkicks.de/".rawurlencode($cid)."/");
}

function generateChatTitle($server, $cid, $title="") {
    return !empty($title) ? e($title) : e("server$server / $cid");
}

function generateChatName($server, $cid, $name="") {
    return !empty($name) ? e($name) : e("server$server / $cid");
}


<?php
const TOPLIST_DAYS = 90;

function generateChatUrl($server, $cid, $page="") {
    return !empty($page) ? htmlentities($page) : "https://server$server.webkicks.de/$cid/";
}

function generateChatTitle($server, $cid, $title="") {
    return !empty($title) ? htmlentities($title) : "server$server / $cid";
}

function generateChatName($server, $cid, $name="") {
    return !empty($name) ? htmlentities($name) : "server$server / $cid";
}


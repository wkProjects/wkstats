<?php
const TOPLIST_DAYS = 90;

function generateChatUrl($server, $cid, $page="") {
    return !empty($page) ? $page : "https://server$server.webkicks.de/$cid/";
}

function generateChatTitle($server, $cid, $title="") {
    return !empty($title) ? $title : "server$server / x$cid";
}

function generateChatName($server, $cid, $name="") {
    return !empty($name) ? $name : "server$server / x$cid";
}


<?php

$dt = new DateTime("@1385405629");
$dt->setTimezone(new DateTimeZone("Europe/Berlin"));
var_dump($dt);

echo $dt->format("d.m.Y H:i:s");

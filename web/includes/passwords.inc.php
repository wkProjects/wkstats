<?php

// Applies whenever a password is set (registration, profile page, reset); existing shorter passwords still work for login
const PASSWORD_MIN_LENGTH = 8;

const ARGON_PARAMS = [
  "memory_cost" => 16384,
  "time_cost" => 6,
  "threads" => 4
];


function random_str($length, $keyspace = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ')
{
    $pieces = [];
    $max = mb_strlen($keyspace, '8bit') - 1;
    for ($i = 0; $i < $length; ++$i) {
        $pieces []= $keyspace[random_int(0, $max)];
    }
    return implode('', $pieces);
}

function cryptpw($password){
    return password_hash($password, PASSWORD_ARGON2ID, ARGON_PARAMS);
}

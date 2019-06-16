<?php
$start = microtime(true);
$hash = password_hash("test", PASSWORD_ARGON2ID, [
  "memory_cost" => 65536,
  "time_cost" => 6,
  "threads" => 8
]);
$end = microtime(true);

echo "<pre>";
echo "PASSWORD_ARGON2_DEFAULT_TIME_COST: " . PASSWORD_ARGON2_DEFAULT_TIME_COST . PHP_EOL;
echo "PASSWORD_ARGON2_DEFAULT_MEMORY_COST: " . PASSWORD_ARGON2_DEFAULT_MEMORY_COST . PHP_EOL;
echo "PASSWORD_ARGON2_DEFAULT_THREADS: " . PASSWORD_ARGON2_DEFAULT_THREADS . PHP_EOL;
echo $end - $start . PHP_EOL;
echo $hash;
echo "</pre>";
?>

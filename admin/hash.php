<?php
$password = 'siapaitujaved';

$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password asli:".$password. "<br>";
echo "Password hash:" .$hash;
?>
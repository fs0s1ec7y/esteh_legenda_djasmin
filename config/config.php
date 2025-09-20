<?php
$host = "localhost";
$user = "root";
$pass = "javed200865";
$db = "estehlegenda";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("koneksi gagal:" .mysqli_connect_error());
}
?>
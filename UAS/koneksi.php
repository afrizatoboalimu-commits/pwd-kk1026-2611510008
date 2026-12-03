<?php
$host     = "localhost";
$username = "root";
$password = "";
$database = "db_pwd_2611510008";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi ke basis data gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

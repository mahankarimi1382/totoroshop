<?php
$host = "localhost";
$user = "vafa_user";
$pass = "^4@EUekboLy0LDGy";
$dbname = "vafa_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("DB Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

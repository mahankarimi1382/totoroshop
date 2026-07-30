<?php
header('Content-Type: application/json; charset=utf-8');
require "config/db.php";

$result = mysqli_query($conn, "SELECT cost FROM shipping_settings ORDER BY id DESC LIMIT 1");
$row = mysqli_fetch_assoc($result);

echo json_encode([
    'success' => true,
    'cost' => $row ? (int)$row['cost'] : 180000
]);
<?php
require "auth_check.php";
require "../config/db.php";
header("Content-Type: application/json");

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT size_id, is_in_stock 
        FROM product_sizes 
        WHERE product_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    echo json_encode([
        "success" => true,
        "data" => mysqli_fetch_all($result, MYSQLI_ASSOC)
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Product ID is required"
    ]);
}
?>
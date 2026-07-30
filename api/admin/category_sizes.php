<?php
require "auth_check.php";
require "../config/db.php";
header("Content-Type: application/json");

$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

if ($category_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT id, size_name 
        FROM category_sizes 
        WHERE category_id = ? AND is_enabled = 1 
        ORDER BY sort_order ASC
    ");
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    echo json_encode([
        "success" => true,
        "data" => mysqli_fetch_all($result, MYSQLI_ASSOC)
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Category ID is required"
    ]);
}
?>
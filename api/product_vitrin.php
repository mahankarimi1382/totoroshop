<?php
header('Content-Type: application/json; charset=utf-8');
require "config/db.php";

try {
    $sql = "SELECT
                id,
                name,
                price,
                image,
                is_sold_out
            FROM products
            WHERE is_vitrin = 1
            ORDER BY created_at DESC";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        echo json_encode([
            "success" => false,
            "message" => mysqli_error($conn)
        ]);
        exit;
    }

    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $products
    ]);
} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
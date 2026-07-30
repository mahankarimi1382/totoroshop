<?php
header('Content-Type: application/json; charset=utf-8');
require "config/db.php";

if (!isset($_GET['ids'])) {
    echo json_encode(["success" => false, "message" => "ids parameter required"]);
    exit;
}

try {
    $ids = $_GET['ids'];
    $idArray = explode(",", $ids);
    $cleanIds = array_map('intval', $idArray);

    if (empty($cleanIds)) {
        echo json_encode(["success" => true, "data" => []]);
        exit;
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $sql = "SELECT * FROM products WHERE id IN ($placeholders)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        $types = str_repeat('i', count($cleanIds));
        mysqli_stmt_bind_param($stmt, $types, ...$cleanIds);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

        // گرفتن سایزها با وضعیت
        foreach ($products as &$product) {
            $product_id = $product['id'];
            
            $sizeStmt = mysqli_prepare($conn, "
                SELECT ps.size_id, ps.is_in_stock, cs.size_name 
                FROM product_sizes ps
                JOIN category_sizes cs ON ps.size_id = cs.id
                WHERE ps.product_id = ?
                ORDER BY cs.sort_order ASC
            ");
            mysqli_stmt_bind_param($sizeStmt, "i", $product_id);
            mysqli_stmt_execute($sizeStmt);
            $sizeResult = mysqli_stmt_get_result($sizeStmt);
            
            $product['sizes'] = [];
            while ($row = mysqli_fetch_assoc($sizeResult)) {
                $product['sizes'][] = [
                    'id' => $row['size_id'],
                    'size_name' => $row['size_name'],
                    'is_in_stock' => (bool)$row['is_in_stock']
                ];
            }
        }

        echo json_encode([
            "success" => true,
            "data" => $products
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>
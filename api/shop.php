<?php
header('Content-Type: application/json; charset=utf-8');
require "config/db.php";

$response = [
    'success' => false,
    'data' => []
];

try {

    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
    $is_featured = isset($_GET['is_featured']) ? intval($_GET['is_featured']) : 0;

    // فقط محصولاتی که قابل نمایش هستند
    $sql = "
        SELECT
            id,
            name,
            price,
            image,
            is_sold_out,
            is_show,
            created_at
        FROM products
        WHERE is_show = 1
    ";

    $params = [];
    $types = "";

    // جستجو
    if ($q !== '') {
        $sql .= " AND name LIKE ?";
        $params[] = "%{$q}%";
        $types .= "s";
    }

    // فیلتر دسته‌بندی
    if ($category_id > 0) {
        $sql .= " AND category_id = ?";
        $params[] = $category_id;
        $types .= "i";
    }

    // فقط محصولات ویژه
    if ($is_featured === 1) {
        $sql .= " AND is_featured = 1";
    }

    // مرتب‌سازی
    $sql .= " ORDER BY created_at DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $response['success'] = true;
    $response['data'] = $products;

} catch (Exception $e) {

    $response['success'] = false;
    $response['message'] = $e->getMessage();

}

echo json_encode($response);
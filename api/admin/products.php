<?php
require "auth_check.php";
require "../config/db.php";
header("Content-Type: application/json");

$method = $_SERVER['REQUEST_METHOD'];

function uploadProductImage($file)
{
    $uploadDir = "../../assets/pics/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    if ($file["size"] > 5 * 1024 * 1024) {
        return null;
    }
    $tmp = $file["tmp_name"];
    $info = getimagesize($tmp);
    if (!$info) {
        return null;
    }
    switch ($info["mime"]) {
        case "image/jpeg": $image = imagecreatefromjpeg($tmp); break;
        case "image/png": $image = imagecreatefrompng($tmp); break;
        case "image/webp": $image = imagecreatefromwebp($tmp); break;
        default: return null;
    }
    $fileName = time() . "_" . rand(1000, 9999) . ".webp";
    $path = $uploadDir . $fileName;
    imagewebp($image, $path, 80);
    imagedestroy($image);
    return "../assets/pics/" . $fileName;
}
function uploadSecondaryImages($files)
{
    $uploadDir = "../../assets/pics/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $savedPaths = [];
    $count = count($files["name"]);
    for ($i = 0; $i < $count; $i++) {
        if ($files["error"][$i] !== 0) continue;
        if ($files["size"][$i] > 5 * 1024 * 1024) continue;

        $tmp = $files["tmp_name"][$i];
        $info = getimagesize($tmp);
        if (!$info) continue;

        switch ($info["mime"]) {
            case "image/jpeg": $image = imagecreatefromjpeg($tmp); break;
            case "image/png": $image = imagecreatefrompng($tmp); break;
            case "image/webp": $image = imagecreatefromwebp($tmp); break;
            default: continue 2;
        }

        $fileName = time() . "_" . rand(1000, 9999) . "_" . $i . ".webp";
        $path = $uploadDir . $fileName;
        imagewebp($image, $path, 80);
        imagedestroy($image);
        $savedPaths[] = "../assets/pics/" . $fileName;
    }
    return $savedPaths;
}
if ($method === "GET") {
    if (isset($_GET["id"])) {
        $id = intval($_GET["id"]);
        $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        echo json_encode(["success" => true, "data" => $product]);
    } else {
        $res = mysqli_query($conn, "
            SELECT p.*, c.name AS category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            ORDER BY p.created_at DESC
        ");
        echo json_encode(["success" => true, "data" => mysqli_fetch_all($res, MYSQLI_ASSOC)]);
    }
} 
elseif ($method === "POST") {
    $id = isset($_POST["id"]) && !empty($_POST["id"]) ? intval($_POST["id"]) : null;
    $name = $_POST["name"] ?? "";
    $description = $_POST["description"] ?? "";
    $price = $_POST["price"] ?? 0;
    $category_id = !empty($_POST["category_id"]) ? intval($_POST["category_id"]) : null;
    $order_limit = intval($_POST["order_limit"] ?? 0);
    $is_featured = intval($_POST["is_featured"] ?? 0);
    $is_vitrin = intval($_POST["is_vitrin"] ?? 0);
    $is_sold_out = intval($_POST["is_sold_out"] ?? 0);
    $is_collection = intval($_POST["is_collection"] ?? 0);
$is_show = intval($_POST["is_show"] ?? 1);
$colors = isset($_POST["colors"]) ? $_POST["colors"] : "";
    if (empty($name)) {
        echo json_encode(["success" => false, "message" => "Name is required"]);
        exit;
    }

    $imagePath = (isset($_FILES["image"]) && $_FILES["image"]["error"] === 0) 
        ? uploadProductImage($_FILES["image"]) 
        : null;
$secondaryImagesJson = null;
    $clearSecondaryImages = isset($_POST["clear_secondary_images"]) && $_POST["clear_secondary_images"] == "1";

    if (isset($_FILES["secondary_images"]) && !empty($_FILES["secondary_images"]["name"][0])) {
        $secondaryPaths = uploadSecondaryImages($_FILES["secondary_images"]);
        if (!empty($secondaryPaths)) {
            $secondaryImagesJson = json_encode($secondaryPaths, JSON_UNESCAPED_UNICODE);
        }
    } elseif ($clearSecondaryImages) {
        $secondaryImagesJson = "__CLEAR__";
    }
    mysqli_begin_transaction($conn);

    try {
if ($id) {
            $fields = "name=?, description=?, price=?, category_id=?, order_limit=?, is_featured=?, is_vitrin=?, is_sold_out=?, is_collection=?, is_show=?, colors=?";
            $types = "ssdiiiiiiis";
            $params = [$name, $description, $price, $category_id, $order_limit, $is_featured, $is_vitrin, $is_sold_out, $is_collection, $is_show, $colors];

            if ($imagePath) {
                $fields .= ", image=?";
                $types .= "s";
                $params[] = $imagePath;
            }
if ($secondaryImagesJson === "__CLEAR__") {
                $fields .= ", secondary_images=NULL";
            } elseif ($secondaryImagesJson !== null) {
                $fields .= ", secondary_images=?";
                $types .= "s";
                $params[] = $secondaryImagesJson;
            }

            $types .= "i";
            $params[] = $id;

            $stmt = mysqli_prepare($conn, "UPDATE products SET $fields WHERE id=?");
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        } else {
            $fields = "name, description, price, category_id, order_limit, is_featured, is_vitrin, is_sold_out, is_collection, is_show, colors";
            $placeholders = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
            $types = "ssdiiiiiiis";
            $params = [$name, $description, $price, $category_id, $order_limit, $is_featured, $is_vitrin, $is_sold_out, $is_collection, $is_show, $colors];

            if ($imagePath) {
                $fields .= ", image";
                $placeholders .= ", ?";
                $types .= "s";
                $params[] = $imagePath;
            }
if ($secondaryImagesJson === "__CLEAR__") {
                // موقع ساخت محصول جدید، پاک کردن معنی نداره، نادیده می‌گیریم
            } elseif ($secondaryImagesJson !== null) {
                $fields .= ", secondary_images";
                $placeholders .= ", ?";
                $types .= "s";
                $params[] = $secondaryImagesJson;
            }

            $stmt = mysqli_prepare($conn, "INSERT INTO products ($fields, created_at) VALUES ($placeholders, NOW())");
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);

        $product_id = $id ? $id : mysqli_insert_id($conn);

        // ذخیره سایزها - فقط تحویل فوری
        if (isset($_POST['sizes'])) {
            $sizes = json_decode($_POST['sizes'], true);
            if ($sizes && is_array($sizes)) {
                // حذف رکوردهای قبلی
                $stmt = mysqli_prepare($conn, "DELETE FROM product_sizes WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $product_id);
                mysqli_stmt_execute($stmt);

                // اضافه کردن سایزهای جدید
                $insertStmt = mysqli_prepare($conn, "
                    INSERT INTO product_sizes 
                    (product_id, size_id, is_in_stock, is_orderable) 
                    VALUES (?, ?, ?, 1)
                ");
                foreach ($sizes as $size) {
                    $size_id = intval($size['size_id']);
                    $is_in_stock = intval($size['is_in_stock'] ?? 0);
                    mysqli_stmt_bind_param($insertStmt, "iii", $product_id, $size_id, $is_in_stock);
                    mysqli_stmt_execute($insertStmt);
                }
            }
        }

        mysqli_commit($conn);
        echo json_encode(["success" => true, "id" => $product_id]);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
} 
elseif ($method === "DELETE") {
    $id = intval($_GET["id"]);
    $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    echo json_encode(["success" => true]);
}
?>
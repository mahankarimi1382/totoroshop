<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

// ⚠️ این خط رو با همون شرط احراز هویتی که توی stats.php دارید جایگزین کنید
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

require "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $cost = isset($data['cost']) ? (int)$data['cost'] : -1;

    if ($cost < 0) {
        echo json_encode(['success' => false, 'message' => 'مبلغ نامعتبر است']);
        exit;
    }

    // اگه ردیفی وجود داره آپدیت کن، وگرنه بساز
    $check = mysqli_query($conn, "SELECT id FROM shipping_settings ORDER BY id DESC LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        $row = mysqli_fetch_assoc($check);
        $stmt = mysqli_prepare($conn, "UPDATE shipping_settings SET cost = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $cost, $row['id']);
        mysqli_stmt_execute($stmt);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO shipping_settings (cost) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "i", $cost);
        mysqli_stmt_execute($stmt);
    }

    echo json_encode(['success' => true, 'message' => 'نرخ حمل‌ونقل ذخیره شد']);
    exit;
}

// GET: خواندن مقدار فعلی
$result = mysqli_query($conn, "SELECT cost FROM shipping_settings ORDER BY id DESC LIMIT 1");
$row = mysqli_fetch_assoc($result);
echo json_encode(['success' => true, 'cost' => $row ? (int)$row['cost'] : 0]);
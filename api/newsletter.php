<?php
header('Content-Type: application/json; charset=utf-8');
require "config/db.php";
$data = json_decode(file_get_contents('php://input'), true);
$phone = trim($data['phone'] ?? '');
if (empty($phone) || strlen($phone) < 10) {
    echo json_encode(['success' => false, 'message' => 'شماره معتبر وارد کنید']);
    exit;
}
try {
    // چک کنیم قبلاً ثبت شده یا نه
    $stmt = mysqli_prepare($conn, "SELECT id FROM customers WHERE phone_number = ?");
    mysqli_stmt_bind_param($stmt, "s", $phone);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($result) > 0) {
        echo json_encode(['success' => true, 'message' => 'قبلاً ثبت شده', 'isNew' => false]);
    } else {
        // address و postal_code رو خالی می‌فرستیم چون احتمالاً NOT NULL هستن
        // (مشتری خبرنامه هنوز آدرسی وارد نکرده، فقط شماره داره)
        $insertStmt = mysqli_prepare($conn, "INSERT INTO customers (full_name, phone_number, address, postal_code) VALUES ('مهمان', ?, '', '')");
        mysqli_stmt_bind_param($insertStmt, "s", $phone);
        mysqli_stmt_execute($insertStmt);
        echo json_encode(['success' => true, 'message' => 'ثبت شد', 'isNew' => true]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطا در ثبت', 'debug' => $e->getMessage()]);
}
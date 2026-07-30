<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require "config/db.php";

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'دیتا ارسال نشد']);
    exit;
}

$customer = $data['customer'] ?? null;
$items = $data['items'] ?? [];
$totalPrice = $data['totalPrice'] ?? 0;

if (!$customer || empty($items) || $totalPrice <= 0) {
    echo json_encode(['success' => false, 'message' => 'اطلاعات سفارش ناقص است']);
    exit;
}

if (!isset($customer['fullName'], $customer['phone'], $customer['address'], $customer['postalCode'])) {
    echo json_encode(['success' => false, 'message' => 'اطلاعات مشتری ناقص است']);
    exit;
}

// ==================== ثبت یا بروزرسانی مشتری (همون منطق قبلی، فقط زودتر اجرا میشه) ====================
$stmt = mysqli_prepare($conn, "SELECT id FROM customers WHERE phone_number = ?");
mysqli_stmt_bind_param($stmt, "s", $customer['phone']);
mysqli_stmt_execute($stmt);
$resultCust = mysqli_stmt_get_result($stmt);
$custRow = mysqli_fetch_assoc($resultCust);

if ($custRow) {
    $customerId = $custRow['id'];
    $update = mysqli_prepare($conn, "UPDATE customers SET full_name = ?, address = ?, postal_code = ? WHERE id = ?");
    mysqli_stmt_bind_param($update, "sssi", $customer['fullName'], $customer['address'], $customer['postalCode'], $customerId);
    mysqli_stmt_execute($update);
} else {
    $insert = mysqli_prepare($conn, "INSERT INTO customers (full_name, phone_number, address, postal_code) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insert, "ssss", $customer['fullName'], $customer['phone'], $customer['address'], $customer['postalCode']);
    mysqli_stmt_execute($insert);
    $customerId = mysqli_insert_id($conn);
}

// ==================== ثبت سفارش با وضعیت Pending، قبل از رفتن به درگاه ====================
// این کار تضمین می‌کنه اگه بعد از این خط هر ارور یا قطعی‌ای پیش بیاد، رد سفارش تو دیتابیس هست
$orderStmt = mysqli_prepare($conn, "INSERT INTO orders (customer_id, total_price, status) VALUES (?, ?, 'Pending')");
mysqli_stmt_bind_param($orderStmt, "id", $customerId, $totalPrice);
mysqli_stmt_execute($orderStmt);
$orderId = mysqli_insert_id($conn);

$itemStmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, size, quantity, price) VALUES (?, ?, ?, ?, ?)");
foreach ($items as $item) {
    mysqli_stmt_bind_param($itemStmt, "iisid",
        $orderId,
        $item['id'],
        $item['size'],
        $item['quantity'],
        $item['price']
    );
    mysqli_stmt_execute($itemStmt);
}

// ==================== درخواست پرداخت زرین‌پال ====================
$merchant_id = "39f46fd9-14ce-4ed9-8a8c-8b16ab2f5811";
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$callback_url = $protocol . $_SERVER['HTTP_HOST'] . "/api/verify.php?order_id=" . $orderId;

$paymentData = [
    "merchant_id"  => $merchant_id,
    "amount"       => (int)$totalPrice * 10, // به ریال
    "description"  => "پرداخت سفارش شماره " . $orderId,
    "callback_url" => $callback_url,
    "metadata"     => [
        "mobile" => $customer['phone'],
        "email"  => ""
    ]
];

$ch = curl_init("https://payment.zarinpal.com/pg/v4/payment/request.json");
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS     => json_encode($paymentData),
]);
$response = curl_exec($ch);
curl_close($ch);

if ($response === false) {
    echo json_encode(['success' => false, 'message' => 'خطا در ارتباط با زرین‌پال']);
    exit;
}

$result = json_decode($response, true);

if (isset($result['data']['authority']) && $result['data']['code'] == 100) {
    $authority = $result['data']['authority'];

    // ذخیره authority روی همون سفارش، برای پیدا کردنش در verify.php
    $updateAuth = mysqli_prepare($conn, "UPDATE orders SET authority = ? WHERE id = ?");
    mysqli_stmt_bind_param($updateAuth, "si", $authority, $orderId);
    mysqli_stmt_execute($updateAuth);

    echo json_encode([
        "success"     => true,
        "payment_url" => "https://payment.zarinpal.com/pg/StartPay/" . $authority
    ]);
} else {
    // اگه لینک پرداخت گرفته نشد، سفارش رو Rejected می‌کنیم که تو دیتابیس بلاتکلیف نمونه
    $failStmt = mysqli_prepare($conn, "UPDATE orders SET status = 'Rejected' WHERE id = ?");
    mysqli_stmt_bind_param($failStmt, "i", $orderId);
    mysqli_stmt_execute($failStmt);

    echo json_encode([
        "success"  => false,
        "message"  => "خطا در دریافت لینک پرداخت",
        "zarinpal" => $result
    ]);
}
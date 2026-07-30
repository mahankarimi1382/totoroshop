<?php
require "config/db.php";
require "sms_helper.php";   // ← اضافه شد

$merchant_id = "39f46fd9-14ce-4ed9-8a8c-8b16ab2f5811";
$authority = $_GET['Authority'] ?? null;
$status = $_GET['Status'] ?? null;
$orderId = $_GET['order_id'] ?? null;

if (!$authority || !$orderId) {
    echo "اطلاعات پرداخت ناقص است.";
    exit;
}

// پیدا کردن سفارش + اطلاعات مشتری
$stmt = mysqli_prepare($conn, "
    SELECT o.id, o.total_price, o.status, o.customer_id, 
           c.full_name, c.phone_number 
    FROM orders o 
    JOIN customers c ON o.customer_id = c.id 
    WHERE o.id = ? AND o.authority = ?
");
mysqli_stmt_bind_param($stmt, "is", $orderId, $authority);
mysqli_stmt_execute($stmt);
$orderResult = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($orderResult);

if (!$order) {
    echo "سفارش پیدا نشد.";
    exit;
}

// اگر قبلاً تایید شده
if ($order['status'] === 'Confirmed') {
    echo "
    <html lang='fa' dir='rtl'>
    <head><meta charset='UTF-8'><title>پرداخت موفق</title></head>
    <body style='font-family:tahoma;text-align:center;padding:40px'>
        <h2>این سفارش قبلا با موفقیت ثبت شده است ✅</h2>
        <p>شماره سفارش: {$order['id']}</p>
        <a href='../index.html'>بازگشت به صفحه اصلی</a>
    </body>
    </html>";
    exit;
}

// اگر پرداخت لغو یا ناموفق
if ($status !== "OK") {
    $failStmt = mysqli_prepare($conn, "UPDATE orders SET status = 'Rejected' WHERE id = ?");
    mysqli_stmt_bind_param($failStmt, "i", $orderId);
    mysqli_stmt_execute($failStmt);
    echo "
    <html lang='fa' dir='rtl'>
    <head><meta charset='UTF-8'><title>پرداخت ناموفق</title></head>
    <body style='font-family:tahoma;text-align:center;padding:40px'>
        <h2>پرداخت لغو شد یا ناموفق بود.</h2>
        <a href='../cart.html'>بازگشت به سبد خرید</a>
    </body>
    </html>";
    exit;
}

// Verify تراکنش
$verifyData = [
    "merchant_id" => $merchant_id,
    "amount" => (int)$order['total_price'] * 10,
    "authority" => $authority
];

$ch = curl_init("https://payment.zarinpal.com/pg/v4/payment/verify.json");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS => json_encode($verifyData),
]);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

if (!isset($result['data']['code']) || !in_array($result['data']['code'], [100, 101])) {
    $failStmt = mysqli_prepare($conn, "UPDATE orders SET status = 'Rejected' WHERE id = ?");
    mysqli_stmt_bind_param($failStmt, "i", $orderId);
    mysqli_stmt_execute($failStmt);
    echo "
    <html lang='fa' dir='rtl'>
    <head><meta charset='UTF-8'><title>پرداخت ناموفق</title></head>
    <body style='font-family:tahoma;text-align:center;padding:40px'>
        <h2>پرداخت تایید نشد ❌</h2>
        <a href='../cart.html'>بازگشت به سبد خرید</a>
    </body>
    </html>";
    exit;
}

$ref_id = $result['data']['ref_id'] ?? 'نامشخص';

// ==================== بروزرسانی وضعیت سفارش ====================
$update = mysqli_prepare($conn, "UPDATE orders SET status = 'Confirmed', ref_id = ? WHERE id = ?");
mysqli_stmt_bind_param($update, "si", $ref_id, $orderId);
mysqli_stmt_execute($update);

// ==================== ارسال پیامک‌ها (با الگوی ملی‌پیامک) ====================

function sendPatternSms($to, $bodyId, $args) {
    $apiUrl = 'https://console.melipayamak.com/api/send/shared/d9fbfee2f0f041309ece9bd10db1acba';

$stringArgs = array_map('strval', array_values($args));

$payload = [
    'bodyId' => $bodyId,
    'to'     => $to,
    'args'   => $stringArgs,
];
    $dataString = json_encode($payload, JSON_UNESCAPED_UNICODE);

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $dataString);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($dataString),
    ]);

    $result = curl_exec($ch);
    curl_close($ch);

    return json_decode($result, true);
}

// ۱. پیامک به ادمین (الگوی 495063: {0} شماره سفارش, {1} نام مشتری, {2} شماره تماس, {3} مبلغ)
$adminPhone = "09305485308";
sendPatternSms($adminPhone, 495063, [
    $orderId,
    $order['full_name'],
    $order['phone_number'],
    $order['total_price'],
]);

// ۲. پیامک به مشتری (الگوی 495064: {0} نام مشتری, {1} شماره سفارش, {2} کد پیگیری)
if (!empty($order['phone_number'])) {
    sendPatternSms($order['phone_number'], 495064, [
        $order['full_name'],
        $orderId,
        $ref_id,
    ]);
}
echo "
<html lang='fa' dir='rtl'>
<head><meta charset='UTF-8'><title>پرداخت موفق</title></head>
<body style='font-family:tahoma;text-align:center;padding:40px'>
    <h2>پرداخت با موفقیت انجام شد ✅</h2>
    <p>شماره سفارش: {$orderId}</p>
    <p>کد پیگیری: {$ref_id}</p>
    <script>localStorage.removeItem('cart');</script>
    <a href='../index.html'>بازگشت به صفحه اصلی</a>
</body>
</html>";
<?php
/**
 * Send SMS via Melipayamak REST "Shared Line / Pattern" service
 * Endpoint: POST send-sms.php
 * Params (JSON or POST): bodyId, to, args (array)
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'فقط متد POST مجاز است']);
    exit;
}

// خواندن ورودی‌ها (هم از فرم معمولی و هم از JSON پشتیبانی می‌کند)
$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) {
        $input = $json;
    }
}

$to     = isset($input['to']) ? trim($input['to']) : '';
$bodyId = isset($input['bodyId']) ? intval($input['bodyId']) : 0;
$args   = isset($input['args']) ? $input['args'] : [];

// اگر args به‌صورت رشته JSON فرستاده شده باشد (مثلاً از FormData)
if (is_string($args)) {
    $decoded = json_decode($args, true);
    $args = is_array($decoded) ? $decoded : [];
}

if ($to === '' || $bodyId === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'پارامترهای to و bodyId الزامی هستند']);
    exit;
}

/**
 * لیست سفید پترن‌های تاییدشده در ملی‌پیامک
 * کلید: bodyId | مقدار: تعداد متغیرهای مورد نیاز (args)
 * توجه: پترن‌هایی که هنوز "منتظر تایید" هستند اینجا بگذارید ولی
 * تا زمان تایید نهایی، استفاده از آن‌ها از سمت ملی‌پیامک خطا می‌دهد.
 */
$allowedPatterns = [
    495064 => 3, // پیامک تایید سفارش به مشتری: {0} نام, {1} شماره سفارش, {2} کد پیگیری
    495063 => 4, // اطلاع‌رسانی سفارش به ادمین: {0} شماره سفارش, {1} نام مشتری, {2} شماره تماس, {3} مبلغ
    495065 => 1, // پیام ثابت خوشامدگویی: {0} نام مشتری  -- (منتظر تایید)
];

if (!array_key_exists($bodyId, $allowedPatterns)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'کد الگوی ارسالی مجاز نیست']);
    exit;
}

$expectedArgsCount = $allowedPatterns[$bodyId];
if (!is_array($args) || count($args) !== $expectedArgsCount) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => "تعداد متغیرهای ارسالی نادرست است. الگوی انتخاب‌شده به {$expectedArgsCount} متغیر نیاز دارد."
    ]);
    exit;
}

// آدرس اختصاصی وب‌سرویس REST خط خدماتی (از پنل ملی‌پیامک > توسعه‌دهندگان)
$apiUrl = 'https://console.melipayamak.com/api/send/shared/d9fbfee2f0f041309ece9bd10db1acba';

$payload = [
    'bodyId' => $bodyId,
    'to'     => $to,
    'args'   => array_values($args), // اطمینان از اینکه آرایه ایندکس عددی دارد (نه آرایه انجمنی)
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
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطا در ارتباط با وب‌سرویس پیامک',
        'error'   => $curlError,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$response = json_decode($result, true);

if (!is_array($response)) {
    http_response_code(500);
    echo json_encode([
        'success'     => false,
        'message'     => 'پاسخ نامعتبر از سرویس پیامک دریافت شد',
        'raw_result'  => $result,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// recId معتبر (بدون status خطا) یعنی ارسال موفق بوده است
$recId  = $response['recId'] ?? null;
$status = $response['status'] ?? null;

if ($recId && empty($status)) {
    echo json_encode([
        'success'    => true,
        'message_id' => $recId,
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'success'    => false,
        'message'    => $status ?: 'ارسال پیامک ناموفق بود',
        'raw_result' => $response,
    ], JSON_UNESCAPED_UNICODE);
}
<?php
/**
 * تابع مشترک ارسال پیامک - برای استفاده در جاهای مختلف پروژه (خبرنامه، تایید سفارش و...)
 * منطق این تابع دقیقاً از send-sms.php گرفته شده تا رفتار یکسان بمونه.
 *
 * @param string $to    شماره گیرنده
 * @param string $text  متن پیامک
 * @param string $from  شماره خط اختصاصی فرستنده (اختیاری - اگه ندی از مقدار پیش‌فرض استفاده میشه)
 * @return array         ['success' => bool, 'message' => string, ...]
 */
function sendSms($to, $text, $from = '') {
    $username = "19305485308";
    $apiKey   = "cb5f4c0b-0834-4246-b0a2-3aa4406c38c2";

    // شماره خط اختصاصی پیش‌فرض - اگه پارامتر from خالی بود از این استفاده میشه
    $defaultFrom = "50004001548530";
    if ($from === '') {
        $from = $defaultFrom;
    }

    $errors = [
        '0'  => 'نام کاربری یا رمز عبور (APIKey) اشتباه است',
        '2'  => 'اعتبار حساب کافی نیست',
        '4'  => 'محدودیت تعداد گیرنده: حداکثر ۱۰۰ شماره در هر بار فراخوانی',
        '5'  => 'شماره فرستنده (from) معتبر نیست',
        '7'  => 'متن پیامک حاوی کلمه فیلترشده است',
        '9'  => 'ارسال از خطوط عمومی از طریق وب‌سرویس امکان‌پذیر نیست',
        '14' => 'متن پیامک حاوی لینک است',
        '15' => 'عدم وجود کلمه لغو۱۱ در انتهای متن پیامک',
    ];

    ini_set("soap.wsdl_cache_enabled", "0");

    try {
        $sms_client = new SoapClient(
            'https://api.payamak-panel.com/post/Smartsms.asmx?wsdl',
            array('encoding' => 'UTF-8', 'connection_timeout' => 15)
        );

        $parameters = array(
            'username'        => $username,
            'password'        => $apiKey,
            'to'              => $to,
            'text'            => $text,
            'from'            => $from,
            'fromSupportOne'  => '',
            'fromSupportTwo'  => '',
        );

        $result = $sms_client->SendSmartSMS($parameters)->SendSmartSMSResult;

        if (isset($errors[$result])) {
            return ['success' => false, 'raw_result' => $result, 'message' => $errors[$result]];
        }

        return ['success' => true, 'message_id' => $result];

    } catch (SoapFault $e) {
        error_log("SMS SEND FAILED (SoapFault): " . $e->getMessage());
        return ['success' => false, 'message' => 'خطا در ارتباط با وب‌سرویس پیامک', 'error' => $e->getMessage()];
    } catch (\Throwable $e) {
        error_log("SMS SEND FAILED (Throwable): " . $e->getMessage());
        return ['success' => false, 'message' => 'خطای ناشناخته', 'error' => $e->getMessage()];
    }
}
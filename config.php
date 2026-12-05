<?php
// بدء الجلسة (مرة واحدة فقط) مع إعدادات كوكي أكثر أماناً
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// وضع التطوير: اجعله false عند النشر
define('APP_DEBUG', true);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

// إعدادات المسارات
define('DATA_DIR', __DIR__ . '/data/');
define('DB_FILE', DATA_DIR . 'app.db'); // قاعدة بيانات SQLite تُنشأ تلقائياً عند أول تشغيل

if (!file_exists(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}

// إعدادات التطبيق
define('VAT_RATE', 0.15); // معدل الضريبة 15%
define('SITE_NAME', 'نظام الفواتير الضريبية|VAT System');
date_default_timezone_set('Asia/Riyadh');

// المسار الأساسي للمشروع (يضمن عمل الروابط حتى لو فُتح المجلد بدون / في آخر الرابط)
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE_URL', $scriptDir . '/');

// أنواع الحركات
define('TRANSACTION_TYPE_PURCHASE', 'purchase');
define('TRANSACTION_TYPE_SALE', 'sale');

// اللغة: العربية افتراضياً، ويتم التغيير عبر ?lang=ar|en
if (!isset($_SESSION['lang']) || !in_array($_SESSION['lang'], ['ar', 'en'], true)) {
    $_SESSION['lang'] = 'ar';
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    setcookie('lang', $_SESSION['lang'], time() + (86400 * 30), '/');
}

// تحميل ملف اللغة مرة واحدة فقط
// (كان require_once المكرر يُرجع true فيُفسد المتغير $lang)
$lang = require __DIR__ . '/lang/' . $_SESSION['lang'] . '.php';
if (!is_array($lang)) {
    die('ملف اللغة يجب أن يعيد مصفوفة صالحة');
}
$GLOBALS['lang'] = $lang;

// دالة الترجمة: t('key')
function t($key, $default = null) {
    return $GLOBALS['lang'][$key] ?? ($default ?? $key);
}
function trans($key, $default = '') { return t($key, $default !== '' ? $default : null); }

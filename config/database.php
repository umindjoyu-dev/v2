<?php
/**
 * نظام البوابة الذهبية V2 | موديول الاتصال المركزي والمؤمن بقاعدة البيانات
 * * المعمارية المستهدفة: دمج الأمان الصارم (إدارة السجلات والبيئة) مع نمط التصميم المفرد (Singleton)
 * المسؤولية: حماية النظام من الاختراقات، تتبع الأخطاء تقنياً، وتوحيد قنوات الاتصال بالـ DB
 * التحديث الأخير: 2026-05-27
 */

declare(strict_types=1);

// ====================================================================
// 1. موديول ضبط الأمان وهندسة سجلات الأخطاء (Error Logging Module)
// ====================================================================

// تفعيل تقارير الأخطاء بالكامل داخلياً
error_reporting(E_ALL);

// حظر عرض الأخطاء الصريحة للمستخدم النهائي نهائياً لمنع قراءة مسارات السيرفر
ini_set('display_errors', '0');

// تفعيل التوثيق المكتوب للأخطاء البرمجية
ini_set('log_errors', '1');

// تحديد المسار الديناميكي الآمن لملف سجل الأخطاء
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// النطاق الزمني للمنظومة (تم ضبطه على كازابلانكا لملائمة توقيت المشاريع المغربية الحية)
const APP_TIMEZONE = 'Africa/Casablanca';
date_default_timezone_set(APP_TIMEZONE);

// الرابط الأساسي للنظام (Base URL)
const BASE_URL = 'http://localhost/v2/';
// مثال السيرفر الحقيقي:
// const BASE_URL = 'https://yourdomain.com/';

// إنشاء مجلد السجلات بشكل تلقائي بصلاحيات آمنة (0755) إذا لم يكن موجوداً
if (!is_dir(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}


// ====================================================================
// 2. المحرك المركزي لإصدار الاتصال الموحد (Database Service Singleton)
// ====================================================================

/**
 * دالة مركزية لتأمين وإصدار اتصال قاعدة البيانات بنمط موحد ومحمي
 * تمنع تكرار فتح القنوات لنفس الطلب (Connection Pooling Concept)
 * * @return PDO
 * @throws Exception عند فشل الاتصال لحظر كشف البيانات الحساسة
 */
function getDBConnection(): PDO 
{
    // استخدام متغير ساكن (Static) للاحتفاظ بكائن الـ PDO وإعادة استخدامه طوال دورة حياة الطلب
    static $pdo = null;

    if ($pdo === null) {

        // أ) تحميل الإعدادات من ملف البيئة (.env) إن وجد
        $envFile = __DIR__ . '/../.env';
        if (file_exists($envFile)) {
            $envVars = parse_ini_file($envFile);
        } else {
            $envVars = [];
        }
        
        // ب) قراءة الإعدادات من ملف البيئة أو القيم الافتراضية للاختبار المحلي
        $db_host = $envVars['DB_HOST'] ?? '127.0.0.1';
        $db_name = $envVars['DB_NAME'] ?? 'golden_dashboard_v2';
        $db_user = $envVars['DB_USER'] ?? 'root';
        $db_pass = $envVars['DB_PASS'] ?? '';
        $charset = 'utf8mb4';

        // ب) صياغة سلسلة الاتصال الموحد DSN
        $dsn = "mysql:host=$db_host;dbname=$db_name;charset=$charset";
        
        // ج) مصفوفة الخيارات الإستراتيجية الصارمة للتأمين والأداء
        $options = [
            // تفعيل الاستثناءات الصارمة لمعالجة الأخطاء عبر كتل Try-Catch
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            
            // اعتماد جلب البيانات على هيئة مصفوفات ترابطية (Associative Arrays) كمعيار عام للمشروع
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            
            // إغلاق محاكاة الاستعلامات (Emulate Prepares) إجبارياً لضمان معالجة الـ SQL Injection حقيقياً من السيرفر
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            // إنشاء كائن الاتصال الفريد وتمريره للمتغير الساكن
            $pdo = new PDO($dsn, $db_user, $db_pass, $options);
            
        } catch (PDOException $e) {
            // تسجيل الخطأ التقني كاملاً بالتفصيل داخل ملف السجل المحمي لحقن المراقبة
            error_log("[Golden Gate V2 Connection Error]: " . $e->getMessage());
            
            // فحص نوع الطلب: إذا كان الطلب قادماً من موديول API (ينتظر JSON)
            if (isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false || 
                isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'فشل الاتصال الآمن بقاعدة البيانات الداخلية، تم تسجيل الحدث.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // إذا كان الطلب تصفحاً عادياً (HTML الواجهة)، يتم إلقاء استثناء نظيف لحجبه عن العميل
            throw new \Exception("عذراً، حدث خطأ حرج أثناء المزامنة مع نظام الهوية الإستراتيجي المركزي.");
        }
    }

    // إرجاع الاتصال المستقر الجاهز لتنفيذ الاستعلامات
    return $pdo;
}
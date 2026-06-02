<?php
/**
 * نظام البوابة الذهبية V2 | مسبار الفحص والتدقيق الرقمي (Debug Engine Probe)
 * المسؤولية: عزل وفحص كافة المتغيرات المستوردة، الجلسات الحية، وحالة الاتصال بقاعدة البيانات.
 * تحذير أمني: يتم تفعيل هذا الملف في بيئة التطوير فقط، ويجب حذفه أو إغلاقه قبل الرفع للإنتاج.
 */

declare(strict_types=1);

// 1. بدء الجلسة وتأمينها لفحص محتوياتها
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_use_only_cookies', '1');
    session_start();
}

$dbStatus = "لم يتم فحص الاتصال بعد";
$dbErrorDetails = null;
$userRowInDB = null;

// 2. محاولة اختبار الاتصال بقاعدة البيانات وجلب السجل حياً
try {
    $dbPath = __DIR__ . '/config/database.php';
    if (!file_exists($dbPath)) {
        $dbPath = __DIR__ . '/../config/database.php';
    }

    if (file_exists($dbPath)) {
        require_once $dbPath;
        if (function_exists('getDBConnection')) {
            $pdo = getDBConnection();
            $dbStatus = "✔ متصل بنجاح بقاعدة البيانات الموحدة V2";
            
            // إذا كان هناك معرف مستخدم في الجلسة، سنحاول جلب سجلّه فوراً للاختبار
            if (isset($_SESSION['user_id'])) {
                $checkStmt = $pdo->prepare("SELECT * FROM `users` WHERE `id` = ?");
                $checkStmt->execute([(int)$_SESSION['user_id']]);
                $userRowInDB = $checkStmt->fetch(PDO::FETCH_ASSOC);
            }
        } else {
            $dbStatus = "❌ ملف الداتابيز موجود ولكن الدالة getDBConnection() غير معرفة فيه.";
        }
    } else {
        $dbStatus = "❌ فشل النظام في العثور على ملف database.php في المسارات المتوقعة.";
    }
} catch (Exception $e) {
    $dbStatus = "❌ فشل حرج أثناء محاولة الاتصال بقاعدة البيانات.";
    $dbErrorDetails = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مسبار الفحص المعماري | البوابة الذهبية V2</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght=400;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Tajawal', sans-serif; background: #0f172a; color: #e2e8f0; padding: 20px; line-height: 1.6; }
        .probe-container { max-width: 1000px; margin: 0 auto; }
        .probe-header { border-bottom: 2px solid #d4af37; padding-bottom: 12px; margin-bottom: 24px; }
        .probe-card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-bottom: 20px; }
        .probe-title { font-size: 1.1rem; color: #d4af37; margin-top: 0; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
        pre { background: #090d16; padding: 14px; border-radius: 8px; overflow-x: auto; color: #38bdf8; font-family: 'Courier New', Courier, monospace; font-size: 0.9rem; margin: 0; border: 1px solid #1e293b; }
        .status-badge { padding: 4px 10px; border-radius: 6px; font-size: 0.85rem; font-weight: bold; }
        .badge-success { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.2); }
        .badge-danger { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
        .meta-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .meta-table td { padding: 8px; border-bottom: 1px solid #334155; font-size: 0.9rem; }
        .meta-table td:first-child { color: #94a3b8; width: 30%; }
    </style>
</head>
<body>

    <div class="probe-container">
        <header class="probe-header">
            <h1 style="margin:0; color:#e2e8f0;">📡 محرك الفحص ومراقبة المتغيرات الحية</h1>
            <p style="margin:4px 0 0 0; color:#94a3b8; font-size:0.9rem;">يستعرض هذا الملف الحالة الفعلية للبيانات المستوردة والمخزنة في الـ Session والـ Server حياً.</p>
        </header>

        <div class="probe-card">
            <div class="probe-title">
                <span><i class="fa-solid fa-database"></i> 1. اختبار الربط الذري وسكيما البيانات</span>
                <span class="status-badge <?php echo strpos($dbStatus, '✔') !== false ? 'badge-success' : 'badge-danger'; ?>">
                    <?php echo strpos($dbStatus, '✔') !== false ? 'ONLINE' : 'ERROR'; ?>
                </span>
            </div>
            <table class="meta-table">
                <tr>
                    <td>حالة موديول الاتصال:</td>
                    <td style="font-weight: bold;"><?php echo $dbStatus; ?></td>
                </tr>
                <?php if ($dbErrorDetails): ?>
                <tr>
                    <td>تفاصيل استثناء الخطأ:</td>
                    <td style="color: #ef4444; font-family: monospace;"><?php echo htmlspecialchars($dbErrorDetails); ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td>هل تم العثور على المستخدم في جدول الـ DB؟</td>
                    <td>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($userRowInDB): ?>
                                <span style="color: #10b981; font-weight: bold;">✔ نعم، المستخدم موجود ومطابق بالسكيما.</span>
                            <?php else: ?>
                                <span style="color: #ef4444; font-weight: bold;">❌ لا! المعرف الرقمي (#<?php echo (int)$_SESSION['user_id']; ?>) غير مدرج بجدول users الحالي.</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: #f59e0b;">معرف الـ user_id مفقود أساساً من الجلسة، لا يمكن الاستعلام.</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <?php if ($userRowInDB): ?>
                <div style="margin-top: 12px;">
                    <small style="color: #94a3b8; display: block; margin-bottom: 6px;">البيانات المخزنة حقيقياً داخل قاعدة البيانات لهذا الحساب:</small>
                    <pre><?php print_r($userRowInDB); ?></pre>
                </div>
            <?php endif; ?>
        </div>

        <div class="probe-card">
            <div class="probe-title">2. مصفوفة بيانات الجلسة الحالية ($_SESSION)</div>
            <p style="margin: 0 0 10px 0; font-size: 0.85rem; color: #94a3b8;">تحتوي على بيانات الهوية الرقمية وصلاحيات المشرف التي تم حقنها عند الولوج.</p>
            <pre><?php var_export($_SESSION); ?></pre>
        </div>

        <div class="probe-card">
            <div class="probe-title">3. المتغيرات المستوردة حياً لطلب الصفحة ($_POST & $_GET)</div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">مصفوفة الـ POST (البيانات المرسلة من النماذج):</small>
                    <pre><?php var_export($_POST); ?></pre>
                </div>
                <div>
                    <small style="color: #94a3b8; display: block; margin-bottom: 4px;">مصفوفة الـ GET (المتغيرات الممررة في الرابط):</small>
                    <pre><?php var_export($_GET); ?></pre>
                </div>
            </div>
        </div>

        <div class="probe-card">
            <div class="probe-title">4. محددات بيئة العمل الحالية والمؤشرات الأمنية ($_SERVER)</div>
            <table class="meta-table">
                <tr>
                    <td>طريقة طلب الصفحة (Request Method):</td>
                    <td style="color: #f59e0b; font-weight: bold;"><?php echo $_SERVER['REQUEST_METHOD'] ?? 'غير محدد'; ?></td>
                </tr>
                <tr>
                    <td>الملف النشط حالياً (Script Name):</td>
                    <td><?php echo $_SERVER['SCRIPT_NAME'] ?? ''; ?></td>
                </tr>
                <tr>
                    <td>مسار المجلد البرمي الجغرافي:</td>
                    <td><?php echo __DIR__; ?></td>
                </tr>
                <tr>
                    <td>بروتوكول الاتصال بالخادم:</td>
                    <td><?php echo $_SERVER['SERVER_PROTOCOL'] ?? ''; ?></td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
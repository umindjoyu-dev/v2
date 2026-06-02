<?php
/**
 * نظام البوابة الذهبية V2 | لوحة التحكم الإستراتيجية والتنفيذية (Main Dashboard)
 * المسؤولية: عرض المؤشرات الرقمية الحية، شجرة المشاريع النشطة بناءً على نظام الصلاحيات (RBAC)، والإشعارات الفورية
 * المعمارية: متصل بالكامل بنظام الهوية المركزي، مؤمن ضد هجمات الـ CSRF والـ SQL Injection، ومتوافق مع الهواتف الذكية (Mobile-First)
 * التحديث الأخير: 2026-05-27
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// استخراج بيانات المستخدم الجاري من الجلسة الآمنة لتخصيص واجهة الاستخدام
$userId     = (int)$_SESSION['user_id'];
$globalRole = $_SESSION['global_role'] ?? 'member';
$adminName  = htmlspecialchars($_SESSION['full_name'] ?? 'مسؤول النظام', ENT_QUOTES, 'UTF-8');


// ====================================================================
// 2. موديول الحسابات الاستراتيجية والمزامنة (Data Sync & Aggregation)
// ====================================================================

// تهيئة المتغيرات والمؤشرات الافتراضية لمنع ظهور أخطاء غير معرّفة (Undefined Variable Layout)
$totalProjects     = 0;
$activeProjects    = 0;
$completedProjects = 0;
$completionRate    = 0;
$projectsList      = [];
$notificationsList = [];

try {
    // استدعاء ملف الاتصال الموحد المعتمد في بنية المشروع (Single Source of Truth)
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    // ----------------------------------------------------------------
    // أ) محرك جلب المشاريع الموجه بالصلاحيات الحبيبية (RBAC Engine)
    // ----------------------------------------------------------------
    if ($globalRole === 'super_admin') {
        // السوبر أدمن يمتلك صلاحيات مطلقة؛ يتم جلب كافة المشاريع المتوفرة في النظام حية
        $projectQuery = "
            SELECT p.*, ph.phase_name 
            FROM `projects` p
            LEFT JOIN `project_phases` ph ON p.id = ph.project_id AND ph.status = 'active'
            ORDER BY p.created_at DESC
        ";
        $stmtProjects = $pdo->query($projectQuery);
        $projectsList = $stmtProjects->fetchAll();
    } else {
        // العضو العادي (Member) يتم فلترة بياناته بشكل صارم؛ يرى فقط المشاريع المسندة إليه في جدول العضوية
        $projectQuery = "
            SELECT p.*, ph.phase_name 
            FROM `projects` p
            INNER JOIN `project_members` pm ON p.id = pm.project_id
            LEFT JOIN `project_phases` ph ON p.id = ph.project_id AND ph.status = 'active'
            WHERE pm.user_id = ?
            ORDER BY p.created_at DESC
        ";
        $stmtProjects = $pdo->prepare($projectQuery);
        $stmtProjects->execute([$userId]);
        $projectsList = $stmtProjects->fetchAll();
    }

    // ----------------------------------------------------------------
    // ب) محرك الحسابات الإحصائية الفورية (Real-time Analytics Engine)
    // ----------------------------------------------------------------
    if (count($projectsList) > 0) {
        $totalProjects = count($projectsList);
        foreach ($projectsList as $proj) {
            if ($proj['status'] === 'active')    $activeProjects++;
            if ($proj['status'] === 'completed') $completedProjects++;
            $completionRate += (int)$proj['progress_percentage'];
        }
        // احتساب متوسط الإنجاز العام للمشاريع المعروضة وتقريبه لأقرب رقم صحيح
        $completionRate = (int)round($completionRate / $totalProjects);
    }

    // ----------------------------------------------------------------
    // ج) محرك جلب التنبيهات والاشعارات التشغيلية (Notification Feed)
    // ----------------------------------------------------------------
    // جلب آخر 5 تنبيهات هامة غير مقروءة مخصصة لهذا المستخدم لرفع منسوب التفاعل الميداني
    $stmtNotif = $pdo->prepare("
        SELECT * FROM `notifications` 
        WHERE `user_id` = ? AND `is_read` = 0 
        ORDER BY `created_at` DESC LIMIT 5
    ");
    $stmtNotif->execute([$userId]);
    $notificationsList = $stmtNotif->fetchAll();

} catch (Exception $e) {
    // تسجيل تفاصيل الخطأ في السجل الداخلي المكتوم وحظر إظهار البيانات الحساسة للواجهة
    error_log("[Index Pipeline Error]: " . $e->getMessage());
    $dbError = "خطأ حرج أثناء مزامنة المؤشرات الإستراتيجية الحية مع الخادم.";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- تعزيز جدار الحماية عبر تقييد جلب الأصول الخارجية الحساسة (Content Security Policy) -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; style-src-elem 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:; connect-src 'self';">
    
    <title>البوابة الذهبية V2 | لوحة التحكم الإستراتيجية</title>
    
    <!-- حقن توكن الـ CSRF في الميتاتاج لتقرأه برمجيات الجافاسكريبت وتمرره في ترويسة الطلبات (Headers) -->
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    
    <!-- استدعاء الخطوط والأصول القياسية للمشروع بنقاء وسرعة عالية -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght=400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
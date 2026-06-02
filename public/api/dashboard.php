<?php
/**
 * public/api/dashboard.php - الـ API الموحد لبيانات لوحة التحكم
 * البوابة الذهبية V2
 */

declare(strict_types=1);

// 1. استدعاء الإعدادات وجدار الحماية
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';
require_once __DIR__ . '/../../src/Helpers/Response.php';

// الاتصال المركزي بقاعدة البيانات (مطلوب قبل أي استخدام لـ $pdo)
$pdo = getDBConnection();

// 2. فرض التحقق من هوية المستخدم (يسمح لجميع الأدوار بالوصول للوحة التحكم الخاصة بهم)
SecurityFilter::enforceAuthentication();

$userId = $_SESSION['user_id'];
$globalRole = $_SESSION['global_role'];

try {
    // 3. بناء مصفوفة البيانات النهائية (Payload)
    $dashboardData = [
        'summary' => [],
        'projects' => [],
        'notifications' => [],
        'user' => [
            'name' => $_SESSION['full_name'] ?? 'مستخدم البوابة',
            'role' => $globalRole
        ]
    ];

    // أ. جلب المشاريع بناءً على الصلاحيات (RBAC)
    // إذا كان الأدمن الأعلى يجلب كل المشاريع، وإذا كان عضواً يجلب مشاريع فريقه فقط
    if ($globalRole === 'super_admin') {
        $projectQuery = "SELECT id, title, description, status, progress_percentage, start_date, end_date 
                         FROM projects 
                         WHERE deleted_at IS NULL 
                         ORDER BY created_at DESC";
        $stmt = $pdo->query($projectQuery);
        $dashboardData['projects'] = $stmt->fetchAll();
    } else {
        $projectQuery = "SELECT p.id, p.title, p.description, p.status, p.progress_percentage, p.start_date, p.end_date 
                         FROM projects p
                         INNER JOIN project_members pm ON p.id = pm.project_id
                         WHERE pm.user_id = ? AND p.deleted_at IS NULL
                         ORDER BY p.created_at DESC";
        $stmt = $pdo->prepare($projectQuery);
        $stmt->execute([$userId]);
        $dashboardData['projects'] = $stmt->fetchAll();
    }

    // ب. حساب الإحصائيات السريعة (Summary Metrics) ديناميكياً بناءً على المشاريع المتاحة
    $totalProjects = count($dashboardData['projects']);
    $completedProjects = 0;
    $activeProjects = 0;

    foreach ($dashboardData['projects'] as $proj) {
        if ($proj['status'] === 'completed') $completedProjects++;
        if ($proj['status'] === 'active') $activeProjects++;
    }

    $dashboardData['summary'] = [
        'total_projects' => $totalProjects,
        'active_projects' => $activeProjects,
        'completed_projects' => $completedProjects,
        'completion_rate' => $totalProjects > 0 ? round(($completedProjects / $totalProjects) * 100, 1) : 0
    ];

    // ج. جلب التنبيهات غير المقروءة للمستخدم الحالي (تستفيد من فهرس idx_notifications_user_read)
    $notifQuery = "SELECT id, title, message, type, created_at 
                   FROM notifications 
                   WHERE user_id = ? AND is_read = 0 
                   ORDER BY created_at DESC 
                   LIMIT 5";
    $notifStmt = $pdo->prepare($notifQuery);
    $notifStmt->execute([$userId]);
    $dashboardData['notifications'] = $notifStmt->fetchAll();

    // 4. إرسال الرد القياسي النظيف للواجهة الأمامية
    Response::json('success', 'تم جلب بيانات لوحة التحكم بنجاح.', $dashboardData);

} catch (PDOException $e) {
    // تسجيل الخطأ داخلياً
    error_log("[Golden Gate V2 Dashboard API Error]: " . $e->getMessage());
    Response::json('error', 'حدث خطأ غير متوقع أثناء معالجة بيانات لوحة التحكم.', [], 500);
}
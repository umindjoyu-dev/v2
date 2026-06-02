<?php
/**
 * public/api/setup_api.php - محرك التثبيت الأول وحقن البيانات لـ V2
 * البوابة الذهبية V2
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Helpers/Response.php';

$lockFile = __DIR__ . '/../../config/setup.lock';

// 1. القفل الذاتي الصارم لمنع التلاعب بالنظام بعد التثبيت الأول
if (file_exists($lockFile)) {
    Response::json('error', 'تم تثبيت هذا النظام مسبقاً بنجاح. لأسباب أمنية حرجة، تم إغلاق واجهة الإعداد.', [], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::json('error', 'طريقة الطلب غير مدعومة.', [], 405);
}

// 2. استقبال وتطهير البيانات القادمة من المتصفح
$fullName = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_SPECIAL_CHARS);
$email    = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$password = $_POST['password'] ?? null;
$seedData = isset($_POST['seed_data']);

if (!$fullName || !$email || !$password || strlen($password) < 8) {
    Response::json('error', 'يرجى إدخال بيانات صحيحة مع كلمة مرور لا تقل عن 8 خانات.', [], 400);
}

try {
    // 3. التحقق الأولي من أن جدول المستخدمين فارغ تماماً (حماية إضافية في حال مسح ملف القفل عينات)
    $checkUsers = $pdo->query("SELECT COUNT(*) FROM users");
    if ((int)$checkUsers->fetchColumn() > 0) {
        // إنشاء ملف القفل تلقائياً كأمان وقائي
        file_put_contents($lockFile, date('Y-m-d H:i:s'));
        Response::json('error', 'يوجد مستخدمون بالفعل في النظام. تم قفل عملية الإعداد.', [], 403);
    }

    // 4. بدء عملية Transaction موحدة
    $pdo->beginTransaction();

    // تشفير كلمة المرور بأقوى معايير التشفير في PHP الحالية (BCRYPT)
    $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    // أ. إدراج حساب المسؤول الأعلى (super_admin)
    $userSql = "INSERT INTO users (email, password_hash, full_name, global_role, is_active) VALUES (?, ?, ?, 'super_admin', 1)";
    $userStmt = $pdo->prepare($userSql);
    $userStmt->execute([$email, $passwordHash, $fullName]);
    $adminId = (int)$pdo->lastInsertId();

    // ب. حقن البيانات الاسترشادية (Seed Data) إذا اختار المستخدم ذلك
    if ($seedData) {
        // إضافة مشروع افتراضي متوافق مع هيكلية v2 والنموذج القديم
        $projSql = "INSERT INTO projects (title, description, status, progress_percentage, creator_id) VALUES (?, ?, 'active', ?, ?)";
        $projStmt = $pdo->prepare($projSql);
        $projStmt->execute([
            'مشروع بناء المنصة الإستراتيجية V2',
            'الجهة/العميل: الإدارة الداخلية | تم إدراج هذا المشروع تلقائياً كعينة بيانات أولية عند التثبيت المطور.',
            65.00,
            $adminId
        ]);
        $projectId = (int)$pdo->lastInsertId();

        // إضافة مرحلة للمشروع الافتراضي
        $phaseSql = "INSERT INTO project_phases (project_id, phase_name, status, order_index) VALUES (?, 'المرحلة الثالثة (تنفيذ)', 'in_progress', 3)";
        $pdo->prepare($phaseSql)->execute([$projectId]);

        // إضافة تنبيه أولي ترحيبي في الجدول المحدث
        $notifSql = "INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (?, ?, ?, 'system', 0)";
        $pdo->prepare($notifSql)->execute([
            $adminId,
            'مرحباً بك في البوابة الذهبية V2',
            'تم تهيئة النظام بنجاح وتفعيل جدران حماية الحافة والـ APIs الموحدة.'
        ]);
    }

    // إتمام العملية وتثبيت البيانات
    $pdo->commit();

    // 5. كتابة ملف القفل الذاتي الذكي لمنع تشغيل الصفحة مجدداً نهائياً
    file_put_contents($lockFile, json_encode([
        'installed_at' => date('Y-m-d H:i:s'),
        'created_by' => $email
    ]));

    Response::json('success', 'تم تثبيت النظام، وإنشاء حساب الـ Super Admin، وحقن عينات البيانات بنجاح في قاعدة بيانات V2.');

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[Golden Gate V2 Setup Critical Failure]: " . $e->getMessage());
    Response::json('error', 'فشل إعداد النظام الداخلي بسبب خطأ في ترحيل وقراءة البيانات.', [], 500);
}
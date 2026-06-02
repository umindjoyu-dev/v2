<?php
/**
 * نظام البوابة الذهبية V2 | موديول تدمير الجلسات وتسجيل الخروج الآمن (Secure Logout Engine)
 * المسؤولية: تطهير كوكيز المتصفح، تدمير بيانات الجلسة على السيرفر، وإلغاء توكن "تذكرني"
 * المعمارية: يعمل كحارس بوابة خلفي لمنع هجمات إعادة استخدام الجلسات (Session Replay Attacks)
 * التحديث الأخير: 2026-05-27
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

require_once __DIR__ . '/../config/database.php';

// إبطال توكن "تذكرني" في قاعدة البيانات وإزالة الكوكي
if (isset($_SESSION['user_id'])) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE `users` SET `remember_token` = NULL WHERE `id` = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (Exception $e) {
        error_log("[Logout Token Revocation Error]: " . $e->getMessage());
    }
}

if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

// ====================================================================
// 2. موديول تفريغ وتدمير الجلسة على السيرفر (Session Destruction)
// ====================================================================

// أ) مسح كافة المتغيرات المخزنة في الذاكرة المؤقتة للجلسة ($_SESSION)
$_SESSION = [];

// ب) حذف ملف الكوكي الخاص بمعرف الجلسة (Session ID Cookie) من متصفح العميل
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params["path"],
        'domain' => $params["domain"],
        'secure' => $params["secure"],
        'httponly' => $params["httponly"],
        'samesite' => $params["samesite"] ?? 'Strict'
    ]);
}

// ج) التدمير النهائي والكامل للملف الفعلي للجلسة على خادم الـ PHP
session_destroy();

// ====================================================================
// 3. التوجيه الآمن (Secure Redirection)
// ====================================================================

// إعادة توجيه المستخدم فوراً إلى بوابة تسجيل الدخول المحدثة
header('Location: login.php');
exit;
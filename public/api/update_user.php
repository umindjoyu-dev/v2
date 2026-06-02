<?php
/**
 * Golden Gate V2 - User Update API (Super Admin Only)
 */

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';

SecurityFilter::startSecureSession();
SecurityFilter::enforceAuthentication(['super_admin']);
SecurityFilter::verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'طريقة الطلب غير مدعومة.']);
    exit;
}

$targetUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$fullName     = SecurityFilter::sanitizeInput(trim($_POST['full_name'] ?? ''));
$email        = SecurityFilter::sanitizeInput(trim($_POST['email'] ?? ''));
$globalRole   = in_array($_POST['global_role'] ?? '', ['super_admin', 'member']) ? $_POST['global_role'] : 'member';
$isActive     = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
$password     = $_POST['password'] ?? '';

if ($targetUserId <= 0 || $fullName === '' || $email === '') {
    echo json_encode(['status' => 'error', 'message' => 'الرجاء ملء كافة الحقول الإلزامية.']);
    exit;
}

if ($targetUserId === (int)$_SESSION['user_id'] && $isActive === 0) {
    echo json_encode(['status' => 'error', 'message' => 'لا يمكنك تعطيل حسابك الشخصي.']);
    exit;
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    $checkEmail = $pdo->prepare("SELECT `id` FROM `users` WHERE `email` = ? AND `id` != ? LIMIT 1");
    $checkEmail->execute([$email, $targetUserId]);
    if ($checkEmail->fetch()) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'البريد الإلكتروني مستخدم بالفعل.']);
        exit;
    }

    if ($password !== '') {
        if (strlen($password) < 8) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.']);
            exit;
        }
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $updateSql = "UPDATE `users` SET `full_name` = ?, `email` = ?, `global_role` = ?, `is_active` = ?, `password_hash` = ? WHERE `id` = ?";
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([$fullName, $email, $globalRole, $isActive, $newHash, $targetUserId]);
    } else {
        $updateSql = "UPDATE `users` SET `full_name` = ?, `email` = ?, `global_role` = ?, `is_active` = ? WHERE `id` = ?";
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([$fullName, $email, $globalRole, $isActive, $targetUserId]);
    }

    $statusText = ($isActive === 1) ? "نشط" : "موقوف";
    $roleText   = ($globalRole === 'super_admin') ? "سوبر أدمن" : "مطور";
    $notifMessage = "قام مسؤول النظام بتحديث بيانات حسابك. الوضع: [{$roleText} | {$statusText}].";

    $insertNotif = $pdo->prepare("INSERT INTO `notifications` (`user_id`, `title`, `message`, `action_url`, `is_read`, `created_at`) VALUES (?, 'تحديث إداري على حسابك', ?, 'index.php', 0, NOW())");
    $insertNotif->execute([$targetUserId, $notifMessage]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'تم تحديث بيانات الحساب بنجاح!'
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[User Update Error]: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'خطأ حرج في الخادم أثناء تحديث الحساب.']);
}

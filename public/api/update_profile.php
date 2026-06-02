<?php
/**
 * Golden Gate V2 - Profile Update API
 */

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';

SecurityFilter::startSecureSession();
SecurityFilter::enforceAuthentication();
SecurityFilter::verifyCsrf();

$currentUserId = (int)$_SESSION['user_id'];
$action = trim($_POST['action'] ?? '');

try {
    $pdo = getDBConnection();

    if ($action === 'update_info') {
        $fullName = SecurityFilter::sanitizeInput(trim($_POST['full_name'] ?? ''));
        $email    = SecurityFilter::sanitizeInput(trim($_POST['email'] ?? ''));

        if ($fullName === '' || $email === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'الاسم والبريد الإلكتروني إلزاميان.']);
            exit;
        }

        $checkEmail = $pdo->prepare("SELECT `id` FROM `users` WHERE `email` = ? AND `id` != ?");
        $checkEmail->execute([$email, $currentUserId]);
        if ($checkEmail->fetch()) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'البريد الإلكتروني مستخدم بالفعل.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE `users` SET `full_name` = ?, `email` = ?, `updated_at` = NOW() WHERE `id` = ?");
        $stmt->execute([$fullName, $email, $currentUserId]);
        $_SESSION['full_name'] = $fullName;

        echo json_encode(['status' => 'success', 'message' => 'تم تحديث البيانات الشخصية بنجاح!']);
        exit;
    }

    if ($action === 'update_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'يرجى ملء جميع الحقول.']);
            exit;
        }

        if ($newPassword !== $confirmPassword) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'كلمة المرور الجديدة غير متطابقة.']);
            exit;
        }

        if (strlen($newPassword) < 8) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.']);
            exit;
        }

        $passStmt = $pdo->prepare("SELECT `password_hash` FROM `users` WHERE `id` = ?");
        $passStmt->execute([$currentUserId]);
        $userRow = $passStmt->fetch();

        if (!$userRow || !password_verify($currentPassword, $userRow['password_hash'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'كلمة المرور الحالية خاطئة.']);
            exit;
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $updatePass = $pdo->prepare("UPDATE `users` SET `password_hash` = ?, `updated_at` = NOW() WHERE `id` = ?");
        $updatePass->execute([$newHash, $currentUserId]);

        echo json_encode(['status' => 'success', 'message' => 'تم تغيير كلمة المرور بنجاح!']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'العملية المطلوبة غير مدعومة.']);

} catch (Exception $e) {
    error_log("[Profile Update Error]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطأ حرج في الخادم.']);
}

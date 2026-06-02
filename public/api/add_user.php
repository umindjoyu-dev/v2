<?php
/**
 * Golden Gate V2 - User Creation API (Super Admin Only)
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
    echo json_encode(['status' => 'error', 'message' => 'ميثود الطلب غير مدعوم.']);
    exit;
}

$fullName   = SecurityFilter::sanitizeInput(trim($_POST['full_name'] ?? ''));
$email      = SecurityFilter::sanitizeInput(trim($_POST['email'] ?? ''));
$globalRole = in_array($_POST['global_role'] ?? '', ['super_admin', 'member']) ? $_POST['global_role'] : 'member';
$isActive   = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
$password   = $_POST['password'] ?? '';

if ($fullName === '' || $email === '' || $password === '') {
    echo json_encode(['status' => 'error', 'message' => 'الرجاء ملء كافة الحقول الأساسية.']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['status' => 'error', 'message' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.']);
    exit;
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    $checkEmail = $pdo->prepare("SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1");
    $checkEmail->execute([$email]);
    if ($checkEmail->fetch()) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'هذا البريد الإلكتروني مسجل بالفعل.']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $insertSql = "INSERT INTO `users` (`email`, `password_hash`, `full_name`, `global_role`, `is_active`, `created_at`) VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($insertSql);
    $stmt->execute([$email, $passwordHash, $fullName, $globalRole, $isActive]);
    $newUserId = (int)$pdo->lastInsertId();

    $notifTitle   = "مرحباً بك في البوابة الذهبية V2";
    $notifMessage = "أهلاً بك يا {$fullName} ضمن فريق العمل. تم إنشاء حسابك بصلاحية [" . ($globalRole === 'super_admin' ? 'سوبر أدمن' : 'مطور') . "].";

    $insertNotif = $pdo->prepare("INSERT INTO `notifications` (`user_id`, `title`, `message`, `action_url`, `is_read`, `created_at`) VALUES (?, ?, ?, 'index.php', 0, NOW())");
    $insertNotif->execute([$newUserId, $notifTitle, $notifMessage]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'تم إنشاء الحساب بنجاح!'
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[User Creation Error]: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'خطأ حرج في الخادم أثناء إنشاء الحساب.']);
}

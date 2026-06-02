<?php
/**
 * Golden Gate V2 | Tactical Task Destruction API Endpoint
 * Architecture: IDOR Shielding, strict CSRF/Token Validation, Anti-Leak Execution
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// 1. استدعاء جدار الحماية وبدء تشغيل الجلسة الأمنية المشتركة
require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// 2. فحص الهوية الرقمية: حظر الوصول العشوائي للزوار والطلبات غير المصرحة
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(['error' => 'غير مصرح بالوصول، يرجى تسجيل الدخول أولاً.']);
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];

// 3. تحديد وضعية الطلب: POST (Fetch) أم GET (redirect legacy)
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    header('Content-Type: application/json; charset=utf-8');

    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'CSRF token mismatch.']);
        exit;
    }

    $taskId = !empty($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
    if ($taskId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'معامل غير صالح.']);
        exit;
    }

    try {
        require_once __DIR__ . '/../../config/database.php';
        $pdo = getDBConnection();

        $checkStmt = $pdo->prepare("SELECT `id` FROM `tasks` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
        $checkStmt->execute([$taskId, $currentUserId]);
        $taskExists = $checkStmt->fetch();

        if (!$taskExists) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'السجل غير موجود أو لا تملك صلاحية حذفه.']);
            exit;
        }

        $deleteStmt = $pdo->prepare("DELETE FROM `tasks` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
        $deleteStmt->execute([$taskId, $currentUserId]);

        echo json_encode(['status' => 'success', 'message' => '✔ تم حذف المهمة.']);
    } catch (Exception $e) {
        error_log("[Golden Gate Task Deletion API Error]: " . $e->getMessage() . " in " . $e->getFile());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'فشل الحذف.']);
    }
    exit;
}

// --- Legacy GET path (backward compat for tasks.php) ---

$taskId = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$submittedToken = $_GET['token'] ?? '';

if ($taskId <= 0 || empty($submittedToken)) {
    $_SESSION['tasks_error'] = "معاملات الطلب غير صالحة أو تالفة.";
    header('Location: ../tasks.php');
    exit;
}

try {
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        throw new Exception("انتهت صلاحية الجلسة الأمنية أو أن الطلب تم تزويره إلكترونياً.");
    }

    require_once __DIR__ . '/../../config/database.php';
    $pdo = getDBConnection();

    $checkStmt = $pdo->prepare("SELECT `id` FROM `tasks` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
    $checkStmt->execute([$taskId, $currentUserId]);
    $taskExists = $checkStmt->fetch();

    if (!$taskExists) {
        throw new Exception("السجل غير موجود أو أنك لا تمتلك صلاحية حذفه من قاعدة البيانات.");
    }

    $deleteSql = "DELETE FROM `tasks` WHERE `id` = ? AND `user_id` = ? LIMIT 1";
    $deleteStmt = $pdo->prepare($deleteSql);
    $deleteStmt->execute([$taskId, $currentUserId]);

    $_SESSION['tasks_success'] = "✔ تم حذف المهمة التكتيكية رقم #{$taskId} نهائياً ومزامنة السكيما بنجاح.";

} catch (Exception $e) {
    error_log("[Golden Gate Task Deletion API Error]: " . $e->getMessage() . " in " . $e->getFile());
    $_SESSION['tasks_error'] = "فشل الإجراء: " . $e->getMessage();
}

header('Location: ../tasks.php');
exit;
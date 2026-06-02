<?php
/**
 * Golden Gate V2 - Strategic Project Deletion API Endpoint
 * Architecture: CSRF Shielded, RBAC Enforced, CASCADE Transaction, Task Separation (SET NULL)
 */

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';

SecurityFilter::startSecureSession();
SecurityFilter::enforceAuthentication();
SecurityFilter::verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'طريقة الطلب غير مدعومة.']);
    exit;
}

$projectId = (int)($_POST['project_id'] ?? 0);

if ($projectId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'معامل الحذف غير صالح.']);
    exit;
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    $roleStmt = $pdo->prepare("SELECT `creator_id` FROM `projects` WHERE `id` = ? LIMIT 1");
    $roleStmt->execute([$projectId]);
    $project = $roleStmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'المشروع غير موجود.']);
        exit;
    }

    $currentUserId = (int)$_SESSION['user_id'];
    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';
    $isOwner = (int)$project['creator_id'] === $currentUserId;

    if (!$isSuperAdmin && !$isOwner) {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'صلاحيات حسابك الحالية لا تسمح بحذف هذا المشروع.']);
        exit;
    }

    // 1. فصل المهام (SET NULL) بدلاً من حذفها
    $pdo->prepare("UPDATE `tasks` SET `project_id` = NULL WHERE `project_id` = ?")->execute([$projectId]);

    // 2. حذف أعضاء المشروع (CASCADE)
    $pdo->prepare("DELETE FROM `project_members` WHERE `project_id` = ?")->execute([$projectId]);

    // 3. حذف مراحل المشروع (CASCADE)
    $pdo->prepare("DELETE FROM `project_phases` WHERE `project_id` = ?")->execute([$projectId]);

    // 4. حذف المشروع نفسه
    $pdo->prepare("DELETE FROM `projects` WHERE `id` = ? LIMIT 1")->execute([$projectId]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'تم حذف المشروع وجميع مراحله، وفصل المهام التابعة له بنجاح.'
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[Golden Gate Project Deletion Error]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطأ حرج في الخادم أثناء حذف المشروع.']);
}

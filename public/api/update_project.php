<?php
/**
 * Golden Gate V2 - Strategic Project Update API Endpoint
 * Architecture: CSRF Shielded, RBAC Enforced, Transaction-Safe Mutation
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
$title     = SecurityFilter::sanitizeInput(trim($_POST['title'] ?? ''));
$client    = SecurityFilter::sanitizeInput(trim($_POST['client'] ?? ''));
$weight    = (float)($_POST['weight'] ?? 5.0);
$progress  = (int)($_POST['progress'] ?? 0);
$status    = in_array($_POST['status'] ?? '', ['planning', 'active', 'completed', 'on_hold']) ? $_POST['status'] : 'active';

if ($projectId <= 0 || $title === '' || $client === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'معاملات التحديث غير صالحة أو ناقصة.']);
    exit;
}

try {
    $pdo = getDBConnection();

    $roleStmt = $pdo->prepare("SELECT `creator_id` FROM `projects` WHERE `id` = ? LIMIT 1");
    $roleStmt->execute([$projectId]);
    $project = $roleStmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'المشروع غير موجود في قاعدة البيانات.']);
        exit;
    }

    $currentUserId = (int)$_SESSION['user_id'];
    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';
    $isOwner = (int)$project['creator_id'] === $currentUserId;

    if (!$isSuperAdmin && !$isOwner) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'صلاحيات حسابك الحالية لا تسمح بتعديل هذا المشروع.']);
        exit;
    }

    $progress = max(0, min(100, $progress));
    $weight = max(1, min(10, $weight));

    $updateStmt = $pdo->prepare("UPDATE `projects` SET `title` = ?, `client` = ?, `weight` = ?, `progress_percentage` = ?, `status` = ? WHERE `id` = ? LIMIT 1");
    $updateStmt->execute([$title, $client, $weight, $progress, $status, $projectId]);

    echo json_encode([
        'status' => 'success',
        'message' => 'تم تحديث بيانات المشروع بنجاح!'
    ]);

} catch (Exception $e) {
    error_log("[Golden Gate Project Update Error]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطأ حرج في الخادم أثناء تحديث المشروع.']);
}

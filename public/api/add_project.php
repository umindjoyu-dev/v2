<?php
// public/api/add_project.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';

SecurityFilter::startSecureSession();
SecurityFilter::enforceAuthentication();
SecurityFilter::verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'طريقة الطلب غير مدعومة.']);
    exit;
}

$title    = SecurityFilter::sanitizeInput($_POST['title'] ?? '');
$client   = SecurityFilter::sanitizeInput($_POST['client'] ?? '');
$phase    = SecurityFilter::sanitizeInput($_POST['phase'] ?? 'المرحلة الأولى');
$progress = (int)($_POST['progress'] ?? 0);
$weight   = (float)($_POST['weight'] ?? 5.0);
$userId   = (int)$_SESSION['user_id'];

if ($title === '' || $client === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'الرجاء ملء اسم المشروع واسم العميل المستهدف.']);
    exit;
}

try {
    require_once __DIR__ . '/../../config/database.php';
    $pdo = getDBConnection();

    $pdo->beginTransaction();

    $projectStmt = $pdo->prepare("
        INSERT INTO `projects` (`title`, `client`, `weight`, `progress_percentage`, `status`, `creator_id`, `created_at`) 
        VALUES (?, ?, ?, ?, 'active', ?, NOW())
    ");
    $projectStmt->execute([$title, $client, $weight, $progress, $userId]);
    $projectId = (int)$pdo->lastInsertId();

    $memberStmt = $pdo->prepare("
        INSERT INTO `project_members` (`project_id`, `user_id`, `project_role`, `created_at`) 
        VALUES (?, ?, 'admin', NOW())
    ");
    $memberStmt->execute([$projectId, $userId]);

    $phaseStmt = $pdo->prepare("
        INSERT INTO `project_phases` (`project_id`, `phase_name`, `status`, `order_index`, `created_at`) 
        VALUES (?, ?, 'active', 1, NOW())
    ");
    $phaseStmt->execute([$projectId, $phase]);

    $notificationStmt = $pdo->prepare("
        INSERT INTO `notifications` (`user_id`, `title`, `message`, `action_url`, `is_read`, `created_at`) 
        VALUES (?, 'مشروع إستراتيجي جديد', ?, 'index.php', 0, NOW())
    ");
    $notificationMessage = "قام المسؤول {$_SESSION['full_name']} بتثبيت المشروع: [{$title}] المخصص لصالح لعميل: [{$client}].";
    $notificationStmt->execute([$userId, $notificationMessage]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'تم إنشاء وتأمين المشروع الجديد وربط مراحله وصلاحياته بنجاح!',
        'data'    => [
            'project_id' => $projectId,
            'title'      => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
            'client'     => htmlspecialchars($client, ENT_QUOTES, 'UTF-8')
        ]
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[Golden Gate Project Creation Error]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'خطأ حرج أثناء معالجة بيانات المشروع. تم تسجيل الحدث تقنياً.'
    ]);
}

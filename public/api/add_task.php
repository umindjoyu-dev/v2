<?php
/**
 * Golden Gate V2 - Task & Subtask Creation API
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
    echo json_encode(['status' => 'error', 'message' => 'ميثود الطلب غير مدعوم.']);
    exit;
}

$projectId   = (int)($_POST['project_id'] ?? 0);
$taskTitle   = SecurityFilter::sanitizeInput(trim($_POST['title'] ?? $_POST['task_name'] ?? ''));
$description = SecurityFilter::sanitizeInput(trim($_POST['description'] ?? ''));
$assignedTo  = isset($_POST['assigned_to']) && $_POST['assigned_to'] !== '' ? (int)$_POST['assigned_to'] : null;
$priority    = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high']) ? $_POST['priority'] : 'medium';
$subTasks    = $_POST['sub_tasks'] ?? [];

if ($projectId === 0 || $taskTitle === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'اسم المهمة وتحديد المشروع إلزامي.']);
    exit;
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    $taskStmt = $pdo->prepare("
        INSERT INTO `tasks` (`project_id`, `title`, `description`, `user_id`, `priority`, `status`, `created_at`) 
        VALUES (?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $taskStmt->execute([$projectId, $taskTitle, $description, $assignedTo, $priority]);
    $newTaskId = (int)$pdo->lastInsertId();

    if (is_array($subTasks) && !empty($subTasks)) {
        $subStmt = $pdo->prepare("INSERT INTO `subtasks` (`task_id`, `title`, `is_completed`) VALUES (?, ?, 0)");
        foreach ($subTasks as $subTitle) {
            $subTitle = SecurityFilter::sanitizeInput(trim($subTitle));
            if ($subTitle !== '') {
                $subStmt->execute([$newTaskId, $subTitle]);
            }
        }
    }

    if ($assignedTo !== null) {
        $notifStmt = $pdo->prepare("
            INSERT INTO `notifications` (`user_id`, `title`, `message`, `action_url`, `is_read`, `created_at`) 
            VALUES (?, 'تم تكليفك بمهمة جديدة', ?, 'tasks.php', 0, NOW())
        ");
        $notifMessage = "تم إسناد مهمة جديدة لك: [{$taskTitle}].";
        $notifStmt->execute([$assignedTo, $notifMessage]);
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'تم إنشاء المهمة وفروعها بنجاح!']);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("[Task Creation Error]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطأ حرج بالخادم أثناء معالجة المهمة.']);
}

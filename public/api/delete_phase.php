<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'غير مصرح بالوصول.']);
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST only.']);
    exit;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'CSRF token mismatch.']);
    exit;
}

$phaseId = !empty($_POST['phase_id']) ? (int)$_POST['phase_id'] : 0;
if ($phaseId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'معامل غير صالح.']);
    exit;
}

try {
    require_once __DIR__ . '/../../config/database.php';
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT p.creator_id FROM `project_phases` pp JOIN `projects` p ON pp.project_id = p.id WHERE pp.id = ? LIMIT 1");
    $stmt->execute([$phaseId]);
    $phase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$phase) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'المرحلة غير موجودة.']);
        exit;
    }

    if (!$isSuperAdmin && (int)$phase['creator_id'] !== $currentUserId) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'لا تملك صلاحية حذف هذه المرحلة.']);
        exit;
    }

    $deleteStmt = $pdo->prepare("DELETE FROM `project_phases` WHERE `id` = ? LIMIT 1");
    $deleteStmt->execute([$phaseId]);

    echo json_encode(['status' => 'success', 'message' => '✔ تم حذف المرحلة بنجاح.']);
} catch (Exception $e) {
    error_log("[Golden Gate Phase Deletion API Error]: " . $e->getMessage() . " in " . $e->getFile());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'فشل الحذف.']);
}

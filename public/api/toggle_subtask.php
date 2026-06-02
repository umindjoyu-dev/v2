<?php
/**
 * Golden Gate V2 | Subtask State Mutation API Endpoint (Hybrid Optimized)
 * Architecture: Stateful JSON Progress Feedback, Anti-IDOR Boundary Validation, CSRF Lock
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// فرض إرسال المخرجات بصيغة JSON النظيفة لمنع هجمات الـ XSS والتفسير الخاطئ
header('Content-Type: application/json; charset=utf-8');

// 1. استدعاء جدار الحماية وتأمين الجلسات الرقمية
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Middleware/SecurityFilter.php';

SecurityFilter::startSecureSession();

// التحقق من الهوية الرقمية للاتصال الحالي
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'غير مصرح بالوصول، يرجى تسجيل الدخول.']);
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];

// 2. التحقق من طريقة معالجة الطلب الخلفي
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'طريقة الطلب الحالية غير مدعومة برمجياً.']);
    exit;
}

try {
    // تفكيك حزمة الـ Payload القادمة من دالة الـ Fetch الأمامية
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    // التقاط المتغيرات المحدثة ومطابقتها بمسميات كودك القديم لتجنب تلف جافاسكريبت الواجهة
    $subTaskId = isset($input['sub_task_id']) ? (int)$input['sub_task_id'] : (isset($input['subtask_id']) ? (int)$input['subtask_id'] : 0);
    $submittedToken = $input['csrf_token'] ?? '';

    // آلية القطع السريع والتحقق من المعاملات (Fail-Fast Guard)
    if ($subTaskId === 0 || empty($submittedToken)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'معاملات الطلب التكتيكي مفقودة أو ناقصة.']);
        exit;
    }

    // التحقق الأمني الصارم من توكن الـ CSRF لمنع التزوير وحقن الطلبات الخلفية
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'انتهت صلاحية الجلسة الأمنية، يرجى تحديث الواجهة.']);
        exit;
    }

    require_once __DIR__ . '/../TaskManager.php';
    $pdo = getDBConnection();
    $taskManager = new TaskManager($pdo);

    // 3. استدعاء معالج التعديل الآمن الحسابي والمحمي ضد هجمات الـ IDOR
    $executionStats = $taskManager->toggleSubtaskStatusSecure($subTaskId, $currentUserId);

    if (!$executionStats) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'المهمة الفرعية غير موجودة، أو لا تمتلك صلاحيات إدارتها.']);
        exit;
    }

    // 4. إرسال الاستجابة الهجينة المتكاملة (تجمع بين الأمان الحديث والنسب الحسابية التفاعلية القديمة)
    echo json_encode([
        'success' => true,
        'message' => 'تم تحديث ومزامنة حالة المهمة الفرعية في السكيما وعمل الحسابات.',
        'data' => [
            'task_id'     => $executionStats['task_id'],
            'completed'   => $executionStats['completed'],
            'total'       => $executionStats['total'],
            'new_percent' => $executionStats['new_percent'],
            'is_completed'=> $executionStats['is_completed']
        ]
    ]);

} catch (Exception $e) {
    // عزل وتدوين تفاصيل الخطأ في سجلات السيرفر دون تسريبها للعميل حمايةً للمنظومة
    error_log("[Subtask Secure Toggle API Error]: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'خطأ داخلي في الخادم أثناء معالجة الحسابات.']);
}
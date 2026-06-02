<?php
/**
 * Golden Gate V2 | Tactical Task Mutation & Edit Controller
 * Architecture: Fail-Fast Parameter Validation, Strict CSRF Shielding, Object-State Sync
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// 1. استدعاء جدار الحماية وبدء تشغيل الجلسة الأمنية المشتركة
require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// 2. التحقق من الهوية: منع الزوار غير المسجلين من التلاعب بالمهام
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$taskData = null;
$projectsList = [];
$editError = null;
$editSuccess = null;

// تأمين تبادل البيانات عبر توليد مفتاح CSRF إذا لم يكن متوفراً في الجلسة
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// التقاط وتأمين المعرف الرقمي للمهمة القادم من الرابط (مثال: ?id=17)
$taskId = !empty($_GET['id']) ? (int)$_GET['id'] : 0;

// آلية الفحص السريع (Fail-Fast): إذا تم طلب الصفحة بدون معرف صحيح، يتم الإيقاف فوراً لمنع استهلاك الموارد
if ($taskId <= 0) {
    header('Location: tasks.php');
    exit;
}

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    // --------------------------------------------------------
    // متحكم المعاملات (POST Controller): معالجة وحفظ التعديلات الطارئة
    // --------------------------------------------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_task') {
        $submittedToken = $_POST['csrf_token'] ?? '';
        
        // التحقق الأمني من التوكن لمنع هجمات تزوير الطلبات عبر المواقع (CSRF Protection)
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            throw new Exception("انتهت صلاحية الجلسة الأمنية، يرجى تحديث الصفحة والمحاولة مجدداً.");
        }

        // تطهير المدخلات النصية لمنع حقن نصوص فارغة أو ضارة
        $taskTitle = trim($_POST['title'] ?? '');
        $taskDescription = trim($_POST['description'] ?? '');
        $projectId = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
        $status = $_POST['status'] ?? 'pending';
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        // فحص سلامة البيانات: منع تفريغ العناوين للحفاظ على سلامة شاشات العرض
        if (empty($taskTitle)) {
            throw new Exception("حقل عنوان المهمة إلزامي ولا يمكن حفظه فارغاً.");
        }

        // تصفية حقول الـ Enum (القائمة البيضاء) لمنع حقن قيم غير مدعومة في السكيما
        if (!in_array($status, ['pending', 'in_progress', 'completed'], true)) {
            $status = 'pending';
        }
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $priority = 'medium';
        }

        // تنفيذ استعلام التحديث المجهز (Prepared Statement) والمحصن بالكامل مع تحديد الملكية للمستخدم لحماية السجلات
        $updateSql = "UPDATE `tasks` 
                      SET `project_id` = ?, `title` = ?, `description` = ?, `status` = ?, `priority` = ?, `due_date` = ? 
                      WHERE `id` = ? AND `user_id` = ? LIMIT 1";
        
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([$projectId, $taskTitle, $taskDescription, $status, $priority, $dueDate, $taskId, $currentUserId]);

        $editSuccess = "✔ تم تحديث مخرجات وبيانات المهمة التكتيكية بنجاح ومزامنتها في السكيما.";
    }

    // 3. جلب البيانات الحالية للمهمة (رقم 17) مع تفعيل عزل الحماية وحظر تسريب البيانات بين الحسابات
    $taskStmt = $pdo->prepare("SELECT * FROM `tasks` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
    $taskStmt->execute([$taskId, $currentUserId]);
    $taskData = $taskStmt->fetch(PDO::FETCH_ASSOC);

    // إذا لم يتم العثور على المهمة أو كانت تابعة لمستخدم آخر، يتم توجيهه فوراً لحماية الخصوصية
    if (!$taskData) {
        header('Location: tasks.php');
        exit;
    }

    // 4. جلب قائمة المشاريع المتاحة لتغذية حقل الاختيار المنسدل (تطابق نظام صلاحيات RBAC في المنظومة)
    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';
    if ($isSuperAdmin) {
        $projectsStmt = $pdo->query("SELECT `id`, `title` FROM `projects` ORDER BY `title` ASC");
        $projectsList = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $projectsStmt = $pdo->prepare("SELECT p.id, p.title FROM `projects` p JOIN `project_members` pm ON p.id = pm.project_id WHERE pm.user_id = ? ORDER BY p.title ASC");
        $projectsStmt->execute([$currentUserId]);
        $projectsList = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    // تدوين الخطأ التشغيلي داخلياً في السيرفر دون إظهاره للمستخدم النهائي لحظر استكشاف البنية التحتية
    error_log("[Golden Gate Task Edit Operational Error]: " . $e->getMessage() . " in " . $e->getFile());
    $editError = "خطأ تشغيلي: فشل النظام في معالجة طلب تعديل أو مزامنة بيانات المهمة المعنية.";
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    /* تنسيقات كرت التعديل المركزي المتوافق مع شاشات الهواتف المحمولة Mobile-First */
    .edit-container {
        max-width: 650px;
        margin: 40px auto;
        padding: 0 16px;
    }
    .edit-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 20px;
    }
    .form-control {
        background: var(--bg);
        border: 1px solid var(--line);
        color: var(--text);
        padding: 12px 14px;
        border-radius: 8px;
        font-size: 0.95rem;
        transition: border-color 0.2s;
    }
    .form-control:focus {
        border-color: var(--gold);
        outline: none;
    }
</style>

<div class="page-shell">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <div class="edit-container">
            
            <a href="tasks.php" style="color: var(--gold); text-decoration: none; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 16px;">
                <i class="fa-solid fa-arrow-right"></i> العودة إلى لوحة المهام التكتيكية
            </a>

            <div class="edit-card">
                <header style="border-bottom: 1px solid var(--line); margin-bottom: 24px; padding-bottom: 12px;">
                    <h1 style="margin: 0; color: var(--text); font-size: 1.4rem; font-weight: 700;">تعديل تفاصيل المهمة البرمجية</h1>
                    <p style="margin: 4px 0 0 0; color: var(--muted); font-size: 0.85rem;">المُعرِّف الرقمي النشط في السكيما: #<?php echo $taskId; ?></p>
                </header>

                <?php if ($editError): ?>
                    <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); padding: 14px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                        <i class="fa-solid fa-triangle-exclamation" style="margin-left: 6px;"></i> <?php echo htmlspecialchars($editError, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <?php if ($editSuccess): ?>
                    <div style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); color: var(--success); padding: 14px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                        <i class="fa-solid fa-circle-check" style="margin-left: 6px;"></i> <?php echo htmlspecialchars($editSuccess, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form action="edit_task.php?id=<?php echo $taskId; ?>" method="POST" autocomplete="off">
                    <input type="hidden" name="action" value="update_task">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-group">
                        <label style="color: var(--text); font-size: 0.9rem; font-weight: 600;">ربط أو تغيير المشروع</label>
                        <select name="project_id" class="form-control">
                            <option value="">-- مهمة عامة مستقلة --</option>
                            <?php foreach ($projectsList as $proj): ?>
                                <option value="<?php echo $proj['id']; ?>" <?php echo ((int)($taskData['project_id'] ?? 0) === (int)$proj['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($proj['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="color: var(--text); font-size: 0.9rem; font-weight: 600;">عنوان المهمة الرئيسي *</label>
                        <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($taskData['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="form-group">
                        <label style="color: var(--text); font-size: 0.9rem; font-weight: 600;">محددات الشرح والمخرجات (الوصف التفصيلي)</label>
                        <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($taskData['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label style="color: var(--text); font-size: 0.9rem; font-weight: 600;">حالة التقدم الحالية</label>
                            <select name="status" class="form-control">
                                <option value="pending" <?php echo ($taskData['status'] ?? 'pending') === 'pending' ? 'selected' : ''; ?>>معلقة</option>
                                <option value="in_progress" <?php echo ($taskData['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>قيد التنفيذ</option>
                                <option value="completed" <?php echo ($taskData['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>مكتملة</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label style="color: var(--text); font-size: 0.9rem; font-weight: 600;">درجة الأولوية</label>
                            <select name="priority" class="form-control">
                                <option value="low" <?php echo ($taskData['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>منخفضة</option>
                                <option value="medium" <?php echo ($taskData['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>متوسطة</option>
                                <option value="high" <?php echo ($taskData['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>عالية (حرج)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="color: var(--text); font-size: 0.9rem; font-weight: 600;">تاريخ الاستحقاق المعدل</label>
                        <input type="date" name="due_date" class="form-control" value="<?php echo !empty($taskData['due_date']) ? htmlspecialchars($taskData['due_date'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                    </div>

                    <div style="margin-top: 24px; display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid var(--line); padding-top: 20px;">
                        <a href="tasks.php" class="form-control" style="cursor: pointer; background: transparent; text-decoration: none; text-align: center; width: auto; font-weight: 600; display: inline-flex; align-items: center;">إلغاء</a>
                        <button type="submit" style="background: var(--gold); color: var(--bg); border: none; padding: 12px 28px; font-weight: 700; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 6px; font-size: 0.95rem;">
                            <i class="fa-solid fa-floppy-disk"></i> حفظ ومزامنة التغييرات
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </main>
</div>
</body>
</html>
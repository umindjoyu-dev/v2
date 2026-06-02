<?php
/**
 * Golden Gate V2 | Tactical Tasks Management & Execution Board
 * Architecture: Secured Session Lock, Dynamic Project Filtering, Mobile-First Modal UI
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// 1. عزل وحماية الجلسة وبدء التحقق الأمني الموحد
require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// 2. جدار الحماية والتحقق من صلاحية الوصول للهوية الرقمية للمستخدم
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// تعريف وتجهيز مصفوفات ومغيرات العمل الافتراضية داخل الذاكرة
$currentUserId = (int)$_SESSION['user_id'];
$tasksData = [];
$projectsList = [];
$tasksError = null;
$tasksSuccess = null;

// تأمين وجود مفتاح حماية الجلسة ضد ثغرات الـ CSRF دون تصفيره دورياً لمنع تعطل طلبات الخلفية
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    // --------------------------------------------------------
    // متحكم الاستقبال (POST Controller): معالجة وحقن المهام التكتيكية الجديدة
    // --------------------------------------------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_task') {
        $submittedToken = $_POST['csrf_token'] ?? '';
        
        // فحص ومطابقة مفتاح الـ CSRF لضمان شرعية الطلب القادم من المتصفح
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            throw new Exception("انتهت صلاحية الجلسة الأمنية، يرجى تحديث الصفحة والمحاولة مجدداً.");
        }

        // تطهير المدخلات النصية لمنع حقن السجلات بفراغات أو بيانات تالفة
        $taskTitle = trim($_POST['title'] ?? '');
        $taskDescription = trim($_POST['description'] ?? '');
        $projectId = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        // فحص حرج: منع تمرير عنوان فارغ إلى قاعدة البيانات لضمان سلامة الواجهات
        if (empty($taskTitle)) {
            throw new Exception("حقل عنوان المهمة إلزامي ولا يمكن إرساله فارغاً.");
        }

        // القائمة البيضاء (White-listing) لتأمين حقل الأولوية ومنع التلاعب بالقيم المدخلة
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $priority = 'medium';
        }

        // صياغة استعلام الإدخال المجهز (Prepared Statement) لمنع ثغرات الـ SQL Injection
        $insertSql = "INSERT INTO `tasks` (`project_id`, `user_id`, `title`, `description`, `status`, `priority`, `due_date`) 
                      VALUES (?, ?, ?, ?, 'pending', ?, ?)";
        
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([$projectId, $currentUserId, $taskTitle, $taskDescription, $priority, $dueDate]);

        $tasksSuccess = "✔ تم جدولة وحقن المهمة التكتيكية بنجاح داخل سكيما المنظومة.";
    }

    // 3. جلب المشاريع المتاحة للحساب بناءً على نظام الصلاحيات (RBAC) لتغذية القائمة المنسدلة
    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';
    if ($isSuperAdmin) {
        // الحساب الإداري المطلق يمتلك صلاحية استدعاء كافة المشاريع المسجلة
        $projectsStmt = $pdo->query("SELECT `id`, `title` FROM `projects` ORDER BY `title` ASC");
        $projectsList = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // الحساب العادي يستدعي فقط المشاريع التي يمتلك عضوية نشطة بداخلها لمنع تسريب البيانات
        $projectsStmt = $pdo->prepare("SELECT p.id, p.title FROM `projects` p JOIN `project_members` pm ON p.id = pm.project_id WHERE pm.user_id = ? ORDER BY p.title ASC");
        $projectsStmt->execute([$currentUserId]);
        $projectsList = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 4. الفحص الديناميكي لأعمدة السكيما وجلب المهام (مع تفعيل فلترة المشروع النشط)
    $columns = $pdo->query("DESCRIBE `tasks`")->fetchAll(PDO::FETCH_COLUMN);
    $userField = in_array('user_id', $columns) ? 'user_id' : (in_array('assigned_to', $columns) ? 'assigned_to' : null);
    $orderField = in_array('created_at', $columns) ? 'created_at' : ($columns[0] ?? 'id');

    // التقاط وتأمين معرف المشروع من الرابط لتفعيل العزل والتصفية البصرية (مثال: project_id=104)
    $filterProjectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;

    $queryParams = [];
    $conditions = [];

    // شرط تصفية المستخدم: عزل المهام الخاصة بالمستخدم الحالي لحماية الخصوصية
    if ($userField) {
        $conditions[] = "`{$userField}` = ?";
        $queryParams[] = $currentUserId;
    }

    // شرط تصفية المشروع: إذا تم تمرير معرف مشروع محدد في الرابط، يتم دمجه فوراً في الاستعلام
    if ($filterProjectId !== null) {
        $conditions[] = "`project_id` = ?";
        $queryParams[] = $filterProjectId;
    }

    // بناء جملة الـ WHERE ديناميكياً وبشكل آمن لمنع تداخل الاستعلامات والتصادم البرمجي
    $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
    $queryStr = "SELECT * FROM `tasks` {$whereClause} ORDER BY `{$orderField}` DESC";

    $stmt = $pdo->prepare($queryStr);
    $stmt->execute($queryParams);
    $tasksData = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    // ترحيل الأخطاء الحساسة والتفصيلية إلى سجلات السيرفر الداخلية لمنع تسريب البنية التحتية للمخترقين
    error_log("[Golden Gate Tasks Operational Error]: " . $e->getMessage() . " in " . $e->getFile());
    $tasksError = "خطأ تشغيلي أمني: فشل النظام في معالجة طلب أو استدعاء سجلات المهام التكتيكية.";
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    /* تنسيقات شبكة المهام: توزيع مرن ومتناسق يعتمد على التصميم الذكي للبطاقات */
    .tasks-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 20px;
        margin-top: 24px;
    }
    .task-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        position: relative;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .task-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.2);
    }
    .task-status {
        align-self: flex-start;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    /* مطابقة دقيقة للألوان والمسميات البرمجية لمنع تلف التنسيق البصري لقيم الحالات الواردة */
    .status-pending { background: rgba(245,158,11,0.15); color: #f59e0b; }
    .status-in_progress { background: rgba(59,130,246,0.15); color: #3b82f6; }
    .status-completed { background: rgba(16,185,129,0.15); color: #10b981; }

    /* نظام شارات الأولويات التكتيكية */
    .priority-badge {
        font-size: 0.72rem;
        padding: 2px 8px;
        border-radius: 4px;
        font-weight: 600;
    }
    .priority-high { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.15); }
    .priority-medium { background: rgba(245,158,11,0.1); color: #f59e0b; border: 1px solid rgba(245,158,11,0.15); }
    .priority-low { background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.15); }

    /* تأثيرات الشاشات المنبثقة المتوافقة بالكامل مع قواعد الشاشات الصغيرة Mobile-First */
    .modal-overlay {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        opacity: 0; pointer-events: none;
        transition: opacity 0.25s ease;
    }
    .modal-overlay.active { opacity: 1; pointer-events: auto; }
    .modal-sheet {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 14px;
        width: 100%; max-width: 500px;
        padding: 24px;
        box-shadow: 0 12px 36px rgba(0,0,0,0.4);
        transform: translateY(20px);
        transition: transform 0.25s ease;
    }
    .modal-overlay.active .modal-sheet { transform: translateY(0); }
    
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px; margin-bottom: 16px;
    }
    .form-control {
        background: var(--bg);
        border: 1px solid var(--line);
        color: var(--text);
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 0.92rem;
    }
    .form-control:focus {
        border-color: var(--gold);
        outline: none;
    }
    .action-btn-mini {
        background: transparent;
        border: none;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        transition: background 0.2s;
    }
    .action-btn-mini:hover { background: rgba(255,255,255,0.05); }
</style>

<div class="page-shell">
    
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <header class="topbar">
            <div>
                <p class="eyebrow">إدارة وتنفيذ العمليات البرمجية والميدانية</p>
                <h1 style="margin: 4px 0 0 0; color: var(--text);">المهام التكتيكية</h1>
            </div>
            <div class="topbar-actions">
                <button id="openAddTaskBtn" class="primary-btn" style="background: var(--gold); color: var(--bg); border: none; padding: 10px 20px; font-weight: 700; border-radius: 8px; cursor: pointer;">
                    <i class="fa-solid fa-plus" style="margin-left: 6px;"></i> إضافة مهمة جديدة
                </button>
            </div>
        </header>

        <?php if ($tasksError): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); padding: 16px; border-radius: 10px; margin-top: 24px; font-weight: 700;">
                <i class="fa-solid fa-triangle-exclamation" style="margin-left: 8px;"></i> <?php echo htmlspecialchars($tasksError, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($tasksSuccess): ?>
            <div style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); color: var(--success); padding: 16px; border-radius: 10px; margin-top: 24px; font-weight: 700;">
                <i class="fa-solid fa-circle-check" style="margin-left: 8px;"></i> <?php echo htmlspecialchars($tasksSuccess, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="tasks-grid">
            <?php if (empty($tasksData)): ?>
                <div style="grid-column: 1 / -1; text-align: center; color: var(--muted); padding: 40px; background: var(--panel); border-radius: 12px; border: 1px dashed var(--line);">
                    <i class="fa-regular fa-folder-open" style="font-size: 2rem; color: var(--gold); margin-bottom: 12px; display: block;"></i>
                    لا توجد مهام تكتيكية نشطة مجدولة لهذا الحساب حالياً في سكيما المنظومة.
                </div>
            <?php else: ?>
                <?php foreach ($tasksData as $task): ?>
                    <?php 
                        $currentStatus = $task['status'] ?? 'pending';
                        // تسوية ومزامنة مسمى حالة "قيد التنفيذ" ليتوافق مع محددات الـ CSS لمنع تلف الواجهة
                        $statusClass = ($currentStatus === 'in_progress') ? 'in_progress' : $currentStatus;
                    ?>
                    <div class="task-card">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="task-status status-<?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php 
                                    $statusMap = ['pending' => 'معلقة', 'in_progress' => 'قيد التنفيذ', 'completed' => 'مكتملة'];
                                    echo $statusMap[$currentStatus] ?? 'معلقة';
                                ?>
                            </span>
                            <?php if (isset($task['priority'])): ?>
                                <span class="priority-badge priority-<?php echo htmlspecialchars($task['priority'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo $task['priority'] === 'high' ? 'عالية' : ($task['priority'] === 'low' ? 'منخفضة' : 'متوسطة'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <h3 style="margin: 8px 0 4px 0; color: var(--text); font-size: 1.1rem; font-weight: 700;">
                            <?php echo htmlspecialchars($task['title'] ?? $task['name'] ?? 'مهمة بدون عنوان', ENT_QUOTES, 'UTF-8'); ?>
                        </h3>
                        
                        <p style="margin: 0; color: var(--muted); font-size: 0.88rem; line-height: 1.5;">
                            <?php echo htmlspecialchars($task['description'] ?? $task['content'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        
                        <div style="border-top: 1px solid var(--line); margin-top: 8px; padding-top: 12px; display: flex; justify-content: space-between; align-items: center;">
                            <small style="color: var(--muted); font-size: 0.78rem;">
                                <i class="fa-regular fa-clock" style="margin-left: 4px;"></i>
                                <?php echo !empty($task['due_date']) ? 'تسليم: ' . htmlspecialchars($task['due_date'], ENT_QUOTES, 'UTF-8') : 'بدون تاريخ إنهاء'; ?>
                            </small>
                            
                            <div style="display: flex; gap: 6px;">
                                <button onclick="triggerTaskAction('edit', <?php echo (int)$task['id']; ?>)" class="action-btn-mini" style="color:var(--gold);" title="تعديل المهمة">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button onclick="triggerTaskAction('delete', <?php echo (int)$task['id']; ?>)" class="action-btn-mini" style="color:var(--danger);" title="حذف المهمة">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<div id="addTaskModal" class="modal-overlay">
    <div class="modal-sheet">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 12px;">
            <h2 style="margin: 0; color: var(--text); font-size: 1.25rem; font-weight: 700;">إضافة مهمة تكتيكية جديدة</h2>
            <button id="closeAddTaskBtn" style="background: transparent; border: none; color: var(--muted); font-size: 1.2rem; cursor: pointer;"><i class="fa-solid fa-xmark"></i></button>
        </div>
        
        <form action="tasks.php" method="POST" autocomplete="off">
            <input type="hidden" name="action" value="create_task">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="form-group">
                <label style="color: var(--text); font-size: 0.88rem; font-weight: 600;">ربط بالمشروع البرمجي</label>
                <select name="project_id" class="form-control">
                    <option value="">-- مهمة عامة مستقلة --</option>
                    <?php foreach ($projectsList as $proj): ?>
                        <option value="<?php echo $proj['id']; ?>"><?php echo htmlspecialchars($proj['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label style="color: var(--text); font-size: 0.88rem; font-weight: 600;">عنوان المهمة الرئيسي *</label>
                <input type="text" name="title" class="form-control" required placeholder="مثال: Refactor Backend API Connection">
            </div>

            <div class="form-group">
                <label style="color: var(--text); font-size: 0.88rem; font-weight: 600;">محددات الشرح والمخرجات</label>
                <textarea name="description" class="form-control" rows="3" placeholder="اكتب تفاصيل ومخرجات العمل التكتيكي المستهدف..."></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label style="color: var(--text); font-size: 0.88rem; font-weight: 600;">الأولوية</label>
                    <select name="priority" class="form-control">
                        <option value="low">منخفضة</option>
                        <option value="medium" selected>متوسطة</option>
                        <option value="high">عالية (حرج)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label style="color: var(--text); font-size: 0.88rem; font-weight: 600;">تاريخ الاستحقاق</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
            </div>

            <div style="margin-top: 24px; display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid var(--line); padding-top: 16px;">
                <button type="button" id="cancelTaskBtn" class="form-control" style="cursor: pointer; background: transparent; width: auto; font-weight: 600;">إلغاء</button>
                <button type="submit" style="background: var(--gold); color: var(--bg); border: none; padding: 10px 24px; font-weight: 700; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-circle-check"></i> حفظ وجدولة المهمة
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // ربط عناصر واجهة المستخدم والتحكم في النوافذ المنبثقة لقسم المهام
    const modalOverlay = document.getElementById('addTaskModal');
    const openModalBtn = document.getElementById('openAddTaskBtn');
    const closeModalBtn = document.getElementById('closeAddTaskBtn');
    const cancelModalBtn = document.getElementById('cancelTaskBtn');
    
    // تمرير مفتاح الـ CSRF الآمن لاستخدامه كمرجعية تحقق عند استدعاء طلبات الحذف والتعديل الفورية
    const CSRF_PROTECTION_TOKEN = "<?php echo $_SESSION['csrf_token']; ?>";

    // دالة تفعيل وتبديل ظهور النافذة المنبثقة بسلاسة
    const toggleModal = (show) => {
        if (show) {
            modalOverlay.classList.add('active');
        } else {
            modalOverlay.classList.remove('active');
        }
    };

    // خطافات الأحداث (Event Listeners) لإدارة تفاعل المستخدم مع عناصر الواجهة
    openModalBtn.addEventListener('click', () => toggleModal(true));
    closeModalBtn.addEventListener('click', () => toggleModal(false));
    cancelModalBtn.addEventListener('click', () => toggleModal(false));

    // إغلاق الشاشة المنبثقة عند الضغط على المساحة المعتمة خارج الإطار الرئيسي
    modalOverlay.addEventListener('click', (e) => {
        if (e.target === modalOverlay) toggleModal(false);
    });

    /**
     * متحكم الإجراءات المصغرة الفورية لكروت المهام النشطة
     * يقوم بتحويل المستخدم إلى المسار المطلوب مع تمرير مفتاح الأمان لحماية العملية من الاختراق
     */
    function triggerTaskAction(action, taskId) {
        if (action === 'delete') {
            if (confirm('هل أنت متأكد تماماً من حذف هذه المهمة التكتيكية نهائياً من سجلات السيرفر؟')) {
                window.location.href = `api/delete_task.php?id=${taskId}&token=${CSRF_PROTECTION_TOKEN}`;
            }
        } else if (action === 'edit') {
            window.location.href = `edit_task.php?id=${taskId}`;
        }
    }
</script>
</body>
</html>
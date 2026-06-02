<?php
/**
 * Golden Gate V2 | Isolated Task Blueprint & Operations Hub
 * Architecture: Mobile-First Card Layout, Tight Parameter Validation, Cross-User Hijacking Defense (Anti-IDOR)
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// 1. تفعيل جدار الحماية وبدء تشغيل الجلسة الأمنية المشتركة
require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// فرض التحقق من الهوية الرقمية لمنع الزوار العشوائيين من استكشاف المنظومة
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];

// 2. التقاط وتطهير المعرف الرقمي للمهمة المستهدفة من الرابط (?id=17)
$taskId = !empty($_GET['id']) ? (int)$_GET['id'] : 0;

// حارس الفحص والقطع السريع (Fail-Fast Guard)
if ($taskId <= 0) {
    header('Location: tasks.php');
    exit;
}

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    // 3. جلب بيانات المهمة الرئيسية مع التحقق الصارم من ملكيتها للمستخدم الحالي (إحباط ثغرة IDOR)
    $taskSql = "SELECT t.*, p.title AS project_title, u.full_name AS assigned_user
                FROM `tasks` t
                LEFT JOIN `projects` p ON t.project_id = p.id
                LEFT JOIN `users` u ON t.user_id = u.id
                WHERE t.id = ? AND t.user_id = ? LIMIT 1";
                
    $taskStmt = $pdo->prepare($taskSql);
    $taskStmt->execute([$taskId, $currentUserId]);
    $task = $taskStmt->fetch(PDO::FETCH_ASSOC);

    // إذا لم يتم العثور على المهمة أو كانت تابعة لمستخدم آخر، يتم حجبه وتوجيهه فوراً حماية للخصوصية
    if (!$task) {
        header('Location: tasks.php');
        exit;
    }

    // 4. جلب المهام الفرعية التابعة للمهمة الحالية ومزامنتها في الذاكرة
    $subtasksStmt = $pdo->prepare("SELECT * FROM `subtasks` WHERE `task_id` = ? ORDER BY `id` ASC");
    $subtasksStmt->execute([$taskId]);
    $subtasks = $subtasksStmt->fetchAll(PDO::FETCH_ASSOC);

    // حساب النسبة المئوية المبدئية أثناء التحميل الأولي من الخادم (SSR Optimization) لمنع وميض الواجهات
    $totalSub = count($subtasks);
    $completedSub = count(array_filter($subtasks, function($s) { return (int)$s['is_completed'] === 1; }));
    $initialPercent = $totalSub > 0 ? (int)(($completedSub / $totalSub) * 100) : 0;

} catch (Exception $e) {
    // تدوين الأخطاء التشغيلية داخلياً وحظر تسريبها للمستخدم النهائي
    error_log("[Golden Gate Task Details Subsystem Error]: " . $e->getMessage());
    die("خطأ تشغيلي: فشل النظام في استدعاء معطيات المهمة البرمجية.");
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    /* تنسيقات كرت التفاصيل المركزي المتوافق مع شاشات الهواتف المحمولة Mobile-First */
    .details-container {
        max-width: 680px;
        margin: 24px auto;
        padding: 0 16px;
    }
    .details-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }
    .meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin: 20px 0;
        padding: 16px;
        background: var(--bg);
        border-radius: 8px;
        border: 1px solid var(--line);
    }
    .meta-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .meta-label {
        font-size: 0.78rem;
        color: var(--muted);
        text-transform: uppercase;
        font-weight: 600;
    }
    .meta-value {
        font-size: 0.92rem;
        color: var(--text);
        font-weight: 700;
    }

    /* شريط التقدم التفاعلي للمهام الفرعية */
    .progress-boundary {
        background: var(--bg);
        border-radius: 20px;
        height: 8px;
        width: 100%;
        overflow: hidden;
        margin: 12px 0;
        border: 1px solid var(--line);
    }
    .progress-filler {
        background: linear-gradient(90deg, var(--gold), #f59e0b);
        height: 100%;
        width: <?php echo $initialPercent; ?>%;
        transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* حاوية وبطاقات المهام الفرعية الدقيقة */
    .subtasks-section {
        margin-top: 28px;
        border-top: 1px solid var(--line);
        padding-top: 20px;
    }
    .subtask-node {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 14px;
        background: var(--bg);
        border: 1px solid var(--line);
        border-radius: 8px;
        margin-bottom: 10px;
        transition: background 0.2s;
    }
    .subtask-lead {
        display: flex;
        align-items: center;
        gap: 12px;
        cursor: pointer;
        user-select: none;
        width: 100%;
    }
    .subtask-text {
        font-size: 0.9rem;
        color: var(--text);
        transition: color 0.2s, text-decoration 0.2s;
    }
    .subtask-completed-state {
        text-decoration: line-through;
        color: var(--muted) !important;
    }

    /* حقل الحقن السريع للمهام الفرعية */
    .subtask-input-group {
        display: flex;
        gap: 8px;
        margin-top: 16px;
    }
    .subtask-field {
        flex: 1;
        background: var(--bg);
        border: 1px solid var(--line);
        color: var(--text);
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 0.9rem;
    }
    .subtask-field:focus {
        border-color: var(--gold);
        outline: none;
    }
    .subtask-add-btn {
        background: var(--gold);
        color: var(--bg);
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
</style>

<div class="page-shell">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <div class="details-container">
            
            <a href="tasks.php" style="color: var(--gold); text-decoration: none; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 6px; margin-bottom: 16px;">
                <i class="fa-solid fa-arrow-right"></i> العودة إلى لوحة القيادة العامة
            </a>

            <div class="details-card">
                <header style="border-bottom: 1px solid var(--line); margin-bottom: 20px; padding-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <span style="font-size: 0.8rem; background: rgba(212,175,55,0.1); color: var(--gold); padding: 4px 8px; border-radius: 4px; font-weight: 600;">
                            <?php echo htmlspecialchars($task['project_title'] ?? 'مهمة مستقلة عامة', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <h1 style="margin: 8px 0 4px 0; color: var(--text); font-size: 1.5rem; font-weight: 700;">
                            <?php echo htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </h1>
                    </div>
                    <a href="edit_task.php?id=<?php echo $taskId; ?>" style="background: rgba(255,255,255,0.05); border: 1px solid var(--line); color: var(--text); padding: 8px 14px; border-radius: 6px; font-size: 0.85rem; text-decoration: none; font-weight: 600;">
                        <i class="fa-solid fa-pen-to-square"></i> تعديل
                    </a>
                </header>

                <div style="margin: 16px 0;">
                    <h3 style="color: var(--muted); font-size: 0.85rem; margin-bottom: 6px; font-weight: 600;">الوصف والمخرجات التكتيكية:</h3>
                    <p style="color: var(--text); font-size: 0.95rem; line-height: 1.6; margin: 0; background: rgba(0,0,0,0.1); padding: 12px; border-radius: 8px; border-left: 3px solid var(--gold);">
                        <?php echo nl2br(htmlspecialchars($task['description'] ?? 'لا يوجد وصف تفصيلي لهذه المهمة.', ENT_QUOTES, 'UTF-8')); ?>
                    </p>
                </div>

                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">الحالة التشغيلية</span>
                        <span class="meta-value">
                            <?php 
                                echo $task['status'] === 'completed' ? '🟢 مكتملة' : ($task['status'] === 'in_progress' ? '⚡ قيد التنفيذ' : '⏳ معلقة');
                            ?>
                        </span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">مستوى الأولوية</span>
                        <span class="meta-value">
                            <?php 
                                echo $task['priority'] === 'high' ? '🔴 عالية (حرجة)' : ($task['priority'] === 'low' ? '🟢 منخفضة' : '🟡 متوسطة');
                            ?>
                        </span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">المسؤول عن التنفيذ</span>
                        <span class="meta-value">👤 <?php echo htmlspecialchars($task['assigned_user'] ?? 'غير معين', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">تاريخ الاستحقاق</span>
                        <span class="meta-value">📅 <?php echo !empty($task['due_date']) ? htmlspecialchars($task['due_date'], ENT_QUOTES, 'UTF-8') : 'مفتوح'; ?></span>
                    </div>
                </div>

                <div class="subtasks-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <h2 style="margin: 0; font-size: 1.1rem; color: var(--text); font-weight: 700;">العمليات والخطوات الصغرى</h2>
                        <div style="font-size: 0.85rem; color: var(--muted); font-weight: 600;">
                            تقدم المهمة: <span id="progress-text"><?php echo "{$completedSub}/{$totalSub}"; ?></span> 
                            (<span id="progress-percent" style="color: var(--gold); font-weight: 700;"><?php echo $initialPercent; ?>%</span>)
                        </div>
                    </div>

                    <div class="progress-boundary">
                        <div class="progress-filler" id="bar-filler"></div>
                    </div>

                    <div id="subtasks-list-container" style="margin-top: 16px;">
                        <?php if (empty($subtasks)): ?>
                            <p class="empty-subtask-state" style="margin: 0; color: var(--muted); font-size: 0.88rem; text-align: center; padding: 20px 0; background: rgba(0,0,0,0.05); border-radius: 8px; border: 1px dashed var(--line);">
                                لا توجد خطوات صغرى مجدولة لهذه العملية حالياً.
                            </p>
                        <?php else: ?>
                            <?php foreach ($subtasks as $sub): ?>
                                <?php 
                                    $subId = (int)$sub['id']; 
                                    $isDone = (int)$sub['is_completed'] === 1;
                                ?>
                                <div class="subtask-node" id="subtask-row-<?php echo $subId; ?>">
                                    <label class="subtask-lead">
                                        <input type="checkbox" 
                                               onchange="executeSubtaskToggle(this, <?php echo $subId; ?>)" 
                                               <?php echo $isDone ? 'checked' : ''; ?>
                                               style="accent-color: var(--gold); cursor: pointer; transform: scale(1.15);">
                                        <span class="subtask-text <?php echo $isDone ? 'subtask-completed-state' : ''; ?>" id="subtask-text-<?php echo $subId; ?>">
                                            <?php echo htmlspecialchars($sub['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="subtask-input-group">
                        <input type="text" 
                               id="new-subtask-field" 
                               class="subtask-field" 
                               placeholder="اكتب خطوة تكتيكية صغرى جديدة للعملية...">
                        <button type="button" 
                                class="subtask-add-btn" 
                                onclick="triggerSubtaskInsertion()">
                            <i class="fa-solid fa-plus"></i> حقن خطوة
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<script>
    // حقن مفتاح الأمان لحظر هجمات التزوير الإلكتروني CSRF Shielding
    const CSRF_PROTECTION_TOKEN = "<?php echo $_SESSION['csrf_token'] ?? ''; ?>";
    const CURRENT_PARENT_TASK_ID = <?php echo $taskId; ?>;

    /**
     * محرك تبديل حالة المهام الفرعية (Fetch Payload Manager)
     * يستدعي ملف المزامنة الهجين api/toggle_subtask.php ليعكس الحالة الرقمية ويستقبل النسب الإحصائية
     */
    async function executeSubtaskToggle(checkboxElement, subtaskId) {
        const textElement = document.getElementById(`subtask-text-${subtaskId}`);
        const rowElement = document.getElementById(`subtask-row-${subtaskId}`);
        
        try {
            if (rowElement) rowElement.style.opacity = '0.5';

            const response = await fetch('api/toggle_subtask.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    sub_task_id: subtaskId, // مطابقة دقيقة لمسمى مدخلات الـ API القديم المحصن
                    csrf_token: CSRF_PROTECTION_TOKEN
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.error || 'فشلت معالجة التحديث داخل قاعدة البيانات.');
            }

            // الاستجابة الهجينة الناجحة: تحديث البنية البصرية والمظهر فوراُ
            if (result.data.is_completed === 1) {
                textElement.classList.add('subtask-completed-state');
            } else {
                textElement.classList.remove('subtask-completed-state');
            }

            // مزامنة شريط التقدم المركزي والأرقام في أعلى الكرت
            updateDashboardMetrics(result.data.completed, result.data.total, result.data.new_percent);

        } catch (error) {
            checkboxElement.checked = !checkboxElement.checked;
            alert(`تنبيه أمني/تقني: ${error.message}`);
        } finally {
            if (rowElement) rowElement.style.opacity = '1';
        }
    }

    /**
     * محرك حقن وإضافة السجلات الفرعية فورياً دون تجميد أو إعادة تحميل المتصفح
     */
    async function triggerSubtaskInsertion() {
        const inputField = document.getElementById('new-subtask-field');
        const container = document.getElementById('subtasks-list-container');
        
        if (!inputField || !inputField.value.trim()) return;
        const subtaskTitle = inputField.value.trim();

        try {
            const response = await fetch('api/create_subtask.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    task_id: CURRENT_PARENT_TASK_ID,
                    title: subtaskTitle,
                    csrf_token: CSRF_PROTECTION_TOKEN
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.error || 'فشل إدخال السجل.');
            }

            // تصفير الخانة وتفريغها للإجراء القادم
            inputField.value = '';

            // مسح عبارة "لا توجد خطوات صغرى" إن وجدت
            const emptyStateLabel = container.querySelector('.empty-subtask-state');
            if (emptyStateLabel) emptyStateLabel.remove();

            // حقن كود الـ HTML الخاص بالصف المضاف تفاعلياً داخل شجرة الـ DOM
            const nodeHtml = `
                <div class="subtask-node" id="subtask-row-${result.subtask_id}" style="animation: fadeIn 0.3s ease-out;">
                    <label class="subtask-lead">
                        <input type="checkbox" onchange="executeSubtaskToggle(this, ${result.subtask_id})" style="accent-color: var(--gold); cursor: pointer; transform: scale(1.15);">
                        <span class="subtask-text" id="subtask-text-${result.subtask_id}">${result.title}</span>
                    </label>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', nodeHtml);

            // تحديث العدادات النصية والحسابية محلياً لاستيعاب زيادة العدد الإجمالي للمهام الفرعية
            recalculateMetricsLocal();

        } catch (error) {
            alert(`تنبيه: ${error.message}`);
        }
    }

    /**
     * تحديث فوري للمؤشرات البصرية وشريط التقدم (DOM Updater)
     */
    function updateDashboardMetrics(completed, total, percent) {
        const textNode = document.getElementById('progress-text');
        const percentNode = document.getElementById('progress-percent');
        const barFiller = document.getElementById('bar-filler');

        if (textNode) textNode.textContent = `${completed}/${total}`;
        if (percentNode) percentNode.textContent = `${percent}%`;
        if (barFiller) barFiller.style.width = `${percent}%`;
    }

    /**
     * دالة مساعدة لإعادة الحساب الفوري للأرقام الإجمالية عند إضافة سجل جديد
     */
    function recalculateMetricsLocal() {
        const textNode = document.getElementById('progress-text');
        if (textNode) {
            const parts = textNode.textContent.split('/');
            if (parts.length === 2) {
                const completed = parseInt(parts[0]);
                const total = parseInt(parts[1]) + 1;
                const percent = Math.round((completed / total) * 100);
                updateDashboardMetrics(completed, total, percent);
            }
        }
    }
</script>
</body>
</html>

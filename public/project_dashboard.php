<?php
/**
 * Golden Gate V2 | Strategic Project Dashboard Engine with Action Triggers
 * Architecture: Fail-Secure Architecture, Unified Access Validation, Structural DOM Integrity
 * Language Environment: Code in English / Explanations in Arabic
 */

declare(strict_types=1);

// 1. Session Isolation and Initialization via Centralized Filter
require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// 2. Access Control Guard
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($projectId <= 0) {
    header('Location: projects.php');
    exit;
}

// Check CSRF Token for sensitive operations verification
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$project = null;
$phases = [];
$tasks = [];
$dashboardError = null;

try {
    // Inject centralized singleton pooling database script
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';

    // 3. Structured RBAC Query Verification
    if ($isSuperAdmin) {
        $stmt = $pdo->prepare("SELECT p.*, u.full_name AS creator_name FROM `projects` p JOIN `users` u ON p.creator_id = u.id WHERE p.id = ?");
        $stmt->execute([$projectId]);
    } else {
        $stmt = $pdo->prepare("SELECT p.*, u.full_name AS creator_name FROM `projects` p JOIN `users` u ON p.creator_id = u.id JOIN `project_members` pm ON p.id = pm.project_id WHERE p.id = ? AND pm.user_id = ?");
        $stmt->execute([$projectId, $currentUserId]);
    }
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    // Bounce unprivileged or non-existent entity access requests
    if (!$project) {
        header('Location: projects.php');
        exit;
    }

    // RBAC Guard: تحديد ما إذا كان المستخدم الحالي يمتلك صلاحية تعديل/حذف المشروع
    $canManageProject = $isSuperAdmin || (int)$project['creator_id'] === $currentUserId;

    // Fetch Milestone Roadmap Phases
    $phasesStmt = $pdo->prepare("SELECT * FROM `project_phases` WHERE `project_id` = ? ORDER BY `order_index` ASC");
    $phasesStmt->execute([$projectId]);
    $phases = $phasesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Linked Tactical Tasks Components
    $tasksStmt = $pdo->prepare("SELECT * FROM `tasks` WHERE `project_id` = ? ORDER BY `created_at` DESC");
    $tasksStmt->execute([$projectId]);
    $tasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    // Mask Raw Technical Exception Messages from users, route details to secure runtime servers logs
    error_log("[Golden Gate Project Dashboard Operation Error]: " . $e->getMessage() . " in " . $e->getFile());
    $dashboardError = "خطأ أمني تشغيلي: فشل محرك النظام في استدعاء بيانات ومراحل اللوحة الاستراتيجية.";
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 24px;
    }
    @media (min-width: 768px) {
        .dashboard-grid .full-width {
            grid-column: 1 / -1;
        }
    }
    .info-panel {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 20px;
    }
    .info-panel h2 {
        margin: 0 0 16px 0;
        font-size: 1rem;
        color: var(--gold);
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .info-panel h2 .title-wrapper {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid var(--line);
        font-size: 0.9rem;
    }
    .info-row:last-child { border-bottom: none; }
    .info-label { color: var(--muted); }
    .info-value { color: var(--text); font-weight: 600; }

    .phase-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        background: var(--bg);
        border-radius: 10px;
        margin-bottom: 8px;
        border: 1px solid var(--line);
    }
    .phase-status {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .phase-status.active { background: #3b82f6; }
    .phase-status.completed { background: #10b981; }
    .phase-status.pending { background: #6b7280; }
    .phase-name { flex-grow: 1; font-weight: 600; font-size: 0.9rem; }
    
    .phase-badge {
        font-size: 0.72rem;
        padding: 2px 10px;
        border-radius: 12px;
        font-weight: 700;
        margin-left: 12px;
    }
    .phase-badge.active { background: rgba(59,130,246,0.15); color: #3b82f6; }
    .phase-badge.completed { background: rgba(16,185,129,0.15); color: #10b981; }
    .phase-badge.pending { background: rgba(107,114,128,0.15); color: #9ca3af; }

    .mini-task-card {
        background: var(--bg);
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .mini-task-card .task-title {
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--text);
    }
    .mini-task-card .task-meta {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .status-tag {
        font-size: 0.72rem;
        padding: 2px 10px;
        border-radius: 12px;
        font-weight: 700;
    }
    .status-tag.pending { background: rgba(245,158,11,0.15); color: #f59e0b; }
    .status-tag.in_progress { background: rgba(59,130,246,0.15); color: #3b82f6; }
    .status-tag.completed { background: rgba(16,185,129,0.15); color: #10b981; }

    /* Tactical Responsive Control Action Buttons */
    .action-control-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-action-trigger {
        background: transparent;
        border: none;
        cursor: pointer;
        font-size: 0.92rem;
        padding: 4px 6px;
        border-radius: 4px;
        transition: background 0.2s, color 0.2s;
    }
    .btn-action-trigger.edit-trigger { color: var(--gold); }
    .btn-action-trigger.edit-trigger:hover { background: rgba(212, 175, 55, 0.1); }
    .btn-action-trigger.delete-trigger { color: var(--danger); }
    .btn-action-trigger.delete-trigger:hover { background: rgba(239, 68, 68, 0.1); }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--muted);
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 16px;
        transition: color 0.2s;
    }
    .back-link:hover { color: var(--gold); }
    .empty-state {
        text-align: center;
        padding: 30px;
        color: var(--muted);
        font-size: 0.9rem;
    }
</style>

<div class="page-shell">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <a href="projects.php" class="back-link"><i class="fa-solid fa-arrow-right"></i> العودة إلى المشاريع</a>

        <?php if ($dashboardError): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); padding: 16px; border-radius: 10px; margin-top: 24px; font-weight: 700;">
                <i class="fa-solid fa-triangle-exclamation" style="margin-left: 8px;"></i> <?php echo $dashboardError; ?>
            </div>
        <?php else: ?>

            <header class="topbar" style="border-bottom: none; padding-bottom: 0;">
                <div>
                    <p class="eyebrow">لوحة تحكم المشروع</p>
                    <h1 style="margin: 4px 0 0 0; color: var(--text);">
                        <?php echo htmlspecialchars($project['title'] ?? 'موجز استراتيجي', ENT_QUOTES, 'UTF-8'); ?>
                    </h1>
                    <p style="margin: 6px 0 0 0; color: var(--muted); font-size: 0.9rem;">
                        <i class="fa-solid fa-user-tie" style="color: var(--gold); margin-left: 4px;"></i>
                        <?php echo htmlspecialchars($project['client'] ?? 'مستقل', ENT_QUOTES, 'UTF-8'); ?>
                        <span style="margin: 0 8px; color: var(--line);">|</span>
                        <i class="fa-regular fa-user" style="margin-left: 4px;"></i>
                        <?php echo htmlspecialchars($project['creator_name'] ?? 'غير محدد', ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
                <div class="topbar-actions" style="display: flex; gap: 10px;">
                    <?php if ($canManageProject): ?>
                    <button onclick="handleProjectAction('edit', <?php echo $projectId; ?>)" class="btn-action-trigger edit-trigger" style="border: 1px solid var(--line); padding: 8px 12px; border-radius: 8px;" title="تعديل المشروع الرئيسي">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <button onclick="handleProjectDelete(<?php echo $projectId; ?>)" class="btn-action-trigger delete-trigger" style="border: 1px solid var(--line); padding: 8px 12px; border-radius: 8px;" title="حذف المشروع الرئيسي">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                    <?php endif; ?>
                    
                    <a href="tasks.php?project_id=<?php echo $projectId; ?>" class="primary-btn" style="background: var(--gold); color: var(--bg); border: none; padding: 10px 22px; font-weight: 700; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-list-check"></i> إدارة المهام
                    </a>
                </div>
            </header>

            <div class="dashboard-grid">
                <div class="info-panel">
                    <h2>
                        <span class="title-wrapper"><i class="fa-solid fa-circle-info"></i> معلومات المشروع</span>
                    </h2>
                    <div class="info-row">
                        <span class="info-label">الحالة</span>
                        <span class="info-value">
                            <?php
                                $statusMapping = ['planning' => 'تخطيط', 'active' => 'نشط', 'completed' => 'مكتمل', 'on_hold' => 'موقوف مؤقتاً'];
                                $statusClass = $project['status'] ?? 'planning';
                            ?>
                            <span class="status-badge badge-<?php echo $statusClass; ?>">
                                <?php echo $statusMapping[$statusClass] ?? 'غير محدد'; ?>
                            </span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">الوزن الاستراتيجي</span>
                        <span class="info-value"><span class="weight-tag"><?php echo htmlspecialchars((string)($project['weight'] ?? 0)); ?></span></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">تاريخ الإنشاء</span>
                        <span class="info-value"><?php echo isset($project['created_at']) ? date('Y-m-d', strtotime($project['created_at'])) : 'غير محدد'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">المسؤول</span>
                        <span class="info-value"><?php echo htmlspecialchars($project['creator_name'] ?? 'غير محدد', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>

                <div class="info-panel">
                    <h2>
                        <span class="title-wrapper"><i class="fa-solid fa-chart-line"></i> تقدم الإنجاز</span>
                    </h2>
                    <div style="text-align: center; padding: 20px 0;">
                        <div style="font-size: 3rem; font-weight: 800; color: var(--gold);">
                            <?php echo (int)($project['progress_percentage'] ?? 0); ?>%
                        </div>
                        <div class="progress-container" style="margin: 16px 0; height: 10px;">
                            <div class="progress-bar" style="width: <?php echo (int)($project['progress_percentage'] ?? 0); ?>%;"></div>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: var(--muted); font-size: 0.8rem;">
                            <span><i class="fa-solid fa-layer-group" style="margin-left: 4px;"></i> <?php echo count($tasks); ?> مهمة</span>
                            <span><i class="fa-solid fa-list" style="margin-left: 4px;"></i> <?php echo count($phases); ?> مرحلة</span>
                        </div>
                    </div>
                </div>

                <div class="info-panel full-width">
                    <h2>
                        <span class="title-wrapper"><i class="fa-solid fa-list-nodes"></i> مراحل المشروع</span>
                    </h2>
                    <?php if (empty($phases)): ?>
                        <div class="empty-state">لا توجد مراحل مسجلة لهذا المشروع.</div>
                    <?php else: ?>
                        <?php foreach ($phases as $phase): ?>
                            <div class="phase-item">
                                <div class="phase-status <?php echo htmlspecialchars($phase['status'] ?? 'pending'); ?>"></div>
                                <span class="phase-name"><?php echo htmlspecialchars($phase['phase_name'] ?? 'مرحلة غير مسمية', ENT_QUOTES, 'UTF-8'); ?></span>
                                
                                <span class="phase-badge <?php echo htmlspecialchars($phase['status'] ?? 'pending'); ?>">
                                    <?php
                                        $phaseStatusMap = ['pending' => 'معلقة', 'active' => 'قيد التنفيذ', 'completed' => 'مكتملة'];
                                        echo $phaseStatusMap[$phase['status'] ?? 'pending'] ?? 'معلقة';
                                    ?>
                                </span>

                                <div class="action-control-group">
                                    <button onclick="handlePhaseAction('edit', <?php echo (int)$phase['id']; ?>)" class="btn-action-trigger edit-trigger" title="تعديل المرحلة">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button onclick="handlePhaseDelete(<?php echo (int)$phase['id']; ?>)" class="btn-action-trigger delete-trigger" title="حذف المرحلة">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="info-panel full-width">
                    <h2>
                        <span class="title-wrapper"><i class="fa-solid fa-tasks"></i> المهام التكتيكية</span>
                    </h2>
                    <?php if (empty($tasks)): ?>
                        <div class="empty-state">لا توجد مهام مسندة لهذا المشروع بعد.</div>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <div class="mini-task-card">
                                <span class="task-title"><?php echo htmlspecialchars($task['title'] ?? 'مهمة بدون عنوان', ENT_QUOTES, 'UTF-8'); ?></span>
                                <div class="task-meta">
                                    <span class="status-tag <?php echo htmlspecialchars($task['status'] ?? 'pending'); ?>">
                                        <?php
                                            $taskStatusMap = ['pending' => 'معلقة', 'in_progress' => 'قيد التنفيذ', 'completed' => 'مكتملة'];
                                            echo $taskStatusMap[$task['status'] ?? 'pending'] ?? 'معلقة';
                                        ?>
                                    </span>

                                    <div class="action-control-group" style="margin-right: 8px; border-right: 1px solid var(--line); padding-right: 8px;">
                                        <button onclick="handleTaskAction('view', <?php echo (int)$task['id']; ?>)" class="btn-action-trigger edit-trigger" title="عرض المهمة">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button onclick="handleTaskAction('edit', <?php echo (int)$task['id']; ?>)" class="btn-action-trigger edit-trigger" title="تعديل المهمة">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <button onclick="handleTaskDelete(<?php echo (int)$task['id']; ?>)" class="btn-action-trigger delete-trigger" title="حذف المهمة">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        <?php endif; ?>
    </main>
</div>

<script>
    const SECURITY_CSRF_TOKEN = "<?php echo $_SESSION['csrf_token']; ?>";

    /**
     * Intercept and process execution commands for project entities
     */
    function handleProjectAction(action, projectId) {
        if (action === 'view') {
            window.location.href = `view_project.php?id=${projectId}`;
        } else if (action === 'edit') {
            window.location.href = `edit_project.php?id=${projectId}`;
        }
    }

    /**
     * Secure project deletion via POST (Zero-Reload, no CSRF leak in URL)
     */
    function handleProjectDelete(projectId) {
        if (!confirm('🚨 تحذير حرج: هل أنت متأكد من حذف هذا المشروع بالكامل؟ سيؤدي هذا إلى حذف جميع المراحل والمهام التكتيكية المرتبطة به نهائياً.')) return;

        const formData = new FormData();
        formData.append('project_id', projectId);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        fetch('api/delete_project.php', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            body: formData
        })
        .then(r => r.json())
        .then(result => {
            if (result.status === 'error') {
                alert('❌ ' + (result.message || 'فشل الحذف'));
            } else {
                window.location.href = 'projects.php';
            }
        })
        .catch(() => alert('❌ فشل الاتصال بالخادم.'));
    }

    /**
     * Secure phase deletion via POST (Zero-Reload)
     */
    function handlePhaseDelete(phaseId) {
        if (!confirm('هل أنت متأكد من حذف هذه المرحلة من خارطة الطريق؟')) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const formData = new FormData();
        formData.append('phase_id', phaseId);

        fetch('api/delete_phase.php', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            body: formData
        })
        .then(r => r.json())
        .then(result => {
            if (result.status === 'error') {
                alert('❌ ' + (result.message || 'فشل الحذف'));
            } else {
                location.reload();
            }
        })
        .catch(() => alert('❌ فشل الاتصال بالخادم.'));
    }

    /**
     * Intercept and process execution commands for project milestones (Phases)
     */
    function handlePhaseAction(action, phaseId) {
        if (action === 'view') {
            window.location.href = `view_phase.php?id=${phaseId}`;
        } else if (action === 'delete') {
            if (confirm('هل أنت متأكد من حذف هذه المرحلة من خارطة الطريق؟')) {
                window.location.href = `api/delete_phase.php?id=${phaseId}&token=${SECURITY_CSRF_TOKEN}`;
            }
        } else if (action === 'edit') {
            window.location.href = `edit_phase.php?id=${phaseId}`;
        }
    }

    /**
     * Secure task deletion via POST (Zero-Reload)
     */
    function handleTaskDelete(taskId) {
        if (!confirm('هل أنت متأكد من حذف هذه المهمة التكتيكية نهائياً؟')) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const formData = new FormData();
        formData.append('task_id', taskId);

        fetch('api/delete_task.php', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            body: formData
        })
        .then(r => r.json())
        .then(result => {
            if (result.status === 'error') {
                alert('❌ ' + (result.message || 'فشل الحذف'));
            } else {
                location.reload();
            }
        })
        .catch(() => alert('❌ فشل الاتصال بالخادم.'));
    }

    /**
     * Intercept and process execution commands for specific tactical tasks
     */
    function handleTaskAction(action, taskId) {
        if (action === 'view') {
            window.location.href = `view_task.php?id=${taskId}`;
        } else if (action === 'delete') {
            if (confirm('هل أنت متأكد من حذف هذه المهمة التكتيكية نهائياً؟')) {
                window.location.href = `api/delete_task.php?id=${taskId}&token=${SECURITY_CSRF_TOKEN}`;
            }
        } else if (action === 'edit') {
            window.location.href = `edit_task.php?id=${taskId}`;
        }
    }
</script>
</body>
</html>
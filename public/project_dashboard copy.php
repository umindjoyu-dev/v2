<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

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

$project = null;
$phases = [];
$tasks = [];
$error = null;

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';

    if ($isSuperAdmin) {
        $stmt = $pdo->prepare("SELECT p.*, u.full_name AS creator_name FROM `projects` p JOIN `users` u ON p.creator_id = u.id WHERE p.id = ?");
        $stmt->execute([$projectId]);
    } else {
        $stmt = $pdo->prepare("SELECT p.*, u.full_name AS creator_name FROM `projects` p JOIN `users` u ON p.creator_id = u.id JOIN `project_members` pm ON p.id = pm.project_id WHERE p.id = ? AND pm.user_id = ?");
        $stmt->execute([$projectId, $currentUserId]);
    }
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        header('Location: projects.php');
        exit;
    }

    $phasesStmt = $pdo->prepare("SELECT * FROM `project_phases` WHERE `project_id` = ? ORDER BY `order_index` ASC");
    $phasesStmt->execute([$projectId]);
    $phases = $phasesStmt->fetchAll(PDO::FETCH_ASSOC);

    $tasksStmt = $pdo->prepare("SELECT * FROM `tasks` WHERE `project_id` = ? ORDER BY `created_at` DESC");
    $tasksStmt->execute([$projectId]);
    $tasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("[Project Dashboard Error]: " . $e->getMessage());
    $error = "خطأ أثناء تحميل بيانات المشروع.";
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-top: 24px;
    }
    .dashboard-grid .full-width {
        grid-column: 1 / -1;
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
        gap: 8px;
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

        <?php if ($error): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); padding: 16px; border-radius: 10px; margin-top: 24px; font-weight: 700;">
                <i class="fa-solid fa-triangle-exclamation" style="margin-left: 8px;"></i> <?php echo $error; ?>
            </div>
        </main></div></body></html>
        <?php exit; endif; ?>

        <header class="topbar" style="border-bottom: none; padding-bottom: 0;">
            <div>
                <p class="eyebrow">لوحة تحكم المشروع</p>
                <h1 style="margin: 4px 0 0 0; color: var(--text);">
                    <?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?>
                </h1>
                <p style="margin: 6px 0 0 0; color: var(--muted); font-size: 0.9rem;">
                    <i class="fa-solid fa-user-tie" style="color: var(--gold); margin-left: 4px;"></i>
                    <?php echo htmlspecialchars($project['client'], ENT_QUOTES, 'UTF-8'); ?>
                    <span style="margin: 0 8px; color: var(--line);">|</span>
                    <i class="fa-regular fa-user" style="margin-left: 4px;"></i>
                    <?php echo htmlspecialchars($project['creator_name'] ?? 'غير محدد', ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
            <div class="topbar-actions">
                <a href="tasks.php?project_id=<?php echo $projectId; ?>" class="primary-btn" style="background: var(--gold); color: var(--bg); border: none; padding: 10px 22px; font-weight: 700; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-list-check"></i> إدارة المهام
                </a>
            </div>
        </header>

        <div class="dashboard-grid">
            <div class="info-panel">
                <h2><i class="fa-solid fa-circle-info"></i> معلومات المشروع</h2>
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
                    <span class="info-value"><span class="weight-tag"><?php echo htmlspecialchars((string)$project['weight']); ?></span></span>
                </div>
                <div class="info-row">
                    <span class="info-label">تاريخ الإنشاء</span>
                    <span class="info-value"><?php echo date('Y-m-d', strtotime($project['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">المسؤول</span>
                    <span class="info-value"><?php echo htmlspecialchars($project['creator_name'] ?? 'غير محدد', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <div class="info-panel">
                <h2><i class="fa-solid fa-chart-line"></i> تقدم الإنجاز</h2>
                <div style="text-align: center; padding: 20px 0;">
                    <div style="font-size: 3rem; font-weight: 800; color: var(--gold);">
                        <?php echo (int)$project['progress_percentage']; ?>%
                    </div>
                    <div class="progress-container" style="margin: 16px 0; height: 10px;">
                        <div class="progress-bar" style="width: <?php echo (int)$project['progress_percentage']; ?>%;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: var(--muted); font-size: 0.8rem;">
                        <span><i class="fa-solid fa-layer-group" style="margin-left: 4px;"></i> <?php echo count($tasks); ?> مهمة</span>
                        <span><i class="fa-solid fa-list" style="margin-left: 4px;"></i> <?php echo count($phases); ?> مرحلة</span>
                    </div>
                </div>
            </div>

            <div class="info-panel full-width">
                <h2><i class="fa-solid fa-list-tree"></i> مراحل المشروع</h2>
                <?php if (empty($phases)): ?>
                    <div class="empty-state">لا توجد مراحل مسجلة لهذا المشروع.</div>
                <?php else: ?>
                    <?php foreach ($phases as $phase): ?>
                        <div class="phase-item">
                            <div class="phase-status <?php echo $phase['status']; ?>"></div>
                            <span class="phase-name"><?php echo htmlspecialchars($phase['phase_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="phase-badge <?php echo $phase['status']; ?>">
                                <?php
                                    $phaseStatusMap = ['pending' => 'معلقة', 'active' => 'قيد التنفيذ', 'completed' => 'مكتملة'];
                                    echo $phaseStatusMap[$phase['status']] ?? 'معلقة';
                                ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="info-panel full-width">
                <h2><i class="fa-solid fa-tasks"></i> المهام التكتيكية</h2>
                <?php if (empty($tasks)): ?>
                    <div class="empty-state">لا توجد مهام مسندة لهذا المشروع بعد.</div>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                        <div class="mini-task-card">
                            <span class="task-title"><?php echo htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <div class="task-meta">
                                <span class="status-tag <?php echo $task['status']; ?>">
                                    <?php
                                        $taskStatusMap = ['pending' => 'معلقة', 'in_progress' => 'قيد التنفيذ', 'completed' => 'مكتملة'];
                                        echo $taskStatusMap[$task['status'] ?? 'pending'] ?? 'معلقة';
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
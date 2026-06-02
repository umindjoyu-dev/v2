<?php
/**
 * Golden Gate V2 | Strategic Projects Dashboard
 * Architecture: Object-Oriented, Secure Session Lock, Mobile-First UI Components
 * Language Environment: Code in English / Explanations in Arabic
 */

declare(strict_types=1);

// 1. Session Isolation and Security Hardening
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// 2. Sovereign Authentication Check
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$projectsList = [];
$projectsError = null;

try {
    // Structural Absolute Routing Framework
    $databaseConfigPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

    if (!file_exists($databaseConfigPath)) {
        throw new Exception("Critical File Missing: Database configuration could not be localized at " . $databaseConfigPath);
    }

    require_once $databaseConfigPath;
    
    if (!function_exists('getDBConnection')) {
        throw new Exception("Runtime Error: Central function getDBConnection() is undefined.");
    }

    $pdo = getDBConnection();

    // 3. Prepared Relational Query with Dynamic Member Aggregation
    // نستخدم الاستعلام لجلب المشاريع التي ينتمي إليها المستخدم الحالي، أو جميع المشاريع إذا كان super_admin
    $isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';

    if ($isSuperAdmin) {
        $sql = "SELECT p.*, u.full_name AS creator_name 
                FROM `projects` p
                JOIN `users` u ON p.creator_id = u.id
                ORDER BY p.weight DESC, p.created_at DESC";
        $stmt = $pdo->query($sql);
        $projectsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $sql = "SELECT p.*, u.full_name AS creator_name 
                FROM `projects` p
                JOIN `users` u ON p.creator_id = u.id
                JOIN `project_members` pm ON p.id = pm.project_id
                WHERE pm.user_id = ?
                ORDER BY p.weight DESC, p.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$currentUserId]);
        $projectsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    error_log("[Golden Gate Projects Architecture Error]: " . $e->getMessage());
    $projectsError = "خطأ حرج: فشل النظام في مزامنة واستدعاء سجلات المشاريع الاستراتيجية.";
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    /* Projects Grid Layout Architecture */
    .projects-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
        gap: 24px;
        margin-top: 24px;
    }

    .project-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        position: relative;
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s ease;
    }

    .project-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        border-color: var(--gold);
    }

    /* Progress Bar Engineering */
    .progress-container {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 8px;
        height: 8px;
        width: 100%;
        overflow: hidden;
        position: relative;
    }

    .progress-bar {
        background: linear-gradient(90deg, var(--gold), #f59e0b);
        height: 100%;
        border-radius: 8px;
        transition: width 0.5s ease-in-out;
    }

    /* Badge Systems */
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .badge-planning { background: rgba(156, 163, 175, 0.15); color: #9ca3af; }
    .badge-active { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
    .badge-completed { background: rgba(16, 185, 129, 0.15); color: #10b981; }
    .badge-on_hold { background: rgba(239, 68, 68, 0.15); color: #ef4444; }

    .weight-tag {
        background: rgba(212, 175, 55, 0.1);
        color: var(--gold);
        border: 1px solid rgba(212, 175, 55, 0.2);
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 600;
    }
</style>

<div class="page-shell">
    
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <header class="topbar">
            <div>
                <p class="eyebrow">المخطط الاستراتيجي ومتابعة الأداء</p>
                <h1 style="margin: 4px 0 0 0; color: var(--text);">المشاريع الميدانية</h1>
            </div>
            <div class="topbar-actions">
                <button id="openAddProjectBtn" class="primary-btn" style="background: var(--gold); color: var(--bg); border: none; padding: 10px 22px; font-weight: 700; border-radius: 8px; cursor: pointer;">
                    <i class="fa-solid fa-plus" style="margin-left: 6px;"></i> إضافة مشروع استراتيجي
                </button>
            </div>
        </header>

        <?php if ($projectsError): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); padding: 20px; border-radius: 12px; margin-top: 24px; font-weight: 700;">
                <i class="fa-solid fa-triangle-exclamation" style="margin-left: 8px;"></i> <?php echo $projectsError; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php exit; endif; ?>

        <div class="projects-grid">
            <?php if (empty($projectsList)): ?>
                <div style="grid-column: 1 / -1; text-align: center; color: var(--muted); padding: 50px; background: var(--panel); border-radius: 12px; border: 1px dashed var(--line);">
                    <i class="fa-solid fa-diagram-project" style="font-size: 2.5rem; color: var(--gold); margin-bottom: 16px; display: block;"></i>
                    لا توجد مشاريع مخصصة أو نشطة تابعة لحسابك حالياً في قاعدة البيانات.
                </div>
            <?php else: ?>
                <?php foreach ($projectsList as $project): ?>
                    <div class="project-card" onclick="window.location='project_dashboard.php?id=<?php echo $project['id']; ?>'" style="cursor: pointer;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="status-badge badge-<?php echo htmlspecialchars($project['status']); ?>">
                                <?php
                                    $statusMapping = ['planning' => 'تخطيط', 'active' => 'نشط', 'completed' => 'مكتمل', 'on_hold' => 'موقوف مؤقتاً'];
                                    echo $statusMapping[$project['status']] ?? 'غير محدد';
                                ?>
                            </span>
                            <span class="weight-tag" title="الوزن الاستراتيجي للمشروع">
                                <i class="fa-solid fa-star" style="margin-left: 4px; font-size: 0.75rem;"></i>
                                الوزن: <?php echo htmlspecialchars((string)$project['weight']); ?>
                            </span>
                        </div>

                        <div>
                            <h3 style="margin: 0 0 6px 0; color: var(--text); font-size: 1.2rem; font-weight: 700;">
                                <?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </h3>
                            <p style="margin: 0; color: var(--muted); font-size: 0.88rem; display: flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-user-tie" style="color: var(--gold); font-size: 0.85rem;"></i>
                                العميل: <span style="color: var(--text);"><?php echo htmlspecialchars($project['client'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </p>
                        </div>

                        <div style="margin-top: 4px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 0.85rem;">
                                <span style="color: var(--muted);">معدل الإنجاز الحالي</span>
                                <span style="color: var(--gold); font-weight: 700;"><?php echo (int)$project['progress_percentage']; ?>%</span>
                            </div>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: <?php echo (int)$project['progress_percentage']; ?>%;"></div>
                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--line); padding-top: 14px; margin-top: auto; display: flex; justify-content: space-between; align-items: center;">
                            <small style="color: var(--muted); font-size: 0.78rem;">
                                <i class="fa-regular fa-calendar-plus" style="margin-left: 4px;"></i>
                                <?php echo date('Y-m-d', strtotime($project['created_at'])); ?>
                            </small>
                            
                            <div style="display: flex; gap: 8px;" onclick="event.stopPropagation();">
                                <a href="tasks.php?project_id=<?php echo $project['id']; ?>" class="action-btn-mini" style="background: rgba(212,175,55,0.1); color: var(--gold); text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 700; border: 1px solid rgba(212,175,55,0.15);" title="عرض جدول المهام والعمليات">
                                    <i class="fa-solid fa-list-check" style="margin-left: 4px;"></i> المهام التكتيكية
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
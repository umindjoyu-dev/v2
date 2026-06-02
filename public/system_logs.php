<?php
/**
 * Golden Gate V2 | System Architecture Log Viewer
 * Architecture: Mobile-First Card Layout, Strict Admin Role Enforcement, Paginated Fail-Secure Stream
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// 1. تفعيل جدار الحماية وبدء تشغيل الجلسة الأمنية المشتركة
require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// حارس الهوية الرقمية (Authentication Guard)
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// حارس الصلاحيات الصارم (Authorization Guard): يسمح فقط للمشرفين بدخول منطقة السجلات
$isSuperAdmin = isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'super_admin';
if (!$isSuperAdmin) {
    http_response_code(403);
    die("خطأ أمني: غير مصرح لك بالوصول إلى سجلات النظام الحساسة.");
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();

// 2. معالجة الفلاتر القادمة من الواجهة (GET Parameters)
$levelFilter = !empty($_GET['level']) ? trim($_GET['level']) : 'all';
$searchQuery = !empty($_GET['search']) ? trim($_GET['search']) : '';

// إعدادات تقسيم الصفحات (Pagination) لضمان سرعة التحميل على الهواتف
$page = !empty($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

try {
    // 3. بناء الاستعلام الديناميكي بناءً على الفلاتر المدخلة
    $conditions = [];
    $params = [];

    if ($levelFilter !== 'all') {
        $conditions[] = "`level` = ?";
        $params[] = $levelFilter;
    }

    if (!empty($searchQuery)) {
        $conditions[] = "(`message` LIKE ? OR `context` LIKE ?)";
        $params[] = "%$searchQuery%";
        $params[] = "%$searchQuery%";
    }

    $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

    // استعلام حساب الإجمالي لمعرفة عدد الصفحات
    $countSql = "SELECT COUNT(*) FROM `system_logs` $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalLogs = (int)$countStmt->fetchColumn();
    $totalPages = (int)ceil($totalLogs / $perPage);

    // استعلام جلب السجلات النهائي مع ترتيب تنازلي (الأحدث أولاً) والحد من النتائج
    $logSql = "SELECT * FROM `system_logs` $whereClause ORDER BY `created_at` DESC LIMIT $perPage OFFSET $offset";
    $logStmt = $pdo->prepare($logSql);
    $logStmt->execute($params);
    $logs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("[System Logs Subsystem Failure]: " . $e->getMessage());
    $logs = [];
    $totalPages = 1;
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    /* حاوية السجلات المتوافقة مع الشاشات الصغيرة والكبيرة */
    .logs-wrapper {
        max-width: 900px;
        margin: 20px auto;
        padding: 0 16px;
    }

    /* كرت الفلترة المتقدم والبحث السريع */
    .filter-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    @media (min-width: 600px) {
        .filter-card {
            flex-direction: row;
            align-items: center;
        }
        .filter-card form {
            display: flex;
            width: 100%;
            gap: 12px;
        }
        .form-group-flex {
            flex: 1;
        }
    }

    /* كروت السجلات التكتيكية المحسنة للهواتف */
    .log-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 12px;
        border-right: 4px solid var(--muted);
        transition: transform 0.2s;
    }
    .log-card:hover {
        transform: translateY(-2px);
    }

    /* تلوين أطراف الكروت بحسب درجة خطورة السجل */
    .log-level-error, .log-level-critical { border-right-color: #ef4444 !important; }
    .log-level-warning { border-right-color: #f59e0b !important; }
    .log-level-info { border-right-color: #3b82f6 !important; }
    .log-level-debug { border-right-color: #10b981 !important; }

    .log-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.8rem;
        margin-bottom: 8px;
    }
    .log-badge {
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.72rem;
    }
    .badge-error, .badge-critical { background: rgba(239, 68, 68, 0.15); color: #ef4444; }
    .badge-warning { background: rgba(245, 158, 11, 0.15); color: #f59e0b; }
    .badge-info { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
    .badge-debug { background: rgba(16, 185, 129, 0.15); color: #10b981; }

    .log-message {
        font-size: 0.9rem;
        color: var(--text);
        line-height: 1.5;
        word-break: break-word;
    }
    .log-context {
        background: rgba(0,0,0,0.2);
        padding: 8px;
        border-radius: 6px;
        font-family: monospace;
        font-size: 0.8rem;
        color: #a7f3d0;
        margin-top: 8px;
        overflow-x: auto;
        white-space: pre-wrap;
    }

    /* أزرار التنقل بين الصفحات */
    .pagination-wrapper {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin-top: 20px;
        padding-bottom: 40px;
    }
    .page-link-btn {
        background: var(--panel);
        border: 1px solid var(--line);
        color: var(--text);
        padding: 8px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .page-link-btn.active {
        background: var(--gold);
        color: var(--bg);
        border-color: var(--gold);
    }
</style>

<div class="page-shell">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <div class="logs-wrapper">
            
            <header style="margin-bottom: 24px;">
                <p class="eyebrow" style="color: var(--gold); font-weight:700;">منطقة الإدارة والنظام</p>
                <h1 style="margin: 4px 0; color: var(--text); font-size: 1.6rem; font-weight: 800;">سجلات عمليات المنظومة (System Logs)</h1>
                <p style="margin: 0; color: var(--muted); font-size:0.85rem;">متابعة الأخطاء التشغيلية، ومسارات الأمن والتحذيرات الحرجة فوريّاً.</p>
            </header>

            <div class="filter-card">
                <form method="GET" action="system_logs.php" style="width: 100%; display: flex; flex-wrap: wrap; gap: 10px;">
                    <div class="form-group-flex" style="flex: 2; min-width: 200px;">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>" 
                               style="width:100%; background:var(--bg); border:1px solid var(--line); color:var(--text); padding:10px; border-radius:6px; font-size:0.88rem;" 
                               placeholder="ابحث في نص الرسالة أو السياق البرمجي...">
                    </div>
                    <div class="form-group-flex" style="flex: 1; min-width: 130px;">
                        <select name="level" style="width:100%; background:var(--bg); border:1px solid var(--line); color:var(--text); padding:10px; border-radius:6px; font-size:0.88rem; cursor: pointer;">
                            <option value="all" <?php echo $levelFilter === 'all' ? 'selected' : ''; ?>>كل المستويات</option>
                            <option value="critical" <?php echo $levelFilter === 'critical' ? 'selected' : ''; ?>>CRITICAL</option>
                            <option value="error" <?php echo $levelFilter === 'error' ? 'selected' : ''; ?>>ERROR</option>
                            <option value="warning" <?php echo $levelFilter === 'warning' ? 'selected' : ''; ?>>WARNING</option>
                            <option value="info" <?php echo $levelFilter === 'info' ? 'selected' : ''; ?>>INFO</option>
                            <option value="debug" <?php echo $levelFilter === 'debug' ? 'selected' : ''; ?>>DEBUG</option>
                        </select>
                    </div>
                    <button type="submit" style="background:var(--gold); color:var(--bg); border:none; padding:0 20px; height:40px; border-radius:6px; font-weight:700; font-size:0.88rem; cursor:pointer; width: 100%; max-width: 100px;">
                        <i class="fa-solid fa-filter"></i> تصفية
                    </button>
                </form>
            </div>

            <div class="logs-stream-container">
                <?php if (empty($logs)): ?>
                    <div style="background:var(--panel); border: 1px dashed var(--line); border-radius:10px; padding:40px; text-align:center; color:var(--muted); font-size:0.9rem;">
                        <i class="fa-solid fa-folder-open" style="font-size: 2rem; margin-bottom: 12px; color: var(--line);"></i>
                        <p style="margin:0;">لم يتم العثور على أي سجلات تطابق خيارات التصفية الحالية.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php 
                            $levelClass = 'log-level-' . strtolower($log['level']);
                            $badgeClass = 'badge-' . strtolower($log['level']);
                        ?>
                        <div class="log-card <?php echo $levelClass; ?>">
                            <div class="log-meta">
                                <span class="log-badge <?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars($log['level'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <span style="color: var(--muted); font-family: monospace;">
                                    ⏰ <?php echo htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                            <div class="log-message">
                                <?php echo htmlspecialchars($log['message'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <?php if (!empty($log['context'])): ?>
                                <details style="margin-top: 8px; cursor: pointer;">
                                    <summary style="font-size: 0.78rem; color: var(--gold); font-weight:600; outline:none;">عرض سياق تتبع الخطأ المتكامل (StackTrace)</summary>
                                    <pre class="log-context"><?php echo htmlspecialchars($log['context'], ENT_QUOTES, 'UTF-8'); ?></pre>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination-wrapper">
                    <?php if ($page > 1): ?>
                        <a href="system_logs.php?page=<?php echo $page - 1; ?>&level=<?php echo urlencode($levelFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" class="page-link-btn">السابق</a>
                    <?php endif; ?>

                    <?php 
                    // عرض ذكي لأرقام الصفحات بما يتلاءم مع حجم شاشات الهواتف المحمولة
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    for ($i = $startPage; $i <= $endPage; $i++): 
                    ?>
                        <a href="system_logs.php?page=<?php echo $i; ?>&level=<?php echo urlencode($levelFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" 
                           class="page-link-btn <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="system_logs.php?page=<?php echo $page + 1; ?>&level=<?php echo urlencode($levelFilter); ?>&search=<?php echo urlencode($searchQuery); ?>" class="page-link-btn">التالي</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </main>
</div>
</body>
</html>
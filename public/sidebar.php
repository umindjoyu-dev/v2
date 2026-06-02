<?php
/**
 * نظام البوابة الذهبية V2 | محرك الشريط الجانبي المركزي (Sidebar Navigation Component)
 * المعمارية: متجاوب بالكامل (Mobile-First)، يعتمد على فحص الصلاحيات حياً، وحقن الروابط المستقبلية.
 * الأمن: فحص صارم لجلسة المستخدم الحالية لتمييز الـ Super Admin عن غيره من الأعضاء.
 */

declare(strict_types=1);

// 1. التأكد من حماية الملف وعدم استدعائه خارج النظام أو قبل بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// 2. سحب بيانات الهوية والصلاحيات حياً من الجلسة الآمنة
$currentRole  = $_SESSION['global_role'] ?? 'member'; // القيمة الافتراضية لحماية النظام في حال عدم التعيين
$isSuperAdmin = ($currentRole === 'super_admin');
$userName     = htmlspecialchars($_SESSION['full_name'] ?? 'مستخدم المنظومة', ENT_QUOTES, 'UTF-8');
$userRoleName = $isSuperAdmin ? 'المشرف العام (Super Admin)' : 'عضو تنفيذي (Member)';

// 3. دالة ذكية لتحديد الرابط النشط وإضافة كلاس "active" ديناميكياً لتسهيل الـ UX
function isPageActive(string $pageName): string {
    $currentScript = basename($_SERVER['SCRIPT_NAME']);
    return ($currentScript === $pageName) ? 'active' : '';
}
?>

<aside class="sidebar">
    <div>
        <div class="brand-block">
            <div class="brand-icon">
                <i class="fa-solid fa-shield-halved" style="color: var(--gold);"></i>
            </div>
            <div>
                <p class="brand-kicker">نظام الإدارة v2</p>
                <h2 style="margin:0; font-size:1.1rem; color:var(--text); font-weight: 700;">البوابة الذهبية</h2>
            </div>
        </div>

        <nav class="sidebar-nav" style="display: flex; flex-direction: column; gap: 4px; margin-top: 24px;">
            
            <small class="muted" style="padding: 0 12px; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase;">العامة والتنفيذ</small>
            
            <a href="index.php" class="nav-link <?php echo isPageActive('index.php'); ?>">
                <i class="fa-solid fa-chart-line"></i> لوحة القيادة
            </a>

            <a href="projects.php" class="nav-link <?php echo isPageActive('projects.php') || basename($_SERVER['SCRIPT_NAME']) === 'project_dashboard.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check"></i> إدارة المشاريع
            </a>

            <a href="tasks.php" class="nav-link <?php echo isPageActive('tasks.php'); ?>">
                <i class="fa-solid fa-list-check"></i> إدارة المهام
            </a>

            <a href="profile.php" class="nav-link <?php echo isPageActive('profile.php'); ?>">
                <i class="fa-solid fa-user-gear"></i> الحساب والأمان
            </a>

            <div style="margin-top: 12px; display: flex; flex-direction: column; gap: 4px;">
                <small class="muted" style="padding: 0 12px; font-size: 0.75rem; letter-spacing: 1px;">أجنحة النظام المستقبلية</small>
                
                <a href="reports.php" class="nav-link <?php echo isPageActive('reports.php'); ?>" style="opacity: 0.6;" title="قيد التطوير في المرحلة القادمة">
                    <i class="fa-solid fa-chart-pie"></i> التقارير والتحليلات <span style="font-size: 0.65rem; background: rgba(214,175,85,0.1); color: var(--gold); padding: 2px 6px; border-radius: 4px; margin-right: auto;">قريباً</span>
                </a>

                <a href="documents.php" class="nav-link <?php echo isPageActive('documents.php'); ?>" style="opacity: 0.6;" title="قيد التطوير في المرحلة القادمة">
                    <i class="fa-solid fa-file-invoice-dollar"></i> العقود والوثائق <span style="font-size: 0.65rem; background: rgba(214,175,85,0.1); color: var(--gold); padding: 2px 6px; border-radius: 4px; margin-right: auto;">قريباً</span>
                </a>

                <a href="notifications_archive.php" class="nav-link <?php echo isPageActive('notifications_archive.php'); ?>" style="opacity: 0.6;">
                    <i class="fa-solid fa-box-archive"></i> أرشيف الإشعارات
                </a>
            </div>

            <?php if ($isSuperAdmin): ?>
                <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--line); display: flex; flex-direction: column; gap: 4px;">
                    <small style="padding: 0 12px; font-size: 0.75rem; color: var(--gold); font-weight: 700; letter-spacing: 1px;">
                        <i class="fa-solid fa-unlock-keyhole" style="font-size: 0.7rem;"></i> أدوات التحكم السيادية
                    </small>
                    
                    <a href="admin_users.php" class="nav-link <?php echo isPageActive('admin_users.php'); ?>">
                        <i class="fa-solid fa-users-gear" style="color: var(--gold);"></i> إدارة المستخدمين
                    </a>

                    <a href="system_logs.php" class="nav-link <?php echo isPageActive('system_logs.php'); ?>">
                        <i class="fa-solid fa-terminal" style="color: var(--gold);"></i> سجلات الخادم الحية
                    </a>

                    <a href="settings.php" class="nav-link <?php echo isPageActive('settings.php'); ?>" style="opacity: 0.6;">
                        <i class="fa-solid fa-sliders" style="color: var(--gold);"></i> الإعدادات العامة <span style="font-size: 0.65rem; background: rgba(214,175,85,0.1); color: var(--gold); padding: 2px 6px; border-radius: 4px; margin-right: auto;">V2</span>
                    </a>
                </div>
            <?php endif; ?>

        </nav>
    </div>

    <div class="user-block" style="border-top: 1px solid var(--line); padding-top: 16px; margin-top: auto;">
        <div class="mini-status" style="border: 1px solid <?php echo $isSuperAdmin ? 'var(--gold)' : 'var(--line)'; ?>; border-radius: 12px; padding: 10px; background: var(--panel-2); display: flex; align-items: center; gap: 10px;">
            <div class="status-dot" style="background: <?php echo $isSuperAdmin ? 'var(--gold)' : '#10b981'; ?>;"></div>
            <div style="flex-grow: 1; overflow: hidden;">
                <p style="margin:0; font-weight:700; color: var(--text); font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo $userName; ?></p>
                <small class="muted" style="font-size: 0.75rem; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo $userRoleName; ?></small>
            </div>
        </div>
        
        <a href="logout.php" class="nav-link" style="margin-top: 8px; color: var(--danger); background: rgba(239,68,68,0.05); border: 1px solid rgba(239,68,68,0.1); border-radius: 8px; justify-content: center; font-weight: 700;">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> إنهاء الجلسة الآمنة
        </a>
    </div>
</aside>
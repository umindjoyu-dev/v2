<?php
/**
 * نظام البوابة الذهبية V2 | لوحة التحكم المركزية وإدارة الحسابات الإستراتيجية (Advanced User Engine)
 * المسؤولية: عرض، إنشاء، وتعديل صلاحيات حسابات فريق العمل والمطورين بالنظام
 * المعمارية: محمية بالكامل بنظام الصلاحيات الصارم (Strict RBAC)، وتعتمد واجهة الكروت المتجاوبة (Mobile-First Cards)
 * التحديث الأخير: 2026-05-27
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$globalRole = $_SESSION['global_role'] ?? 'member';
if ($globalRole !== 'super_admin') {
    header('Location: index.php');
    exit;
}

$adminName = htmlspecialchars($_SESSION['full_name'] ?? 'المشرف العام', ENT_QUOTES, 'UTF-8');
$usersList = [];
$dbError   = null;

// ====================================================================
// 2. موديول مزامنة وجلب البيانات الحية (Data Synchronizer)
// ====================================================================

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    // جلب كافة سجلات المستخدمين مرتبين تنازلياً حسب الأحدث
    $stmt = $pdo->query("SELECT `id`, `email`, `full_name`, `global_role`, `is_active`, `last_login`, `created_at` FROM `users` ORDER BY `created_at` DESC");
    $usersList = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("[Admin Users Core Pipeline Error]: " . $e->getMessage());
    $dbError = "خطأ حرج: فشل النظام في مزامنة بيانات المستخدمين مع قاعدة البيانات.";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:;">
    <title>إدارة الحسابات الإستراتيجية | البوابة الذهبية V2</title>
    
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght=400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* التنسيقات الهيكلية المتقدمة للنوافذ المنبثقة والتحكم الزجاجي الضبابي */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            display: grid;
            place-items: center;
            z-index: 9999;
            transition: opacity 0.3s ease;
            padding: 20px;
            box-sizing: border-box;
        }
        .modal-card {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: var(--radius-lg);
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid var(--line);
            background: rgba(0,0,0,0.1);
        }
        .icon-btn {
            background: transparent;
            border: none;
            color: var(--muted);
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.2s;
        }
        .icon-btn:hover { color: var(--danger); }
        .hidden { display: none !important; opacity: 0; pointer-events: none; }
        
        @keyframes modalSlideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>

    <div class="page-shell">
        
        <aside class="sidebar">
            <div>
                <div class="brand-block">
                    <div class="brand-icon"><i class="fa-solid fa-shield-halved" style="color: var(--gold);"></i></div>
                    <div>
                        <p class="brand-kicker">نظام الإدارة v2</p>
                        <h2 style="margin:0; font-size:1.1rem; color:var(--text);">البوابة الذهبية</h2>
                    </div>
                </div>
                <nav class="sidebar-nav">
                    <a href="index.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> لوحة التحكم</a>
                    <a href="admin_users.php" class="nav-link active"><i class="fa-solid fa-users-gear"></i> إدارة الحسابات</a>
                </nav>
            </div>
            <div class="user-block">
                <div class="mini-status">
                    <div class="status-dot"></div>
                    <div style="flex-grow: 1;">
                        <p style="margin:0; font-weight:700; color:var(--text);"><?php echo $adminName; ?></p>
                        <small class="muted">سوبر أدمن نشط</small>
                    </div>
                    <a href="logout.php" title="خروج آمن" style="color: var(--danger);"><i class="fa-solid fa-power-off"></i></a>
                </div>
            </div>
        </aside>

        <main class="content-shell">
            <header class="topbar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <p class="eyebrow">صلاحيات النظام العليا (RBAC Control)</p>
                    <h1 style="margin: 4px 0 0 0; color: var(--text);">إدارة وتعديل الحسابات</h1>
                </div>
                <button id="openAddModalBtn" class="primary-btn" style="background: var(--gold); color: var(--bg); font-weight: 700; padding: 12px 20px;">
                    <i class="fa-solid fa-user-plus" style="margin-left: 6px;"></i> إضافة مستخدم جديد
                </button>
            </header>

            <?php if ($dbError): ?>
                <div style="padding: 15px; background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); border-radius: 12px; margin-top: 20px; font-weight: 700;">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $dbError; ?>
                </div>
            <?php endif; ?>

            <section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 24px;">
                <?php foreach ($usersList as $user): ?>
                    <div class="panel user-card" style="padding: 24px; border: 1px solid var(--line); position: relative; border-radius: 14px; background: var(--panel); display: flex; flex-direction: column; justify-content: space-between; gap: 16px;">
                        
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <div style="width: 48px; height: 48px; background: rgba(214,175,85,0.1); border-radius: 50%; display: grid; place-items: center; color: var(--gold); font-size: 1.2rem; font-weight: 700;">
                                <?php echo mb_substr($user['full_name'], 0, 1, 'UTF-8'); ?>
                            </div>
                            <div style="flex-grow: 1;">
                                <h3 style="margin: 0 0 4px 0; color: var(--text); font-size: 1.1rem; font-weight: 700;"><?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p style="margin: 0; color: var(--muted); font-size: 0.85rem;"><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <span style="font-size: 0.75rem; padding: 4px 10px; border-radius: 20px; font-weight: 500; background: <?php echo $user['global_role'] === 'super_admin' ? 'rgba(214,175,85,0.15)' : 'rgba(96,165,250,0.1)'; ?>; color: <?php echo $user['global_role'] === 'super_admin' ? 'var(--gold)' : 'var(--info)'; ?>; border: 1px solid rgba(255,255,255,0.05);">
                                <i class="fa-solid <?php echo $user['global_role'] === 'super_admin' ? 'fa-crown' : 'fa-code'; ?>"></i> 
                                <?php echo $user['global_role'] === 'super_admin' ? 'سوبر أدمن' : 'مطور فريق عمل'; ?>
                            </span>

                            <span style="font-size: 0.75rem; padding: 4px 10px; border-radius: 20px; font-weight: 500; background: <?php echo $user['is_active'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)'; ?>; color: <?php echo $user['is_active'] ? 'var(--success)' : 'var(--danger)'; ?>;">
                                <i class="fa-solid <?php echo $user['is_active'] ? 'fa-circle-check' : 'fa-user-slash'; ?>"></i> 
                                <?php echo $user['is_active'] ? 'نشط بالنظام' : 'موقوف مؤقتاً'; ?>
                            </span>
                        </div>

                        <div style="font-size: 0.8rem; color: var(--muted); background: rgba(0,0,0,0.15); padding: 10px; border-radius: 8px; border: 1px solid var(--line);">
                            <i class="fa-regular fa-clock" style="margin-left: 4px;"></i> آخر دخول: 
                            <strong style="color: var(--text);">
                                <?php echo $user['last_login'] ? date('Y-m-d H:i', strtotime($user['last_login'])) : 'لم يسجل دخول بعد'; ?>
                            </strong>
                        </div>

                        <button class="primary-btn edit-user-btn" 
                                style="width: 100%; justify-content: center; background: transparent; border: 1px solid var(--line); color: var(--text);"
                                data-id="<?php echo $user['id']; ?>"
                                data-name="<?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-email="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-role="<?php echo $user['global_role']; ?>"
                                data-active="<?php echo $user['is_active']; ?>">
                            <i class="fa-regular fa-pen-to-square" style="margin-left: 6px;"></i> تعديل بيانات الحساب
                        </button>

                    </div>
                <?php endforeach; ?>
            </section>
        </main>
    </div>

    <div id="addUserModal" class="modal-overlay hidden">
        <div class="modal-card" style="max-width: 460px;">
            <div class="modal-header">
                <h3 style="margin:0; color:var(--text); font-size:1.2rem;"><i class="fa-solid fa-user-plus" style="color:var(--gold); margin-left:8px;"></i> إنشاء حساب إستراتيجي جديد</h3>
                <button type="button" id="closeAddModalBtn" class="icon-btn">&times;</button>
            </div>
            
            <form id="addUserForm" action="api/add_user.php" method="POST">
                <div style="padding: 24px;">
                    <div style="margin-bottom: 16px;">
                        <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">الاسم الكامل الحقيقي</label>
                        <input type="text" name="full_name" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;" placeholder="أحمد العمراني" required>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">البريد الإلكتروني المعتمد</label>
                        <input type="email" name="email" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;" placeholder="username@golden-gateway.ma" required>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">الصلاحية (RBAC)</label>
                            <select name="global_role" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;">
                                <option value="member" selected>Member (مطور عمل)</option>
                                <option value="super_admin">Super Admin (سوبر أدمن)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">حالة النفاذ</label>
                            <select name="is_active" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;">
                                <option value="1" selected>Active (نشط)</option>
                                <option value="0">Suspended (موقوف)</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">كلمة المرور الأولية</label>
                        <input type="password" name="password" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;" placeholder="••••••••••••" required>
                    </div>

                    <p id="addModalFeedback" style="margin:0 0 16px 0; font-size:0.9rem; font-weight:700;"></p>

                    <div style="display:flex; justify-content:flex-end; gap:12px;">
                        <button type="button" id="cancelAddModalBtn" class="ghost-btn" style="background:transparent; border:1px solid var(--line); color:var(--muted); padding:10px 16px; border-radius:8px; cursor:pointer;">إلغاء</button>
                        <button type="submit" class="primary-btn" style="background: var(--gold); color: var(--bg);">إنشاء الحساب وتفعيل الإشعار</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="editUserModal" class="modal-overlay hidden">
        <div class="modal-card" style="max-width: 460px;">
            <div class="modal-header">
                <h3 style="margin:0; color:var(--text); font-size:1.2rem;"><i class="fa-solid fa-user-pen" style="color:var(--gold); margin-left:8px;"></i> تعديل وتهيئة الحساب الحالي</h3>
                <button type="button" id="closeModalBtn" class="icon-btn">&times;</button>
            </div>
            
            <form id="editUserForm" action="api/update_user.php" method="POST">
                <div style="padding: 24px;">
                    <input type="hidden" name="user_id" id="modalUserId">

                    <div style="margin-bottom: 16px;">
                        <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">الاسم الكامل الحقيقي</label>
                        <input type="text" name="full_name" id="modalFullName" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;" required>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">البريد الإلكتروني الحصري</label>
                        <input type="email" name="email" id="modalEmail" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;" required>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">الصلاحية الكونية (RBAC)</label>
                            <select name="global_role" id="modalRole" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;">
                                <option value="member">Member (مطور عمل)</option>
                                <option value="super_admin">Super Admin (سوبر أدمن)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">حالة النفاذ الفورية</label>
                            <select name="is_active" id="modalActive" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;">
                                <option value="1">Active (نشط)</option>
                                <option value="0">Suspended (موقوف)</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 20px; background: rgba(214,175,85,0.04); padding: 12px; border-radius: 8px; border: 1px dashed rgba(214,175,85,0.2);">
                        <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem; font-weight:700;">تحديث كلمة المرور <span style="color:var(--gold); font-size:0.75rem;">(اختياري)</span></label>
                        <input type="password" name="password" placeholder="اتركه فارغاً لعدم التغيير..." style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:10px; color:var(--text); box-sizing:border-box;">
                    </div>

                    <p id="modalFeedback" style="margin:0 0 16px 0; font-size:0.9rem; font-weight:700;"></p>

                    <div style="display:flex; justify-content:flex-end; gap:12px;">
                        <button type="button" id="cancelModalBtn" class="ghost-btn" style="background:transparent; border:1px solid var(--line); color:var(--muted); padding:10px 16px; border-radius:8px; cursor:pointer;">إلغاء الأمر</button>
                        <button type="submit" class="primary-btn">تحديث وحفظ الحساب حياً</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            // ------------------------------------------
            // أ) معالجات نافذة "إضافة مستخدم جديد"
            // ------------------------------------------
            const addModal     = document.getElementById('addUserModal');
            const openAddBtn   = document.getElementById('openAddModalBtn');
            const closeAddBtn  = document.getElementById('closeAddModalBtn');
            const cancelAddBtn = document.getElementById('cancelAddModalBtn');
            const addForm      = document.getElementById('addUserForm');
            const addFeedback  = document.getElementById('addModalFeedback');

            if(openAddBtn) {
                openAddBtn.addEventListener('click', () => {
                    if(addFeedback) addFeedback.innerText = '';
                    if(addForm) addForm.reset();
                    addModal.classList.remove('hidden');
                });
            }

            const hideAddModal = () => addModal.classList.add('hidden');
            if(closeAddBtn) closeAddBtn.onclick = hideAddModal;
            if(cancelAddBtn) cancelAddBtn.onclick = hideAddModal;

            if(addForm) {
                addForm.onsubmit = async (e) => {
                    e.preventDefault();
                    addFeedback.style.color = "var(--gold)";
                    addFeedback.innerText = "جاري التحقق وتوليد التشفير الرقمي للحساب الجديد...";

                    try {
                        const response = await fetch(addForm.action, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrfToken },
                            body: new FormData(addForm)
                        });
                        const result = await response.json();
                        if (result.status === 'success') {
                            addFeedback.style.color = "var(--success)";
                            addFeedback.innerText = "✔ " + result.message;
                            setTimeout(() => { hideAddModal(); window.location.reload(); }, 1200);
                        } else {
                            addFeedback.style.color = "var(--danger)";
                            addFeedback.innerText = "❌ " + result.message;
                        }
                    } catch (error) {
                        addFeedback.style.color = "var(--danger)";
                        addFeedback.innerText = "❌ فشل الاتصال بالخادم.";
                    }
                };
            }

            // ------------------------------------------
            // ب) معالجات نافذة "تعديل الحساب الحالي"
            // ------------------------------------------
            const editModal     = document.getElementById('editUserModal');
            const closeEditBtn  = document.getElementById('closeModalBtn');
            const cancelEditBtn = document.getElementById('cancelModalBtn');
            const editForm      = document.getElementById('editUserForm');
            const editFeedback  = document.getElementById('modalFeedback');

            document.querySelectorAll('.edit-user-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if(editFeedback) editFeedback.innerText = '';
                    document.getElementById('modalUserId').value   = btn.getAttribute('data-id');
                    document.getElementById('modalFullName').value = btn.getAttribute('data-name');
                    document.getElementById('modalEmail').value    = btn.getAttribute('data-email');
                    document.getElementById('modalRole').value     = btn.getAttribute('data-role');
                    document.getElementById('modalActive').value   = btn.getAttribute('data-active');
                    editModal.classList.remove('hidden');
                });
            });

            const hideEditModal = () => editModal.classList.add('hidden');
            if(closeEditBtn) closeEditBtn.onclick = hideEditModal;
            if(cancelEditBtn) cancelEditBtn.onclick = hideEditModal;

            if(editForm) {
                editForm.onsubmit = async (e) => {
                    e.preventDefault();
                    editFeedback.style.color = "var(--gold)";
                    editFeedback.innerText = "جاري الحفظ وتحديث التشفير الرقمي...";

                    try {
                        const response = await fetch(editForm.action, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrfToken },
                            body: new FormData(editForm)
                        });
                        const result = await response.json();
                        if (result.status === 'success') {
                            editFeedback.style.color = "var(--success)";
                            editFeedback.innerText = "✔ " + result.message;
                            setTimeout(() => { hideEditModal(); window.location.reload(); }, 1200);
                        } else {
                            editFeedback.style.color = "var(--danger)";
                            editFeedback.innerText = "❌ " + result.message;
                        }
                    } catch (error) {
                        editFeedback.style.color = "var(--danger)";
                        editFeedback.innerText = "❌ فشل الاتصال بالخادم.";
                    }
                };
            }
        });
    </script>
</body>
</html>
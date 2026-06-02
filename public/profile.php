<?php
/**
 * نظام البوابة الذهبية V2 | لوحة التحكم وإدارة الملف الشخصي السيادي
 * المعمارية: محمية بالكامل وتعتمد واجهة الكروت المرنة المتجاوبة (Mobile-First Cards Layout)
 * التحديث المعماري: ربط صارم مع محرك الاستكشاف وتجاوز استثناءات الاتصال الموضعية.
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$userData = [];
$profileError = null;

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDBConnection();

    // 3. الاستعلام المجهز الصارم (Prepared Statement) لجلب بيانات الهوية كاملة
    // تم إضافة الفحص الوقائي لضمان مطابقة بنية جدول الـ users
    $stmt = $pdo->prepare("SELECT `id`, `full_name`, `email`, `global_role` FROM `users` WHERE `id` = ?");
    $stmt->execute([$currentUserId]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userData) {
        throw new Exception("المعرف الرقمي النشط للجلسة (#{$currentUserId}) غير مدرج بجدول users.");
    }

} catch (Exception $e) {
    // تسجيل تفاصيل الاستثناء الفني داخل سجلات نظام البوابة الذهبية المحمية لحقن المراقبة
    error_log("[Golden Gate Profile Structural Error]: " . $e->getMessage());
    $profileError = "فشل النظام في مزامنة بيانات الهوية الرقمية بسبب تعارض مسارات الملفات التحتية أو اسم قاعدة البيانات.";
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    .profile-wrapper {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 24px;
        margin-top: 24px;
    }
    .profile-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .form-group label {
        font-size: 0.88rem;
        color: var(--text);
    }
    .form-control {
        width: 100%;
        padding: 12px;
        background: var(--panel-2);
        border: 1px solid var(--line);
        border-radius: 10px;
        color: var(--text);
        box-sizing: border-box;
        font-family: inherit;
    }
    .form-control:disabled {
        background: rgba(255,255,255,0.02);
        color: var(--muted);
        cursor: not-allowed;
    }
    .feedback-msg {
        font-size: 0.88rem;
        font-weight: 700;
        margin-top: 8px;
        min-height: 20px;
    }
</style>

<div class="page-shell">
    
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <header class="topbar">
            <div>
                <p class="eyebrow">إعدادات الهوية الرقمية ومحددات جدار الأمان</p>
                <h1 style="margin: 4px 0 0 0; color: var(--text);">الملف الشخصي</h1>
            </div>
        </header>

        <?php if ($profileError): ?>
            <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); padding: 20px; border-radius: 12px; margin-top: 24px; font-weight: 700;">
                <i class="fa-solid fa-triangle-exclamation" style="margin-left: 8px;"></i> <?php echo $profileError; ?>
                <br><small style="color:var(--text); font-weight:400; margin-top:5px; display:block;">توجيه تقني: تأكد من أن اسم قاعدة البيانات في ملف <code style="background:rgba(0,0,0,0.2); padding:2px 6px; border-radius:4px; font-family:monospace;">config/database.php</code> يطابق تماماً اسم القاعدة المنشأة في phpMyAdmin على خادمك المحلي.</small>
            </div>
        </main>
    </div>
</body>
</html>
<?php exit; endif; ?>

        <div class="profile-wrapper">
            
            <div class="profile-card">
                <div style="border-bottom: 1px solid var(--line); padding-bottom: 12px; margin-bottom: 4px;">
                    <h3 style="margin:0; color:var(--gold); font-size:1.1rem;"><i class="fa-regular fa-id-card"></i> المعلومات العامة للهوية</h3>
                    <p style="margin:4px 0 0 0; font-size:0.78rem; color:var(--muted);">تحديث بيانات العرض والاتصال الميداني المباشر.</p>
                </div>
                
                <form id="infoForm" action="api/update_profile.php" method="POST">
                    <input type="hidden" name="action" value="update_info">
                    
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label>الرقم التعريفي الفريد (ثابت بالسكيما)</label>
                        <input type="text" class="form-control" value="#<?php echo $userData['id'] ?? ''; ?>" disabled>
                    </div>

                    <div class="form-group" style="margin-bottom: 12px;">
                        <label>الاسم الكامل المستهدف</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($userData['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label>البريد الإلكتروني للعمل الحركي</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($userData['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>

                    <div id="infoFeedback" class="feedback-msg"></div>

                    <button type="submit" class="primary-btn" style="background: var(--gold); color: var(--bg); border: none; width: 100%; padding: 12px; font-weight: 700; border-radius: 10px; cursor: pointer; margin-top: 8px;">
                        حفظ ومزامنة الهوية حياً
                    </button>
                </form>
            </div>

            <div class="profile-card">
                <div style="border-bottom: 1px solid var(--line); padding-bottom: 12px; margin-bottom: 4px;">
                    <h3 style="margin:0; color:var(--danger); font-size:1.1rem;"><i class="fa-solid fa-key"></i> جدار حماية الحساب (Security Gate)</h3>
                    <p style="margin:4px 0 0 0; font-size:0.78rem; color:var(--muted);">تحديث دوري وشامل لشفرات الأمان المشفرة.</p>
                </div>

                <form id="securityForm" action="api/update_profile.php" method="POST">
                    <input type="hidden" name="action" value="update_password">

                    <div class="form-group" style="margin-bottom: 12px;">
                        <label>كلمة المرور الحالية الحية</label>
                        <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 12px;">
                        <label>كلمة المرور الإستراتيجية الجديدة</label>
                        <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label>تأكيد فك التشفير الجديد</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div id="securityFeedback" class="feedback-msg"></div>

                    <button type="submit" class="primary-btn" style="background: transparent; color: var(--danger); border: 1px solid var(--danger); width: 100%; padding: 12px; font-weight: 700; border-radius: 10px; cursor: pointer; margin-top: 8px;">
                        حقن شفرة الأمان الجديدة
                    </button>
                </form>
            </div>

        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        // أ) معالجة تحديث البيانات العامة حركياً
        const infoForm = document.getElementById('infoForm');
        const infoFeedback = document.getElementById('infoFeedback');

        if (infoForm) {
            infoForm.onsubmit = async (e) => {
                e.preventDefault();
                infoFeedback.style.color = "var(--gold)";
                infoFeedback.innerText = "جاري تحديث الهوية رقمياً في القاعدة الموحدة...";

                try {
                    const response = await fetch(infoForm.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken },
                        body: new FormData(infoForm)
                    });
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        infoFeedback.style.color = "var(--success)";
                        infoFeedback.innerText = "✔ " + result.message;
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        infoFeedback.style.color = "var(--danger)";
                        infoFeedback.innerText = "❌ " + result.message;
                    }
                } catch (error) {
                    infoFeedback.style.color = "var(--danger)";
                    infoFeedback.innerText = "❌ خطأ في الاتصال بالخادم الرئيسي.";
                }
            };
        }

        // ب) معالجة تحديث جدار الحماية (كلمة المرور)
        const securityForm = document.getElementById('securityForm');
        const securityFeedback = document.getElementById('securityFeedback');

        if (securityForm) {
            securityForm.onsubmit = async (e) => {
                e.preventDefault();
                securityFeedback.style.color = "var(--gold)";
                securityFeedback.innerText = "جاري حقن شفرة التشفير الجديدة بالخلفية...";

                try {
                    const response = await fetch(securityForm.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken },
                        body: new FormData(securityForm)
                    });
                    const result = await response.json();

                    if (result.status === 'success') {
                        securityFeedback.style.color = "var(--success)";
                        securityFeedback.innerText = "✔ " + result.message;
                        securityForm.reset();
                    } else {
                        securityFeedback.style.color = "var(--danger)";
                        securityFeedback.innerText = "❌ " + result.message;
                    }
                } catch (error) {
                    securityFeedback.style.color = "var(--danger)";
                    securityFeedback.innerText = "❌ فشل النظام في التواصل مع البوابة الأمنية.";
                }
            };
        }
    });
</script>
</body>
</html>
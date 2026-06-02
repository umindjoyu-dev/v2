<?php
/**
 * Golden Gate V2 | Strategic Configuration & Settings Dashboard
 * Architecture: Mobile-First Card Layout, Stateful Input Filtering, Anti-CSRF Token Shielding
 * Language Environment: Code in English / Inline Architecture Comments in Arabic
 */

declare(strict_types=1);

// 1. تفعيل جدار الحماية وبدء تشغيل الجلسة الأمنية المشتركة
require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

// فرض التحقق من الهوية الرقمية لمنع الزوار العشوائيين من الوصول لإعدادات المنظومة
if (!isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();
$currentUserId = (int)$_SESSION['user_id'];

// تهيئة متغيرات رسائل الاستجابة للمستخدم
$successMessage = "";
$errorMessage = "";

// 2. معالجة طلب الحفظ والتحديث (POST Request Pipeline)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // حارس الحماية ضد هجمات التزوير الإلكتروني (Anti-CSRF Validator)
    $incomingToken = $_POST['csrf_token'] ?? '';
    if (empty($incomingToken) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $incomingToken)) {
        http_response_code(403);
        $errorMessage = "خطأ أمني: فشل التحقق من رمز حماية الجلسة (CSRF Token).";
    } else {
        
        // التقاط وتطهير المدخلات القادمة من النموذج
        $fullName = trim($_POST['full_name'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $theme = trim($_POST['theme'] ?? 'dark');
        $notifications = isset($_POST['notifications']) ? 1 : 0;

        // التحقق من الحقول الإجبارية لضمان سلامة البيانات
        if (empty($fullName)) {
            $errorMessage = "عذراً، يجب إدخال الاسم الكامل ولا يمكن تركه فارغاً.";
        } elseif (!$email) {
            $errorMessage = "عذراً، يرجى إدخال بريد إلكتروني صالح وصحيح البنية.";
        } else {
            try {
                // تنفيذ معاملة التحديث الآمنة والمقيدة بـ LIMIT 1 لضمان عزل المعاملة
                $updateSql = "UPDATE `users` 
                              SET `full_name` = ?, `email` = ?, `theme_preference` = ?, `allow_notifications` = ? 
                              WHERE `id` = ? LIMIT 1";
                              
                $stmt = $pdo->prepare($updateSql);
                $executionState = $stmt->execute([$fullName, $email, $theme, $notifications, $currentUserId]);

                if ($executionState) {
                    $successMessage = "تم حفظ وتحديث إعدادات ملفك الشخصي بنجاح.";
                    
                    // تحديث الاسم في الجلسة النشطة ليعكس التعديل فورياً في القوائم والـ Sidebar
                    $_SESSION['full_name'] = $fullName;
                    $_SESSION['user_theme'] = $theme;

                    // تجديد توكن CSRF بعد الاستخدام الناجح لمنع إعادة الاستخدام (Replay Attack)
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                } else {
                    $errorMessage = "فشلت عملية الحفظ، يرجى التحقق من المدخلات والمحاولة لاحقاً.";
                }
            } catch (Exception $e) {
                // تدوين الخطأ داخلياً في السيرفر وحجبه عن المستخدم النهائي منعا لتسريب معطيات قاعدة البيانات
                error_log("[Settings Subsystem Write Failure]: " . $e->getMessage());
                $errorMessage = "خطأ تشغيلي: فشل النظام في معالجة طلب الحفظ.";
            }
        }
    }
}

// 3. جلب البيانات المحدثة للمستعمل لعرضها داخل الحقول (SSR Hydration)
try {
    $fetchSql = "SELECT `full_name`, `email`, `theme_preference`, `allow_notifications` 
                 FROM `users` WHERE `id` = ? LIMIT 1";
    $fetchStmt = $pdo->prepare($fetchSql);
    $fetchStmt->execute([$currentUserId]);
    $userSettings = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    if (!$userSettings) {
        throw new Exception("المستعمل غير موجود في قاعدة البيانات.");
    }
} catch (Exception $e) {
    error_log("[Settings Subsystem Read Failure]: " . $e->getMessage());
    die("خطأ نظام: تعذر استدعاء إعدادات حسابك حالياً.");
}
?>
<?php require_once __DIR__ . '/header.php'; ?>

<style>
    /* حاوية الإعدادات المصممة بقواعد Mobile-First لضمان المرونة على الهواتف */
    .settings-wrapper {
        max-width: 640px;
        margin: 20px auto;
        padding: 0 16px;
    }
    
    /* بطاقات الفصل التكتيكية */
    .settings-card {
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 18px;
    }
    .form-group label {
        font-size: 0.85rem;
        color: var(--muted);
        font-weight: 600;
    }
    .form-control {
        background: var(--bg);
        border: 1px solid var(--line);
        color: var(--text);
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 0.9rem;
        width: 100%;
        transition: border-color 0.2s;
    }
    .form-control:focus {
        border-color: var(--gold);
        outline: none;
    }

    /* مظهر مفاتيح التبديل (Checkbox Switch) المريح للأصابع على الشاشات الذكية */
    .switch-group {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid var(--line);
    }
    
    .save-btn {
        background: var(--gold);
        color: var(--bg);
        border: none;
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.95rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: opacity 0.2s;
    }
    .save-btn:hover {
        opacity: 0.9;
    }

    /* تنبيهات الإشعار */
    .alert-banner {
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 0.88rem;
        margin-bottom: 16px;
        font-weight: 600;
    }
    .alert-success { background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
    .alert-danger { background: rgba(239, 68, 68, 0.12); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
</style>

<div class="page-shell">
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="content-shell">
        <div class="settings-wrapper">
            
            <header style="margin-bottom: 24px;">
                <p class="eyebrow" style="color: var(--gold); font-weight:700;">التفضيلات الشخصية</p>
                <h1 style="margin: 4px 0; color: var(--text); font-size: 1.6rem; font-weight: 800;">إعدادات الحساب والنظام</h1>
                <p style="margin: 0; color: var(--muted); font-size:0.85rem;">تخصيص الهوية البصرية، وتحديث البيانات الأساسية للمنظومة.</p>
            </header>

            <?php if (!empty($successMessage)): ?>
                <div class="alert-banner alert-success">✅ <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (!empty($errorMessage)): ?>
                <div class="alert-banner alert-danger">⚠️ <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="settings.php" autocomplete="off">
                
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

                <div class="settings-card">
                    <h3 style="margin: 0 0 16px 0; font-size: 1.05rem; color: var(--text); border-bottom: 1px solid var(--line); padding-bottom: 8px;">
                        <i class="fa-solid fa-user-gear" style="color: var(--gold); margin-left: 6px;"></i> الهوية الرقمية للبروفايل
                    </h3>
                    
                    <div class="form-group">
                        <label for="full_name">الاسم الكامل للمستخدم</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" 
                               value="<?php echo htmlspecialchars($userSettings['full_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">عنوان البريد الإلكتروني (المستخدم لتسجيل الدخول)</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($userSettings['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="settings-card">
                    <h3 style="margin: 0 0 16px 0; font-size: 1.05rem; color: var(--text); border-bottom: 1px solid var(--line); padding-bottom: 8px;">
                        <i class="fa-solid fa-palette" style="color: var(--gold); margin-left: 6px;"></i> تفضيلات واجهة العرض والـ UI
                    </h3>

                    <div class="form-group">
                        <label for="theme">السمة البصرية للنظام (Theme)</label>
                        <select id="theme" name="theme" class="form-control" style="cursor: pointer;">
                            <option value="dark" <?php echo $userSettings['theme_preference'] === 'dark' ? 'selected' : ''; ?>>الوضع الليلي الاحترافي (Dark Gold)</option>
                            <option value="light" <?php echo $userSettings['theme_preference'] === 'light' ? 'selected' : ''; ?>>الوضع المضيء الكلاسيكي (Light)</option>
                        </select>
                    </div>

                    <div class="switch-group">
                        <div>
                            <p style="margin: 0; font-size: 0.9rem; color: var(--text); font-weight: 600;">تفعيل الإشعارات الفورية</p>
                            <p style="margin: 2px 0 0 0; font-size: 0.78rem; color: var(--muted);">استلام تنبيهات عند تحديث حالات المهام والعمليات التكتيكية.</p>
                        </div>
                        <input type="checkbox" name="notifications" value="1" 
                               <?php echo (int)$userSettings['allow_notifications'] === 1 ? 'checked' : ''; ?>
                               style="width: 20px; height: 20px; accent-color: var(--gold); cursor: pointer;">
                    </div>
                </div>

                <button type="submit" class="save-btn">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ وتثبيت التغييرات الحالية
                </button>

            </form>

        </div>
    </main>
</div>
</body>
</html>
<?php
/**
 * نظام البوابة الذهبية V2 | موديول إدارة النفاذ وبوابة المصادقة المطورة (Advanced Auth Gateway)
 * المسؤولية: التحقق من الهويات، تفعيل ميزة "تذكرني" الآمنة، وحماية الجلسات بنظام الصلاحيات (RBAC)
 * المميزات المضافة: إظهار كلمة المرور، تذكرني عبر الكوكيز، ورابط استعادة الحساب الإستراتيجي
 * التحديث الأخير: 2026-05-27
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Middleware/SecurityFilter.php';
SecurityFilter::startSecureSession();

require_once __DIR__ . '/../config/database.php';

// ميكانيكية الـ Auto-Login (تذكرني): إذا لم تكن هناك جلسة ولكن توجد كوكي "تذكرني" آمنة
if (!isset($_SESSION['authenticated']) && isset($_COOKIE['remember_me'])) {
    try {
        $pdo = getDBConnection();
        // فحص التوكن المشفر المخزن في الكوكي (ممارسة أمنية متقدمة لـ Remember Me)
        $rememberToken = $_COOKIE['remember_me'];
        
        // جلب المستخدم الذي يطابق التوكن النشط (يمكنك مستقبلاً إضافة جدولเฉพาะ للتوكنز لزيادة الأمان)
        // حالياً للتبسيط الميداني سنبحث بالبريد الإلكتروني المشفر داخل الكوكي أو إعادة المصادقة الآمنة
        $decoded = base64_decode($rememberToken);
        if ($decoded !== false && strpos($decoded, ':') !== false) {
            [$cookieEmail, $cookieToken] = explode(':', $decoded, 2);

            $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `email` = ? AND `is_active` = 1 AND `remember_token` = ? LIMIT 1");
            $stmt->execute([$cookieEmail, $cookieToken]);
            $user = $stmt->fetch();
            
            if ($user) {
                SecurityFilter::regenerateSession();
                $_SESSION['authenticated'] = true;
                $_SESSION['user_id']       = (int)$user['id'];
                $_SESSION['global_role']   = $user['global_role'];
                $_SESSION['full_name']     = $user['full_name'];
                
                header('Location: index.php');
                exit;
            }
        }
    } catch (Exception $e) {
        error_log("[Remember Me Auto-Login Failure]: " . $e->getMessage());
    }
}

// إذا كان المستخدم يمتلك جلسة نشطة بالفعل، يتم توجيهه فوراً للرئيسية
if (isset($_SESSION['authenticated'], $_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errorMessage = '';

// ====================================================================
// 2. موديول معالجة طلب الدخول والتحقق الرقمي (Authentication Pipeline)
// ====================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errorMessage = 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مجدداً.';
    } elseif (!SecurityFilter::checkLoginRateLimit()) {
        $errorMessage = 'تم تجاوز عدد المحاولات المسموح به. يرجى الانتظار 15 دقيقة قبل المحاولة مجدداً.';
    } else {
        $email      = trim($_POST['email'] ?? '');
        $password   = $_POST['password'] ?? '';
        $rememberMe = isset($_POST['remember_me']);

        if ($email === '' || $password === '') {
            $errorMessage = 'الرجاء إدخال البريد الإلكتروني وكلمة المرور بالكامل.';
            SecurityFilter::recordLoginAttempt();
        } else {
            try {
                $pdo = getDBConnection();

                $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `email` = ? AND `is_active` = 1 LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {

                    SecurityFilter::clearLoginAttempts();
                    SecurityFilter::regenerateSession();
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    $_SESSION['authenticated'] = true;
                    $_SESSION['user_id']       = (int)$user['id'];
                    $_SESSION['global_role']   = $user['global_role'];
                    $_SESSION['full_name']     = $user['full_name'];

                    if ($rememberMe) {
                        $rememberToken = bin2hex(random_bytes(32));
                        $cookieValue = base64_encode($user['email'] . ':' . $rememberToken);
                        $tokenStmt = $pdo->prepare("UPDATE `users` SET `remember_token` = ? WHERE `id` = ?");
                        $tokenStmt->execute([$rememberToken, $user['id']]);
                        setcookie('remember_me', $cookieValue, [
                            'expires' => time() + (15 * 24 * 60 * 60),
                            'path' => '/',
                            'secure' => true,
                            'httponly' => true,
                            'samesite' => 'Strict'
                        ]);
                    }

                    $updateLogStmt = $pdo->prepare("UPDATE `users` SET `last_login` = NOW() WHERE `id` = ?");
                    $updateLogStmt->execute([$user['id']]);

                    header('Location: index.php');
                    exit;
                } else {
                    $errorMessage = 'بيانات الاعتماد المدخلة غير صحيحة أو الحساب غير منشط.';
                    SecurityFilter::recordLoginAttempt();
                }

            } catch (Exception $e) {
                error_log("[Login Authentication Failure Pipeline]: " . $e->getMessage());
                $errorMessage = 'عذراً، حدث خطأ حرج في نظام المصادقة الداخلي، تم تسجيل الحدث.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:;">
    <title>بوابة الدخول الآمنة | البوابة الذهبية V2</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght=400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body class="login-page" style="background: var(--bg); font-family: 'Tajawal', sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0;">

    <div class="login-container" style="width: 100%; max-width: 420px; padding: 20px;">
        <div class="panel" style="padding: 32px; border-radius: var(--radius-lg); border: 1px solid var(--line); background: var(--panel); box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
            
            <div style="text-align: center; margin-bottom: 28px;">
                <div style="width: 56px; height: 56px; background: rgba(214,175,85,0.1); border: 1px solid rgba(214,175,85,0.2); border-radius: 16px; display: grid; place-items: center; margin: 0 auto 12px auto;">
                    <i class="fa-solid fa-shield-halved" style="color: var(--gold); font-size: 1.6rem;"></i>
                </div>
                <h2 style="margin: 0; color: var(--text); font-size: 1.4rem; font-weight: 800;">بوابة تسجيل الدخول</h2>
                <p class="muted" style="margin: 6px 0 0 0; font-size: 0.9rem;">نظام الإدارة المركزي للمنظومة الإستراتيجية V2</p>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div style="padding: 12px 16px; background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" autocomplete="off">
                <!-- البريد الإلكتروني -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text); font-size: 0.85rem; font-weight: 500;">البريد الإلكتروني المعتمد</label>
                    <div style="position: relative;">
                        <span style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--muted);"><i class="fa-regular fa-envelope"></i></span>
                        <input type="email" name="email" placeholder="name@golden-gateway.ma" style="width: 100%; padding: 12px 40px 12px 12px; background: var(--panel-2); border: 1px solid var(--line); border-radius: 10px; color: var(--text); font-family: inherit; box-sizing: border-box;" required>
                    </div>
                </div>

                <!-- كلمة المرور وميزة العين الناصعة للإظهار -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text); font-size: 0.85rem; font-weight: 500;">¼ كلمة المرور المشفرة</label>
                    <div style="position: relative;">
                        <span style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--muted);"><i class="fa-solid fa-lock"></i></span>
                        
                        <input type="password" id="passwordInput" name="password" placeholder="••••••••••••" style="width: 100%; padding: 12px 40px 12px 40px; background: var(--panel-2); border: 1px solid var(--line); border-radius: 10px; color: var(--text); font-family: inherit; box-sizing: border-box;" required>
                        
                        <!-- زر العين الناصعة المتمم للـ UX الفاخر متناسق يسار الحقل -->
                        <button type="button" id="togglePasswordBtn" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: var(--muted); cursor: pointer; padding: 0; font-size: 1rem;" title="إظهار/إخفاء كلمة المرور">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- موديول الخيارات التفاعلية الإضافية (تذكرني + نسيت كلمة المرور) بفلسفة Mobile-First متوازية -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; font-size: 0.85rem;">
                    <!-- تذكرني -->
                    <label style="display: flex; align-items: center; gap: 8px; color: var(--text); cursor: pointer; user-select: none;">
                        <input type="checkbox" name="remember_me" style="accent-color: var(--gold); width: 16px; height: 16px; cursor: pointer;">
                        <span>تذكرني في هذا الجهاز</span>
                    </label>
                    
                    <!-- نسيت كلمة المرور -->
                    <a href="forgot_password.php" style="color: var(--gold); text-decoration: none; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='#f59e0b'" onmouseout="this.style.color='var(--gold)'">
                        نسيت كلمة المرور؟
                    </a>
                </div>

                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="primary-btn" style="width: 100%; padding: 14px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px;">
                    <span>الدخول الآمن للنظام</span>
                    <i class="fa-solid fa-arrow-left"></i>
                </button>
            </form>

        </div>
        
        <p style="text-align: center; font-size: 0.8rem; color: var(--muted); margin-top: 16px;">&copy; 2026 البوابة الذهبية V2. جميع الحقوق محفوظة.</p>
    </div>

    <!-- ====================================================================
         3. موديول التحكم الحركي للواجهة الأمامية (Frontend Interaction Script)
         ==================================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const passwordInput = document.getElementById('passwordInput');
            const togglePasswordBtn = document.getElementById('togglePasswordBtn');

            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', () => {
                    // التبديل الديناميكي الحركي لنوع الحقل (Type Toggle UI Pattern)
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    
                    // تغيير شكل الأيقونة حياً تبعاً للوضعية الحالية
                    const icon = togglePasswordBtn.querySelector('i');
                    if (isPassword) {
                        icon.classList.remove('fa-regular', 'fa-eye');
                        icon.classList.add('fa-solid', 'fa-eye-slash');
                        togglePasswordBtn.style.color = "var(--gold)"; // إضاءة العين بالذهبي عند كشف الرمز
                    } else {
                        icon.classList.remove('fa-solid', 'fa-eye-slash');
                        icon.classList.add('fa-regular', 'fa-eye');
                        togglePasswordBtn.style.color = "var(--muted)";
                    }
                });
            }
        });
    </script>
</body>
</html>
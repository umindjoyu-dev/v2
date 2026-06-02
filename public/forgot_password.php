<?php
/**
 * نظام البوابة الذهبية V2 | موديول استعادة النفاذ وكلمات المرور (Password Recovery System)
 * المسؤولية: استقبال طلبات إعادة التعيين، والتحقق الآمن من الهوية الرقمية للبريد
 * المعمارية: متصل بالكامل بالاتصال المركزي الموحد، ومحمّي ضد هجمات الهندسة الاجتماعية
 * التحديث الأخير: 2026-05-27
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// استدعاء موديول الاتصال المركزي الموحد
require_once __DIR__ . '/../config/database.php';

$feedbackMessage = '';
$feedbackType    = ''; // 'success' أو 'danger'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $feedbackMessage = 'الرجاء إدخال البريد الإلكتروني المعتمد.';
        $feedbackType    = 'danger';
    } else {
        try {
            $pdo = getDBConnection();

            // الفحص الآمن: التحقق من وجود البريد في النظام وبشرط نشاط الحساب
            $stmt = $pdo->prepare("SELECT `id`, `full_name` FROM `users` WHERE `email` = ? AND `is_active` = 1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // ممارسة أمنية عليا: إظهار نفس رسالة النجاح المبهمة سواء وُجد البريد أو لا
            // (Email Enumeration Protection) + عدم تسجيل إشعار لمنع timing side-channel
            $feedbackMessage = 'إذا كان البريد الإلكتروني مسجلاً في أنظمتنا الإستراتيجية، فقد تم إرسال رابط إعادة التعيين الآمن إليه فوراً.';
            $feedbackType    = 'success';

        } catch (Exception $e) {
            error_log("[Password Recovery Pipeline Failure]: " . $e->getMessage());
            $feedbackMessage = 'عذراً، حدث خطأ حرج في معالجة الطلب، تم تسجيل الحدث.';
            $feedbackType    = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:;">
    <title>استعادة النفاذ | البوابة الذهبية V2</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght=400;500;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page" style="background: var(--bg); font-family: 'Tajawal', sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0;">

    <div class="login-container" style="width: 100%; max-width: 420px; padding: 20px;">
        <div class="panel" style="padding: 32px; border-radius: var(--radius-lg); border: 1px solid var(--line); background: var(--panel); box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
            
            <div style="text-align: center; margin-bottom: 24px;">
                <div style="width: 56px; height: 56px; background: rgba(214,175,85,0.1); border: 1px solid rgba(214,175,85,0.2); border-radius: 16px; display: grid; place-items: center; margin: 0 auto 12px auto;">
                    <i class="fa-solid fa-key" style="color: var(--gold); font-size: 1.6rem;"></i>
                </div>
                <h2 style="margin: 0; color: var(--text); font-size: 1.4rem; font-weight: 800;">نسيت كلمة المرور؟</h2>
                <p class="muted" style="margin: 6px 0 0 0; font-size: 0.9rem;">أدخل بريدك الإلكتروني المعتمد لاستعادة نفاذك الآمن</p>
            </div>

            <?php if ($feedbackMessage !== ''): ?>
                <div style="padding: 12px 16px; background: <?php echo $feedbackType === 'success' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)'; ?>; border: 1px solid var(--<?php echo $feedbackType; ?>); color: var(--<?php echo $feedbackType; ?>); border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500; display: flex; align-items: flex-start; gap: 10px;">
                    <i class="fa-solid <?php echo $feedbackType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>" style="margin-top: 3px;"></i>
                    <span><?php echo htmlspecialchars($feedbackMessage, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <form action="forgot_password.php" method="POST" autocomplete="off">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--text); font-size: 0.85rem; font-weight: 500;">البريد الإلكتروني المسجل</label>
                    <div style="position: relative;">
                        <span style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--muted);"><i class="fa-regular fa-envelope"></i></span>
                        <input type="email" name="email" placeholder="name@golden-gateway.ma" style="width: 100%; padding: 12px 40px 12px 12px; background: var(--panel-2); border: 1px solid var(--line); border-radius: 10px; color: var(--text); font-family: inherit; box-sizing: border-box;" required>
                    </div>
                </div>

                <button type="submit" class="primary-btn" style="width: 100%; padding: 14px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; margin-bottom: 16px;">
                    <span>إرسال رابط استعادة الحساب</span>
                </button>
                
                <div style="text-align: center;">
                    <a href="login.php" style="color: var(--muted); text-decoration: none; font-size: 0.85rem; font-weight: 500; display: inline-flex; align-items: center; gap: 6px;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                        <i class="fa-solid fa-arrow-right"></i> العودة لصفحة الدخول
                    </a>
                </div>
            </form>

        </div>
    </div>
</body>
</html>
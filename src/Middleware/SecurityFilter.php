<?php
/**
 * src/Middleware/SecurityFilter.php - جدار الأمان وحماية الجلسات
 * البوابة الذهبية V2
 */

declare(strict_types=1);

class SecurityFilter {

    private const SESSION_IDLE_TTL = 1800;

    /**
     * بدء وتأمين الجلسة مع كشف انتهاء المهلة (Idle Timeout)
     */
    public static function startSecureSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string)self::SESSION_IDLE_TTL);
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', '1');
            }
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        if (!empty($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > self::SESSION_IDLE_TTL) {
            $_SESSION = [];
            session_destroy();
            session_start();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $_SESSION['_last_activity'] = time();
    }

    /**
     * التحقق الصارم من الهوية والأدوار (Authentication & RBAC)
     */
    public static function enforceAuthentication(array $allowedRoles = []): void {
        self::startSecureSession();

        if (!isset($_SESSION['user_id']) || !isset($_SESSION['global_role'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'غير مصرح بالوصول. يرجى تسجيل الدخول.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!empty($allowedRoles) && !in_array($_SESSION['global_role'], $allowedRoles)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'صلاحيات حسابك الحالية لا تسمح بهذا الإجراء.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    /**
     * إعادة بناء الجلسة بعد تسجيل الدخول الناجح
     */
    public static function regenerateSession(): void {
        session_regenerate_id(true);
        $_SESSION['_last_activity'] = time();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * فحص معدل محاولات الدخول (Rate Limiting)
     */
    public static function checkLoginRateLimit(): bool {
        self::startSecureSession();
        $maxAttempts = 5;
        $lockoutMinutes = 15;
        $now = time();

        if (!isset($_SESSION['_login_attempts'])) {
            $_SESSION['_login_attempts'] = [];
        }

        $_SESSION['_login_attempts'] = array_filter($_SESSION['_login_attempts'], function(int $ts) use ($now) {
            return ($now - $ts) < ($lockoutMinutes * 60);
        });

        if (count($_SESSION['_login_attempts']) >= $maxAttempts) {
            return false;
        }
        return true;
    }

    public static function recordLoginAttempt(): void {
        self::startSecureSession();
        $_SESSION['_login_attempts'][] = time();
    }

    public static function clearLoginAttempts(): void {
        self::startSecureSession();
        $_SESSION['_login_attempts'] = [];
    }

    /**
     * التحقق من توكن الـ CSRF مع تجديده بعد النجاح
     */
    public static function verifyCsrf(bool $renew = true): void {
        self::startSecureSession();

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            $token = $headers['X-CSRF-TOKEN'] ?? $_POST['csrf_token'] ?? null;
        } else {
            $token = $_POST['csrf_token'] ?? null;
        }

        if (!$token || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'فشل التحقق من أمان الطلب (CSRF Invalid).'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($renew) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * تطهير النص من الأحرف الخطرة (للإدخال قبل التخزين)
     */
    public static function sanitizeInput(string $input): string {
        $input = trim($input);
        $input = strip_tags($input);
        return $input;
    }
}

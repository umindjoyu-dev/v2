<?php
/**
 * Golden Gate V2 - Task & Project Architecture Manager
 * Architecture: Optimized Tree Mapping, Anti-IDOR Secure Operations, Hybrid Subtask Progress Stats
 * Maintenance Note: Fully commented for future debugging, refactoring, and code audits.
 * Language Environment: English Code & Structural Layout / Explanations: Arabic
 */

declare(strict_types=1);

class TaskManager {
    /**
     * @var PDO $db يحتفظ بنسخة نشطة موحدة من اتصال قاعدة البيانات طوال دورة حياة الكائن.
     */
    private PDO $db;

    /**
     * باني الكلاس (Constructor)
     * يقوم بحقن وفرض وجود اتصال PDO صالح عند إنشاء كائن مدير المهام.
     * * @param PDO $database_connection مقبض الاتصال النشط الممرر من طبقة الإعدادات.
     */
    public function __construct(PDO $database_connection) {
        $this->db = $database_connection;
    }

    /**
     * محرك جلب شجرة البيانات (Eager Loading Engine)
     * يستدعي بيانات المشروع، والمهام الرئيسية، ويرسم المهام الفرعية في الذاكرة العشوائية
     * لمنع تكرار الاستعلامات داخل حلقة التكرار (يقضي تماماً على مشكلة الأداء N+1 Query Flaw).
     * * @param int $project_id المعرف الرقمي الفريد للمشروع المستهدف.
     * @return array مصفوفة متعددة الأبعاد تمثل شجرة النظام البيئي للمشروع بالكامل.
     */
    public function getProjectDashboardData(int $project_id): array {
        // الخطوة 1: تهيئة الهيكل البنائي الافتراضي لمصفوفة البيانات المعادلة
        $data = [
            'project' => null,
            'tasks' => []
        ];

        // الخطوة 2: جلب سجل المشروع الأساسي المفرد من قاعدة البيانات
        // تم إضافة 'LIMIT 1' لرفع كفاءة سرعة البحث في محرك قاعدة البيانات InnoDB
        $projectStmt = $this->db->prepare("SELECT * FROM `projects` WHERE `id` = ? LIMIT 1");
        $projectStmt->execute([$project_id]);
        $project = $projectStmt->fetch(PDO::FETCH_ASSOC);

        // حارس القطع السريع (Fail-Fast Guard): إذا كان المشروع غير موجود، أوقف التنفيذ فوراً وأعد مصفوفة فارغة
        if (!$project) {
            return [];
        }
        $data['project'] = $project; // ربط السجل الصالح بهيكل البيانات

        // الخطوة 3: استخراج المهام الرئيسية المرتبطة بالمشروع مع جلب بيانات اسم المستخدم المسؤول
        // يعتمد على JOIN مسطح ومباشر لتحسين سرعة القراءة في رحلة اتصال واحدة بالخادم
        $taskStmt = $this->db->prepare("
            SELECT t.*, u.full_name AS assigned_to 
            FROM `tasks` t
            JOIN `users` u ON t.user_id = u.id
            WHERE t.project_id = ?
            ORDER BY t.created_at DESC
        ");
        $taskStmt->execute([$project_id]);
        $tasks = $taskStmt->fetchAll(PDO::FETCH_ASSOC);

        // فحص الحدود: إذا كان المشروع مسجلاً ولكن لا يحتوي على أي مهام، تخطى محرك جلب المهام الفرعية بأمان
        if (empty($tasks)) {
            return $data; 
        }

        // الخطوة 4: إعادة فهرسة مصفوفة المهام بناءً على المعرفات الرقمية (IDs)
        // هذا البناء المؤقت يتيح ميزة الوصول المباشر السريع O(1) في الذاكرة لتوزيع المهام الفرعية لاحقاً
        $indexedTasks = [];
        foreach ($tasks as $task) {
            $task['subtasks'] = []; // تهيئة حاوية فارغة لاستقبال الكائنات الفرعية التابعة
            $indexedTasks[$task['id']] = $task; // الفهرسة برقم المعرف الفريد داخل جدول قاعدة البيانات
        }

        // الخطوة 5: استدعاء تجميعي لكافة المهام الفرعية المرتبطة عبر استعلام موحد وحظر الاستدعاء المتكرر
        $taskIds = array_keys($indexedTasks); // استخراج كافة معرفات المهام الرئيسية في مصفوفة خطية
        $placeholders = implode(',', array_fill(0, count($taskIds), '?')); // توليد علامات استفهام آمنة ومتوافقة مع الـ PDO
        
        // تنفيذ عملية قراءة جماعية للمهام الفرعية دفعة واحدة بدلاً من إطلاق استعلامات داخل حلقة تكرار PHP
        $subtaskSql = "SELECT * FROM `subtasks` WHERE `task_id` IN ($placeholders) ORDER BY `id` ASC";
        $subtaskStmt = $this->db->prepare($subtaskSql);
        $subtaskStmt->execute($taskIds); // ربط مصفوفة المعرفات تلقائياً داخل محرك PDO
        $allSubtasks = $subtaskStmt->fetchAll(PDO::FETCH_ASSOC);

        // الخطوة 6: التوزيع الديناميكي في الذاكرة العشوائية (In-Memory Mapping بكفاءة زمنية قدرها O(N))
        // المرور على كافة المهام الفرعية المحضرة وحقنها مباشرة داخل مصفوفة المهمة الأم المطابقة لها برمجياً
        foreach ($allSubtasks as $subtask) {
            $parentId = $subtask['task_id'];
            if (isset($indexedTasks[$parentId])) {
                $indexedTasks[$parentId]['subtasks'][] = $subtask; // إلحاق العنصر الابن بالعنصر الأب البنيوي
            }
        }

        // الخطوة 7: تفكيك الفهرسة الترابطية وإعادة البيانات إلى مصفوفة رقمية مرتبة ونظيفة للواجهات
        $data['tasks'] = array_values($indexedTasks);

        return $data; // إرجاع الشجرة الكاملة المجهزة بأعلى كفاءة أداء تشغيلية
    }

    /**
     * متحكم حقن وجدولة السجلات: إدخال المهام الرئيسية
     * يطهر البيانات المدخلة، ويفحص قوائم الأولويات، ثم يخزن المهمة التكتيكية الجديدة.
     * * @return bool يعيد true عند إتمام عملية الكتابة بنجاح، و false إذا كانت الحقول الحرجة فارغة.
     */
    public function createMainTask(int $project_id, int $user_id, string $title, string $description, string $priority, ?string $due_date): bool {
        // حارس التطهير النصي: إزالة الفراغات الخبيثة والعشوائية من أطراف النصوص
        $cleanTitle = trim($title);
        if (empty($cleanTitle)) {
            return false; // منع كتابة سجلات مشوهة أو فارغة تؤدي لتلف واجهات العرض الأمامية
        }

        // حارس القائمة البيضاء (Whitelist Guard): حظر القيم المتلاعب بها وفرض هويات محددة متوافقة مع الـ ENUM
        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $priority = 'medium'; // حالة التراجع الآمنة للاستقرار التشغيلي
        }

        // بناء استعلام الإدخال المجهز لمنع واعتراض ثغرات حقن قواعد البيانات SQL Injection
        $sql = "INSERT INTO `tasks` (`project_id`, `user_id`, `title`, `description`, `status`, `priority`, `due_date`) 
                VALUES (?, ?, ?, ?, 'pending', ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$project_id, $user_id, $cleanTitle, $description, $priority, $due_date]);
    }

    /**
     * متحكم حذف المهام التكتيكية المحمي (Secure Deletion Vector)
     * يتحقق من ملكية السجل للمستخدم الحالي لمنع ثغرات التلاعب بالروابط (Anti-IDOR) قبل مسح السجل.
     * * @return bool يعيد ناتج نجاح أو فشل معاملة الحذف نهائياً.
     */
    public function deleteMainTaskSecure(int $task_id, int $current_user_id): bool {
        // تنفيذ عملية حذف مشروطة بهوية المستخدم ومقيدة بـ LIMIT 1 كحماية قصوى للمحرك
        $sql = "DELETE FROM `tasks` WHERE `id` = ? AND `user_id` = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$task_id, $current_user_id]);
    }

    /**
     * متحكم إنتاج وتأسيس المهام الفرعية: مصنع الحقول الصغرى
     * يولد إجراءً بيانياً صغيراً مرتبطاً بكتلة عمل رئيسية في جدول المهام.
     * * @return bool يعيد true عند إدخال السجل بنجاح، و false في حال وجود خلل بالمعطيات.
     */
    public function createSubtask(int $task_id, string $title): bool {
        // فحص المدخلات البرمجية لضمان سلامة الروابط العلائقية
        $cleanTitle = trim($title);
        if (empty($cleanTitle) || $task_id <= 0) {
            return false;
        }

        // الاستعلام الأساسي: إجبار السجلات الفرعية الجديدة على أخذ الحالة (0) أي غير مكتملة عند التأسيس
        $sql = "INSERT INTO `subtasks` (`task_id`, `title`, `is_completed`) VALUES (?, ?, 0)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$task_id, $cleanTitle]);
    }

    /**
     * ناقل تعديل الحالة الهجين والمؤمن (Anti-IDOR Subtask Toggle & Progress Engine)
     * يعكس البت الرقمي لحالة المهمة الفرعية، يتحقق من صلاحية وصول المستخدم،
     * ويقيس ويحسب فورياً النسب الإحصائية الإجمالية للمهمة الأم لإرسالها تفاعلياً للواجهة الأمامية.
     * * @param int $subtask_id المعرف الرقمي للمهمة الفرعية المعنية بالتحديث.
     * @param int $current_user_id هوية المستخدم الحالية المأخوذة من الجلسة الآمنة لتأمين الفحص.
     * @return array|null يعيد مصفوفة بالبيانات الإحصائية المحدثة، أو null في حال حدوث تلاعب أو عدم العثور على السجل.
     */
    public function toggleSubtaskStatusSecure(int $subtask_id, int $current_user_id): ?array {
        // الخطوة 1: فحص التحقق الأمني وعزل الصلاحيات (IDOR Prevention Line)
        // نقوم بربط جدول المهام الفرعية بالمهام الرئيسية للتحقق قاطعاً من أن المهمة تابعة للمستخدم الحالي
        $checkSql = "SELECT s.`is_completed`, s.`task_id` 
                     FROM `subtasks` s
                     JOIN `tasks` t ON s.`task_id` = t.`id`
                     WHERE s.`id` = ? AND t.`user_id` = ? LIMIT 1";
        $checkStmt = $this->db->prepare($checkSql);
        $checkStmt->execute([$subtask_id, $current_user_id]);
        $subTask = $checkStmt->fetch(PDO::FETCH_ASSOC);

        // حارس الخصوصية: إذا لم يعثر على السجل أو تبين أن المهمة مملوكة لمستعمل آخر، اقطع الاتصال فوراً
        if (!$subTask) {
            return null;
        }

        // الخطوة 2: عكس الحالة الحالية برمجياً بشكل صارم وضمان سلامة القيمة الرقمية الناتجة
        $newStatus = ((int)$subTask['is_completed'] === 1) ? 0 : 1;
        $taskId = (int)$subTask['task_id'];

        // الخطوة 3: تحديث الصف المستهدف داخل قاعدة البيانات بشكل معزول ومحسن عبر LIMIT 1
        $updateStmt = $this->db->prepare("UPDATE `subtasks` SET `is_completed` = ? WHERE `id` = ? LIMIT 1");
        $updateStmt->execute([$newStatus, $subtask_id]);

        // الخطوة 4: محرك التحليل والعد التجميعي (Analytical Aggregation Engine)
        // حساب إجمالي عدد المهام الفرعية التابعة للمهمة الأم، وجمع السجلات المكتملة عبر شرط تجميعي آمن
        $calcStmt = $this->db->prepare("
            SELECT COUNT(*) as total, SUM(CASE WHEN `is_completed` = 1 THEN 1 ELSE 0 END) as completed
            FROM `subtasks` WHERE `task_id` = ?
        ");
        $calcStmt->execute([$taskId]);
        $stats = $calcStmt->fetch(PDO::FETCH_ASSOC);

        $total = (int)$stats['total'];
        $completed = (int)$stats['completed'];
        
        // حساب النسبة المئوية التقدمية الإجمالية الجديدة مع حظر القسمة على صفر برمجياً
        $newPercent = $total > 0 ? (int)(($completed / $total) * 100) : 0;

        // الخطوة 5: صياغة الحزمة الهجينة المحدثة وإعادتها لطبقة الـ API لإطعام واجهات الجافاسكريبت
        return [
            'task_id' => $taskId,
            'completed' => $completed,
            'total' => $total,
            'new_percent' => $newPercent,
            'is_completed' => $newStatus
        ];
    }
}
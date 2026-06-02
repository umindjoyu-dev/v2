-- ====================================================================
-- نظام البوابة الذهبية V2 | المخطط الهيكلي المطور والمحصن لقاعدة البيانات
-- المعمارية: ربط متتابع كامل، حقن الفهارس الذكية، ودعم موديول المهام التكتيكية
-- التحديث الأخير: 2026-05-29
-- ====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- إنشاء قاعدة البيانات وتأمين النطاق (تأكيدي)
--
CREATE DATABASE IF NOT EXISTS `golden_dashboard_v2` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `golden_dashboard_v2`;

-- --------------------------------------------------------

--
-- 1. الهيكل المؤسسي لجدول الاعضاء والمدراء `users`
--

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `project_phases`;
DROP TABLE IF EXISTS `project_members`;
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL COMMENT 'الاسم الكامل للمسؤول أو المطور',
  `email` varchar(191) NOT NULL COMMENT 'البريد الإلكتروني المستخدم كاسم عبور للمنظومة',
  `password_hash` varchar(255) NOT NULL COMMENT 'كلمة المرور المشفرة بخوارزمية BCRYPT القياسية لـ PHP',
  `remember_token` varchar(64) DEFAULT NULL COMMENT 'توكن تذكرني العشوائي (random_bytes) لمدة 15 يوماً',
  `global_role` enum('super_admin','member') NOT NULL DEFAULT 'member' COMMENT 'الصلاحية العامة في النظام',
  `avatar_url` varchar(255) DEFAULT NULL COMMENT 'مسار الصورة الشخصية للمخدم',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'حالة الحساب: 1 نشط، 0 محظور فوري من العبور',
  `last_login` datetime DEFAULT NULL COMMENT 'التوقيت اللحظي لآخر عملية دخول ناجحة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=3;

-- شحن بيانات الهوية الرقمية الصارمة للمستخدمين
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `global_role`, `avatar_url`, `is_active`, `last_login`, `created_at`) VALUES
-- ⚠️ تنبيه أمني: كلمات المرور الافتراضية أدناه معروفة (Rachid@2026, Simo@2026).
-- في الإنتاج، غيّر كلمات المرور فوراً أو استبدل هذه الهاشات بهاشات جديدة.
(1, 'رشيد بوكطيب', 'rachid@golden-gateway.ma', '$2y$10$Ovk0fG9CidFwLg2y/k6zUun6u6DqZ9N5j1uMiw/j9Ff82Wp1I8gW6', 'super_admin', 'assets/images/avatars/rachid.jpg', 1, NULL, '2026-05-26 23:54:19'),
(2, 'محمد العلمي', 'simohamed@golden-gateway.ma', '$2y$10$8CgDkFpZ2Y/6D5Z8/wD8veG8E9B9C7tF5A5vG4J6rY3hYwTq2Kk2W', 'member', 'assets/images/avatars/simo.jpg', 1, NULL, '2026-05-26 23:54:19');

-- --------------------------------------------------------

--
-- 2. الهيكل الهندسي لجدول المشاريع المركزية `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL COMMENT 'عنوان أو اسم المشروع البرمجي المستهدف',
  `client` varchar(255) NOT NULL COMMENT 'الجهة المستفيدة أو العميل المتوافق مع متطلبات السوق',
  `weight` decimal(3,1) NOT NULL DEFAULT 5.0 COMMENT 'الوزن النسبي وأهمية المشروع الإستراتيجية من 1 إلى 10',
  `progress_percentage` int(11) NOT NULL DEFAULT 0 COMMENT 'نسبة إنجاز المشروع الحالية (0 إلى 100)',
  `status` enum('planning','active','completed','on_hold') NOT NULL DEFAULT 'planning' COMMENT 'الحالة التشغيلية للمشروع',
  `creator_id` int(11) NOT NULL COMMENT 'المسؤول الذي قام بإنشاء المشروع في النظام',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `creator_id` (`creator_id`),
  KEY `idx_projects_status` (`status`) COMMENT 'فهرس تسريع فلترة المشاريع حسب حالتها الحالية'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=104;

-- شحن بيانات المشاريع الحية والمستهدفة
INSERT INTO `projects` (`id`, `title`, `client`, `weight`, `progress_percentage`, `status`, `creator_id`, `created_at`) VALUES
(101, 'البوابة الذهبية V2 - لوحة التحكم الإستراتيجية', 'مجموعة أوريوم للإدارة (Aureum Management)', 9.5, 45, 'active', 1, '2026-05-26 23:54:19'),
(102, 'منصة تواصل (Tawassol) - التواصل المدرسي الذكي', 'مؤسسة التربية المعاصرة بالمغرب', 8.0, 15, 'planning', 1, '2026-05-26 23:54:19'),
(103, 'محرك الهبوط الديناميكي (Sectionly Morocco)', 'وكالة مودا ماروك للتجارة الإلكترونية (Moda Maroc)', 7.2, 100, 'completed', 2, '2026-05-26 23:54:19');

-- --------------------------------------------------------

--
-- 3. الهيكل الرابط المتعدد لأعضاء الفريق `project_members`
--

CREATE TABLE `project_members` (
  `project_id` int(11) NOT NULL COMMENT 'المعرف الخاص بالمشروع المرتبط',
  `user_id` int(11) NOT NULL COMMENT 'المعرف الخاص بالمسؤول أو المطور المنضم',
  `project_role` enum('admin','developer','viewer') NOT NULL DEFAULT 'developer' COMMENT 'دور العضو داخل هذا المشروع المحدد',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'تاريخ ووقت إسناد المشروع للعضو لتسهيل التقارير الإدارية',
  PRIMARY KEY (`project_id`,`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `project_members` (`project_id`, `user_id`, `project_role`, `created_at`) VALUES
(101, 1, 'admin', '2026-05-26 23:54:19'),
(101, 2, 'developer', '2026-05-26 23:54:19'),
(102, 1, 'admin', '2026-05-26 23:54:19'),
(103, 2, 'admin', '2026-05-26 23:54:19');

-- --------------------------------------------------------

--
-- 4. الهيكل التفصيلي لمراحل تنفيذ المشاريع `project_phases`
--

CREATE TABLE `project_phases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL COMMENT 'المشروع الذي تتبع له هذه المرحلة',
  `phase_name` varchar(255) NOT NULL COMMENT 'اسم المرحلة الحالية المستلم من الواجهة',
  `status` enum('pending','active','completed') NOT NULL DEFAULT 'pending' COMMENT 'حالة سير العمل في المرحلة',
  `order_index` int(11) NOT NULL DEFAULT 1 COMMENT 'الترتيب الهيكلي للمرحلة في الشجرة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=4;

INSERT INTO `project_phases` (`id`, `project_id`, `phase_name`, `status`, `order_index`, `created_at`) VALUES
(1, 101, 'الهندسة المعمارية وإعادة الهيكلة والتأمين للـ Backend', 'active', 1, '2026-05-26 23:54:19'),
(2, 102, 'مرحلة التحليل وجمع متطلبات أولياء الأمور بالمغرب', 'pending', 1, '2026-05-26 23:54:19'),
(3, 103, 'الإطلاق التجاري النهائي وضبط الـ الـ WhatsApp API والـ COD', 'completed', 1, '2026-05-26 23:54:19');

-- --------------------------------------------------------

--
-- 5. الهيكل المطور والمستحدث لجدول المهام التكتيكية `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) DEFAULT NULL COMMENT 'المشروع البرمجي التابع له المهمة (اختياري)',
  `user_id` int(11) NOT NULL COMMENT 'المعرف الرقمي للمطور المسؤول عن التنفيذ حياً',
  `title` varchar(255) NOT NULL COMMENT 'عنوان المهمة التكتيكية الصارم المكتوب بالواجهة',
  `description` text DEFAULT NULL COMMENT 'شرح مقتضب لمحددات ومخرجات المهمة البرمجية',
  `status` enum('pending','in_progress','completed') NOT NULL DEFAULT 'pending' COMMENT 'الحالة الحركية للمهمة في لوحة التحكم',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_tasks_status` (`status`) COMMENT 'تسريع معالجة المهام حسب حالتها'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

-- حقن مهام تكتيكية أولية متوافقة لضمان عمل ملف tasks.php فوراً وبشكل مستقر
INSERT INTO `tasks` (`id`, `project_id`, `user_id`, `title`, `description`, `status`, `created_at`) VALUES
(1, 101, 1, 'تأمين موديول الاتصال المركزي بقاعدة البيانات بقواعد مطلقة', 'تعديل السكربتات الميدانية لتعمل بنظام ربط المسارات الصارم متوافقاً مع خادم XAMPP المحلي.', 'completed', '2026-05-28 10:15:00'),
(2, 101, 2, 'إصلاح وضبط العلاقات التتابعية وحقن الفهارس التكتيكية في السكيما', 'إعادة صياغة ملف الـ SQL وتفعيل حقول المهام لتفادي الأخطاء الصامتة في الواجهة.', 'in_progress', '2026-05-29 14:00:00');

-- --------------------------------------------------------

--
-- 6. الهيكل التشغيلي لجدول السجلات والتنبيهات الإدارية `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'المستهدف بالتنبيه الإداري',
  `title` varchar(255) NOT NULL COMMENT 'عنوان التنبيه الرئيسي المختصر',
  `message` text NOT NULL COMMENT 'تفاصيل وفحوى التنبيه التشغيلي',
  `action_url` varchar(255) DEFAULT 'index.php' COMMENT 'الرابط التوجيهي للحدث لتعزيز تجربة الاستخدام',
  `is_read` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'حالة القراءة: 0 غير مقروء، 1 تمت قراءته',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_notifications_read` (`is_read`) COMMENT 'تسريع جلب الإشعارات غير المقروءة في شريط الأدوات العلوية'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=3;

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `action_url`, `is_read`, `created_at`) VALUES
(1, 1, 'أرشفة أصول ميتة ناصعة', 'قام المطور بتطهير شجرة الملفات ونقل خمسة ملفات جافاسكريبت ميتة إلى مجلد الأرشيف بأمان وتحديث المخطط.', 'index.php', 0, '2026-05-26 23:54:19'),
(2, 1, 'تطهير وتحديث الهيكل الهندسي', 'تم إصلاح تعارض حقل حيوية الوقت في جدول الأعضاء وتوسيع حقول العميل بنجاح تام وفق متطلبات الـ Tech Lead.', 'index.php', 0, '2026-05-26 23:54:19');

-- --------------------------------------------------------

--
-- القيود والعلاقات الصارمة المحدثة (Foreign Keys Constraints with Cascade Optimization)
--

-- قيود جدول المشاريع `projects`
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- قيود جدول أعضاء المشاريع `project_members`
ALTER TABLE `project_members`
  ADD CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- قيود جدول مراحل المشاريع `project_phases`
ALTER TABLE `project_phases`
  ADD CONSTRAINT `project_phases_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- قيود جدول المهام التكتيكية `tasks` (تأمين الحماية المتبادلة)
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- قيود جدول التنبيهات الإدارية `notifications`
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- --------------------------------------------------------
-- 1. تحديث جدول المهام الرئيسي لإضافة الأولويات والتواريخ
-- --------------------------------------------------------
ALTER TABLE `tasks` 
  ADD COLUMN `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium' AFTER `status`,
  ADD COLUMN `due_date` DATE DEFAULT NULL AFTER `priority`;

-- --------------------------------------------------------
-- 2. إنشاء جدول المهام الفرعية (Subtasks) الجديد بالكامل
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subtasks` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `task_id` INT(11) NOT NULL COMMENT 'المهمة الرئيسية الأب',
  `title` VARCHAR(255) NOT NULL COMMENT 'عنوان المهمة الفرعية',
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'حالة الإنجاز: 0 قيد التنفيذ، 1 منتهية',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  CONSTRAINT `subtasks_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
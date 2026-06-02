-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 02 juin 2026 à 13:39
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `golden_dashboard_v2`
--

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'المستهدف بالتنبيه الإداري',
  `title` varchar(255) NOT NULL COMMENT 'عنوان التنبيه الرئيسي المختصر',
  `message` text NOT NULL COMMENT 'تفاصيل وفحوى التنبيه التشغيلي',
  `action_url` varchar(255) DEFAULT 'index.php' COMMENT 'الرابط التوجيهي للحدث لتعزيز تجربة الاستخدام',
  `is_read` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'حالة القراءة: 0 غير مقروء، 1 تمت قراءته',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `action_url`, `is_read`, `created_at`) VALUES
(1, 1, 'أرشفة أصول ميتة ناصعة', 'قام المطور بتطهير شجرة الملفات ونقل خمسة ملفات جافاسكريبت ميتة إلى مجلد الأرشيف بأمان وتحديث المخطط.', 'index.php', 0, '2026-05-26 23:54:19'),
(2, 1, 'تطهير وتحديث الهيكل الهندسي', 'تم إصلاح تعارض حقل حيوية الوقت في جدول الأعضاء وتوسيع حقول العميل بنجاح تام وفق متطلبات الـ Tech Lead.', 'index.php', 0, '2026-05-26 23:54:19'),
(3, 3, 'مرحباً بك في البوابة الذهبية V2', 'أهلاً بك يا ahmadi ضمن فريق العمل. لقد تم إنشاء حسابك بنجاح بصلاحية [member]. يرجى تهيئة ملفك الشخصي ومباشرة استكشاف المشاريع الحية.', 'index.php', 0, '2026-05-29 20:46:09'),
(4, 3, 'مشروع إستراتيجي جديد', 'قام المسؤول ahmadi بتثبيت المشروع: [ahmadipro1] المخصص لصالح لعميل: [perso].', 'index.php', 0, '2026-05-29 20:47:55'),
(5, 4, 'مشروع إستراتيجي جديد', 'قام المسؤول مدير النظام بتثبيت المشروع: [المشروع التجريبي المخصص] المخصص لصالح لعميل: [تجربة الاعداات والصلاحيات].', 'index.php', 0, '2026-05-30 16:32:09');

-- --------------------------------------------------------

--
-- Structure de la table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL COMMENT 'عنوان أو اسم المشروع البرمجي المستهدف',
  `client` varchar(255) NOT NULL COMMENT 'الجهة المستفيدة أو العميل المتوافق مع متطلبات السوق',
  `weight` decimal(3,1) NOT NULL DEFAULT 5.0 COMMENT 'الوزن النسبي وأهمية المشروع الإستراتيجية من 1 إلى 10',
  `progress_percentage` int(11) NOT NULL DEFAULT 0 COMMENT 'نسبة إنجاز المشروع الحالية (0 إلى 100)',
  `status` enum('planning','active','completed','on_hold') NOT NULL DEFAULT 'planning' COMMENT 'الحالة التشغيلية للمشروع',
  `creator_id` int(11) NOT NULL COMMENT 'المسؤول الذي قام بإنشاء المشروع في النظام',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `projects`
--

INSERT INTO `projects` (`id`, `title`, `client`, `weight`, `progress_percentage`, `status`, `creator_id`, `created_at`) VALUES
(101, 'البوابة الذهبية V2 - لوحة التحكم الإستراتيجية', 'مجموعة أوريوم للإدارة (Aureum Management)', 9.5, 45, 'active', 1, '2026-05-26 23:54:19'),
(102, 'منصة تواصل (Tawassol) - التواصل المدرسي الذكي', 'مؤسسة التربية المعاصرة بالمغرب', 8.0, 15, 'planning', 1, '2026-05-26 23:54:19'),
(103, 'محرك الهبوط الديناميكي (Sectionly Morocco)', 'وكالة مودا ماروك للتجارة الإلكترونية (Moda Maroc)', 7.2, 100, 'completed', 2, '2026-05-26 23:54:19'),
(104, 'ahmadipro1', 'perso', 5.0, 0, 'active', 3, '2026-05-29 20:47:55'),
(105, 'المشروع التجريبي المخصص', 'تجربة الاعداات والصلاحيات', 7.0, 20, 'active', 4, '2026-05-30 16:32:09');

-- --------------------------------------------------------

--
-- Structure de la table `project_members`
--

CREATE TABLE `project_members` (
  `project_id` int(11) NOT NULL COMMENT 'المعرف الخاص بالمشروع المرتبط',
  `user_id` int(11) NOT NULL COMMENT 'المعرف الخاص بالمسؤول أو المطور المنضم',
  `project_role` enum('admin','developer','viewer') NOT NULL DEFAULT 'developer' COMMENT 'دور العضو داخل هذا المشروع المحدد',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'تاريخ ووقت إسناد المشروع للعضو لتسهيل التقارير الإدارية'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `project_members`
--

INSERT INTO `project_members` (`project_id`, `user_id`, `project_role`, `created_at`) VALUES
(101, 1, 'admin', '2026-05-26 23:54:19'),
(101, 2, 'developer', '2026-05-26 23:54:19'),
(102, 1, 'admin', '2026-05-26 23:54:19'),
(103, 2, 'admin', '2026-05-26 23:54:19'),
(104, 3, 'admin', '2026-05-29 20:47:55'),
(105, 4, 'admin', '2026-05-30 16:32:09');

-- --------------------------------------------------------

--
-- Structure de la table `project_phases`
--

CREATE TABLE `project_phases` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL COMMENT 'المشروع الذي تتبع له هذه المرحلة',
  `phase_name` varchar(255) NOT NULL COMMENT 'اسم المرحلة الحالية المستلم من الواجهة',
  `status` enum('pending','active','completed') NOT NULL DEFAULT 'pending' COMMENT 'حالة سير العمل في المرحلة',
  `order_index` int(11) NOT NULL DEFAULT 1 COMMENT 'الترتيب الهيكلي للمرحلة في الشجرة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `project_phases`
--

INSERT INTO `project_phases` (`id`, `project_id`, `phase_name`, `status`, `order_index`, `created_at`) VALUES
(1, 101, 'الهندسة المعمارية وإعادة الهيكلة والتأمين للـ Backend', 'active', 1, '2026-05-26 23:54:19'),
(2, 102, 'مرحلة التحليل وجمع متطلبات أولياء الأمور بالمغرب', 'pending', 1, '2026-05-26 23:54:19'),
(3, 103, 'الإطلاق التجاري النهائي وضبط الـ الـ WhatsApp API والـ COD', 'completed', 1, '2026-05-26 23:54:19'),
(4, 104, 'المرحلة الأولى (تحليل والنماذج)', 'active', 1, '2026-05-29 20:47:55'),
(5, 105, 'المرحلة الثانية (هندسة وتصميم)', 'active', 1, '2026-05-30 16:32:09');

-- --------------------------------------------------------

--
-- Structure de la table `subtasks`
--

CREATE TABLE `subtasks` (
  `id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL COMMENT 'المهمة الرئيسية الأب',
  `title` varchar(255) NOT NULL COMMENT 'عنوان المهمة الفرعية',
  `is_completed` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'حالة الإنجاز: 0 قيد التنفيذ، 1 منتهية',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `subtasks`
--

INSERT INTO `subtasks` (`id`, `task_id`, `title`, `is_completed`, `created_at`) VALUES
(1, 10, 'Write optimized SQL script with foreign key constraints', 1, '2026-05-29 09:05:00'),
(2, 10, 'Create indexes on frequently queried status columns', 1, '2026-05-29 09:15:00'),
(3, 10, 'Run structural migration on XAMPP MariaDB server', 1, '2026-05-29 09:45:00'),
(4, 11, 'Design HTML Structure inside tasks.php workflow', 1, '2026-05-29 10:35:00'),
(5, 11, 'Write CSS CSS Grid layout optimized for 320px screens', 0, '2026-05-29 10:45:00'),
(6, 11, 'Inject FontAwesome operational status icons into cards', 0, '2026-05-29 10:50:00'),
(7, 12, 'Audit session_start parameters configuration', 0, '2026-05-29 11:05:00'),
(8, 12, 'Implement secure anti-CSRF token verification system', 0, '2026-05-29 11:10:00'),
(9, 13, 'Gather analytical functional requirements from Moroccan schools', 1, '2026-05-29 13:20:00'),
(10, 13, 'Normalize parent_student linkage table architecture', 1, '2026-05-29 13:35:00'),
(11, 15, 'Sanitize user dynamic inputs before string concatenation', 1, '2026-05-26 08:10:00'),
(12, 15, 'Construct URL-encoded dynamic messages matching WhatsApp API format', 1, '2026-05-26 08:40:00'),
(13, 15, 'Build frontend event listener triggering browser redirect', 1, '2026-05-26 09:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `project_id` int(11) DEFAULT NULL COMMENT 'المشروع البرمجي التابع له المهمة (اختياري)',
  `user_id` int(11) NOT NULL COMMENT 'المعرف الرقمي للمطور المسؤول عن التنفيذ حياً',
  `title` varchar(255) NOT NULL COMMENT 'عنوان المهمة التكتيكية الصارم المكتوب بالواجهة',
  `description` text DEFAULT NULL COMMENT 'شرح مقتضب لمحددات ومخرجات المهمة البرمجية',
  `status` enum('pending','in_progress','completed') NOT NULL DEFAULT 'pending' COMMENT 'الحالة الحركية للمهمة في لوحة التحكم',
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `tasks`
--

INSERT INTO `tasks` (`id`, `project_id`, `user_id`, `title`, `description`, `status`, `priority`, `due_date`, `created_at`) VALUES
(1, 101, 1, 'تأمين موديول الاتصال المركزي بقاعدة البيانات بقواعد مطلقة', 'تعديل السكربتات الميدانية لتعمل بنظام ربط المسارات الصارم متوافقاً مع خادم XAMPP المحلي.', 'completed', 'medium', NULL, '2026-05-28 10:15:00'),
(2, 101, 2, 'إصلاح وضبط العلاقات التتابعية وحقن الفهارس التكتيكية في السكيما', 'إعادة صياغة ملف الـ SQL وتفعيل حقول المهام لتفادي الأخطاء الصامتة في الواجهة.', 'in_progress', 'medium', NULL, '2026-05-29 14:00:00'),
(10, 101, 1, 'Refactor Database Routing & Schema Architecture', 'إعادة هندسة الاتصال المركزي وتأمين شجرة العلاقات التتابعية وحقن الفهارس الذكية لتحسين سرعة الاستعلامات.', 'completed', 'high', '2026-05-30', '2026-05-29 09:00:00'),
(11, 101, 2, 'Build Responsive Mobile-First Tasks Interface', 'تصميم وبناء واجهة كروت المهام التفاعلية المتجاوبة مع الأجهزة المحمولة وضبط قنوات الـ CSS Variables.', 'in_progress', 'medium', '2026-06-02', '2026-05-29 10:30:00'),
(12, 101, 1, 'Implement Token-Based Authentication & Session Lock', 'تأمين جلسات عبور المستخدمين عبر بروتوكول حماية متطور وتفعيل الـ HttpOnly Cookies الصارمة.', 'pending', 'high', '2026-06-05', '2026-05-29 11:00:00'),
(13, 102, 1, 'Database Schema Design for Student-Parent Mapping', 'إعداد جداول الربط المشترك بين حسابات أولياء الأمور والتلاميذ لضمان خصوصية تدفق البيانات.', 'completed', 'high', '2026-06-01', '2026-05-29 13:15:00'),
(14, 102, 2, 'SMS Gateway & Notification Engine Integration', 'ربط نظام الإشعارات مع موزع الرسائل المحلي بالمغرب لإرسال الغيابات والتقارير الآنية.', 'pending', 'medium', '2026-06-10', '2026-05-29 13:40:00'),
(15, 103, 2, 'WhatsApp API Direct Ordering Engine', 'تطوير ميكانيكية التحويل الفوري للطلبات من سلة المشتريات إلى رقم الواتساب الخاص بالدعم الفني مدمجاً ببيانات المنتج.', 'completed', 'high', '2026-05-28', '2026-05-26 08:00:00'),
(16, 101, 4, 'test taskk2', 'testing tasks02', 'in_progress', 'medium', NULL, '2026-05-30 12:18:00'),
(17, 105, 4, 'تجربة الاعدادات', 'تقويم أولي للاعدادات', 'pending', 'high', '2026-05-31', '2026-05-30 16:33:19'),
(18, 105, 4, 'تجربة الصلاحيات', 'دراسة موضوعية للصلاحيات وتجربتها', 'pending', 'medium', NULL, '2026-05-30 16:35:13'),
(19, 104, 4, 'testng task3', 'my testing task', 'pending', 'medium', NULL, '2026-06-01 07:07:04');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL COMMENT 'الاسم الكامل للمسؤول أو المطور',
  `email` varchar(191) NOT NULL COMMENT 'البريد الإلكتروني المستخدم كاسم عبور للمنظومة',
  `password_hash` varchar(255) NOT NULL COMMENT 'كلمة المرور المشفرة بخوارزمية BCRYPT القياسية لـ PHP',
  `remember_token` varchar(64) DEFAULT NULL COMMENT 'Remember Me token',
  `global_role` enum('super_admin','member') NOT NULL DEFAULT 'member' COMMENT 'الصلاحية العامة في النظام',
  `theme_preference` varchar(20) NOT NULL DEFAULT 'dark',
  `allow_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `avatar_url` varchar(255) DEFAULT NULL COMMENT 'مسار الصورة الشخصية للمخدم',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'حالة الحساب: 1 نشط، 0 محظور فوري من العبور',
  `last_login` datetime DEFAULT NULL COMMENT 'التوقيت اللحظي لآخر عملية دخول ناجحة',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `remember_token`, `global_role`, `theme_preference`, `allow_notifications`, `avatar_url`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'رشيد بوكطيب', 'rachid@golden-gateway.ma', '$2y$10$Ovk0fG9CidFwLg2y/k6zUun6u6DqZ9N5j1uMiw/j9Ff82Wp1I8gW6', NULL, 'super_admin', 'dark', 1, 'assets/images/avatars/rachid.jpg', 1, NULL, '2026-05-26 23:54:19'),
(2, 'محمد العلمي', 'simohamed@golden-gateway.ma', '$2y$10$8CgDkFpZ2Y/6D5Z8/wD8veG8E9B9C7tF5A5vG4J6rY3hYwTq2Kk2W', NULL, 'member', 'dark', 1, 'assets/images/avatars/simo.jpg', 1, NULL, '2026-05-26 23:54:19'),
(3, 'ahmadi', 'ahmedi@gmail.com', '$2y$10$7Ijl8JBQUbpIEPq9GMpX8.2tDScKdgR.T2O4zAVyhgtNvJUFu1wnC', NULL, 'member', 'dark', 1, NULL, 1, '2026-05-29 21:46:35', '2026-05-29 20:46:09'),
(4, 'مدير النظام', 'admin@goldengate.local', '$2y$12$7NHpzBsuTuHPTBu3XZ1WCeZmDVDUrunsrB8cTZh.zGlwOJjTJUuZa', '9d58e8c36a064fd86ddb92accfaeda4a10e2d52fb45aa800d72fe419bc00a80d', 'super_admin', 'dark', 1, NULL, 1, '2026-06-02 11:33:41', '2026-05-29 22:08:49');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_notifications_read` (`is_read`) COMMENT 'تسريع جلب الإشعارات غير المقروءة في شريط الأدوات العلوية';

--
-- Index pour la table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `creator_id` (`creator_id`),
  ADD KEY `idx_projects_status` (`status`) COMMENT 'فهرس تسريع فلترة المشاريع حسب حالتها الحالية';

--
-- Index pour la table `project_members`
--
ALTER TABLE `project_members`
  ADD PRIMARY KEY (`project_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `project_phases`
--
ALTER TABLE `project_phases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`);

--
-- Index pour la table `subtasks`
--
ALTER TABLE `subtasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_id` (`task_id`);

--
-- Index pour la table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_tasks_status` (`status`) COMMENT 'تسريع معالجة المهام حسب حالتها';

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- AUTO_INCREMENT pour la table `project_phases`
--
ALTER TABLE `project_phases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `subtasks`
--
ALTER TABLE `subtasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `project_members`
--
ALTER TABLE `project_members`
  ADD CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `project_phases`
--
ALTER TABLE `project_phases`
  ADD CONSTRAINT `project_phases_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `subtasks`
--
ALTER TABLE `subtasks`
  ADD CONSTRAINT `subtasks_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

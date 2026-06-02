# 🗺️ البوابة الذهبية V2 | خريطة الطريق المعمارية الحية
**Golden Gate V2 - Security Operations & Project Management Platform**
*آخر تحديث: 2026-05-30 | المصادقة: Staff Software Engineer / Tech Lead*

---

## [TECH_STACK]

| الطبقة | التقنية | ملاحظات |
|--------|---------|---------|
| **Backend** | PHP 8.x OOP, `declare(strict_types=1)` | نمط Singleton للـ DB |
| **Database** | MySQL / MariaDB via PDO | `utf8mb4_unicode_ci` |
| **Auth** | Session-based + Remember Me Cookie + CSRF Tokens + Rate Limiting | `bin2hex(random_bytes(32))` |
| **Frontend** | Vanilla JS (ES Modules) | No framework, Fetch API |
| **Styling** | CSS Variables + Modular CSS | 7 ملفات أنماط مجزأة |
| **Icons** | Font Awesome 6.5.2 | CDN |
| **Font** | Tajawal (Google Fonts) | Arabic-optimized |
| **Server** | XAMPP / Apache | Local dev environment |

---

## [SYSTEM_FLOW]

```
┌─────────────┐     ┌──────────────────┐     ┌─────────────────┐
│   Browser    │────>│  public/*.php    │────>│  config/        │
│  (HTML/JS)   │     │  (Views + Logic) │     │  database.php   │
└──────┬───────┘     └────────┬─────────┘     │  (PDO Singleton)│
       │                      │               └────────┬────────┘
       │  Fetch API           │                        │
       │  X-CSRF-TOKEN header │                        ▼
       │                      │               ┌─────────────────┐
       ▼                      ▼               │   MySQL DB      │
┌──────────────┐     ┌─────────────────┐      │ golden_         │
│ public/api/  │────>│ src/Middleware/  │─────>│ dashboard_v2    │
│ *.php        │     │ SecurityFilter   │      └─────────────────┘
│ (JSON APIs)  │     │ (Auth + CSRF)   │
└──────────────┘     └─────────────────┘
       │                      ▲
       │                      │
       ▼                      │
┌──────────────┐              │
│ public/      │──────────────┘
│ assets/js/   │  SecureAPI.request()
│ (ES Modules) │
└──────────────┘

المصادقة (Authentication Flow):
  login.php ──> CSRF Token Verification (hash_equals)
       │          + Rate Limiting (5 attempts / 15 min lockout)
       ├──> فشل CSRF: رسالة "انتهت صلاحية الجلسة"
       ├──> تجاوز المحاولات: رسالة "تجاوز الحد المسموح"
       │
       ├──> نجاح bcrypt: SecurityFilter::regenerateSession()
       │         clearLoginAttempts() + تحديث last_login
       │         └──> توجيه إلى index.php
       │
       ├──> تذكرني: random_bytes(32) في cookie لمدة 15 يوم
       │            └──> توكن مخزن في `users.remember_token`
       │
       └──> logout.php: إبطال remember_token في DB + حذف الكوكي
                + تدمير الجلسة بالكامل

حماية الـ Session:
  كل الصفحات -> SecurityFilter::startSecureSession()
       ├──> Idle Timeout 1800s (تدمير الجلسة تلقائياً)
       ├──> CSRF Token Auto-init عند بدء الجلسة
       └──> Cookie: httponly + use_only_cookies + secure (HTTPS)

حماية الـ API:
  كل طلب POST -> header X-CSRF-TOKEN -> hash_equals(token, session)
  CSRF Token يتجدد بعد كل استخدام
  كل نقطة API -> SecurityFilter::enforceAuthentication() + verifyCsrf()
  super_admin فقط -> إدارة المستخدمين (add/update_user.php)
```

---

## [ARCHITECTURE]

```
📁 البوابة الذهبية V2
│
├── 📄 .env                          # إعدادات DB (host, name, user, pass)
├── 📄 .htaccess                     # (مفقود - يجب إنشاؤه لحماية الملفات الحساسة)
├── 📄 PROJECT_MAP.md                # هذه الخريطة
├── 📄 SECURITY_REVIEW.md            # تقرير المراجعة الأمنية
│
├── 📁 config/
│   └── 📄 database.php              # PDO Singleton + Error Logging + Timezone
│
├── 📁 database/
│   └── 📄 golden_dashboard_v2.sql   # Schema + Seed Data + Foreign Keys
│
├── 📁 src/
│   ├── 📁 Middleware/
│   │   └── 📄 SecurityFilter.php    # startSecureSession(), enforceAuthentication(), verifyCsrf()
│   └── 📁 Helpers/
│       └── 📄 Response.php          # json() - ردود موحدة
│
├── 📁 public/                       # 🌐 Document Root (Web Accessible)
│   ├── 📄 .htaccess                 # حماية الملفات الحساسة (env, sql, log, config, src)
│   │
│   │   ├── 🖥️ PAGES (Views + Logic)
│   │   ├── 📄 index.php             # الرئيسية - Dashboard مع KPI
│   │   ├── 📄 login.php             # بوابة تسجيل الدخول + تذكرني
│   │   ├── 📄 logout.php            # تدمير الجلسة + الكوكيز
│   │   ├── 📄 forgot_password.php   # استعادة كلمة المرور
│   │   ├── 📄 header.php            # القالب العلوي - Session Check + CSRF Token
│   │   ├── 📄 sidebar.php           # الشريط الجانبي - RBAC Links
│   │   ├── 📄 profile.php           # الملف الشخصي (SecurityFilter + مسار config صحيح)
│   │   ├── 📄 tasks.php             # إدارة المهام + checklist (مُصلَح endforeach)
│   │   ├── 📄 projects.php          # عرض المشاريع
│   │   ├── 📄 admin_users.php       # (super_admin) إدارة المستخدمين (SecurityFilter)
│   │   ├── 📄 setup.html            # واجهة التثبيت الأولي
│   │
│   │   ├── 📁 api/                  # 🔌 RESTful JSON APIs
│   │   │   ├── 📄 dashboard.php     # GET - بيانات لوحة التحكم (RBAC filtered)
│   │   │   ├── 📄 add_project.php   # POST - إنشاء مشروع (SecurityFilter)
│   │   │   ├── 📄 update_project.php# POST - تعديل مشروع (RBAC: super_admin/creator)
│   │   │   ├── 📄 delete_project.php# POST - حذف مشروع (CASCADE + RBAC)
│   │   │   ├── 📄 delete_phase.php # POST - حذف مرحلة مشروع (RBAC: super_admin/creator)
│   │   │   ├── 📄 add_task.php      # POST - إنشاء مهمة + subtasks (SecurityFilter)
│   │   │   ├── 📄 toggle_subtask.php# POST - تبديل حالة subtask (SecurityFilter)
│   │   │   ├── 📄 update_profile.php# POST - تحديث الملف الشخصي (SecurityFilter)
│   │   │   ├── 📄 add_user.php      # POST - (super_admin) إنشاء مستخدم
│   │   │   ├── 📄 update_user.php   # POST - (super_admin) تعديل مستخدم
│   │   │   ├── 📄 setup_api.php     # POST - تثبيت النظام الأولي
│   │   │   └── 📄 TaskManager.php   # class - إدارة المهام (OOP)
│   │   │
│   │   └── 📁 assets/
│   │       ├── 📁 css/
│   │       │   ├── 📄 base.css      # Variables + Global Reset
│   │       │   ├── 📄 layout.css    # Shell + Sidebar + Topbar
│   │       │   ├── 📄 components.css# Cards + Grids + Badges
│   │       │   ├── 📄 modal.css     # Modal Overlay + Animations
│   │       │   ├── 📄 toast.css     # Toast Notifications
│   │       │   ├── 📄 responsive.css# Mobile-First Breakpoints
│   │       │   └── 📄 style.css     # @import جامع لكل الملفات
│   │       │
│   │       └── 📁 js/
│   │           ├── 📄 app.js                # DashboardApp class (Maestro)
│   │           ├── 📁 core/
│   │           │   └── 📄 api.js             # SecureAPI - Fetch + CSRF (refactored)
│   │           └── 📁 components/
│   │               ├── 📄 summary.js         # SummaryComponent - KPI (class only)
│   │               ├── 📄 modal.js           # ModalComponent - Add Project (class only)
│   │               └── 📄 setup.js           # Setup form handler
│   │
│   └── 📁 .archive/                  # 📦 ملفات مؤرشفة
│       ├── 📄 TechLead.php           # مسبار تصحيح - منقول من public/
│       └── 📁 unused/
│           ├── 📄 api.js             # إصدار قديم من ApiService
│           ├── 📄 state.js           # AppState store (مهجور)
│           ├── 📄 projects.js        # ProjectsComponent (مهجور)
│           └── 📄 summary.js         # SummaryComponent (إصدار قديم)
│
└── 📁 logs/
    └── 📄 php_errors.log            # سجل الأخطاء المركزي
```

---

## [ORPHANS & PENDING]

### ✅ تم حلها (Resolved)
| الملف | الإجراء |
|-------|---------|
| `public/index copy.php` | 🗑️ حذف |
| `public/sidebar copy.php` | 🗑️ حذف |
| `public/TechLead.php` | 📦 نُقل إلى `.archive/` |
| `tasks.php:284` | 🔧 تم تصحيح `endphp` → `endforeach` |
| `api/update_profile.php` | 🔧 تم تصحيح `password` → `password_hash` (×2) |
| `api/add_project.php` | 🔧 تم استبدال PDO hardcoded بـ `getDBConnection()` |
| `assets/js/core/api.js` | 🔧 تم إزالة التعريف المكرر (const/class) |
| `assets/js/components/setup.js:34` | 🔧 تم تصحيح `/login.html` → `/login.php` |
| إفشاء `$e->getMessage()` | 🔧 تم استبداله بـ `error_log()` ورسالة عامة |
| MD5 + base64 في "تذكرني" | 🔧 تم استبداله بـ `random_bytes(32)` + جدول `remember_token` |
| Session Timeout / Idle Timeout | 🛡️ تمت إضافته إلى `SecurityFilter.php` (1800s) |
| CSRF Token لا يتجدد | 🛡️ تمت إضافة التجديد بعد كل استخدام في `SecurityFilter.php` |
| لا Middleware موحد | 🛡️ تم إنشاء `SecurityFilter.php` يستخدم في 6 نقاط API |
| `api/dashboard.php` | 🔧 إضافة `$pdo = getDBConnection()` — كان `$pdo` غير معرّف يسبب Crash |
| `api/update_project.php` | 📦 **ملف جديد** — POST endpoint لتعديل المشاريع مع RBAC + CSRF |
| `api/delete_project.php` | 📦 **ملف جديد** — POST endpoint لحذف المشاريع مع CASCADE transaction |
| `system_logs.php:21` | 🔧 تصحيح مفتاح RBAC من `$_SESSION['role']` ← `$_SESSION['global_role']` |
| `settings.php:33` | 🔧 استبدال `!==` بـ `hash_equals()` لمقارنة CSRF + تجديد التوكن بعد النجاح |
| `settings.php:63` | 🔧 تصحيح مفتاح الجلسة من `user_name` ← `full_name` |
| `assets/js/app.js:24` | 🔧 تصحيح الخاصية من `data.user.full_name` ← `data.user.name` |
| `assets/css/base.css:68-69` | 🔧 تصحيح Spin Animation من `30deg` ← `360deg` |
| `project_dashboard.php` | 🔧 إضافة فحص RBAC (`$canManageProject`) لإخفاء أزرار Edit/Delete عن غير المخوّلين |
| `project_dashboard.php` | 🔧 تحويل Delete إلى Fetch POST (بدلاً من GET navigation) لإزالة CSRF من URL |
| `api/delete_phase.php` | 📦 **ملف جديد** — POST endpoint لحذف مراحل المشروع مع RBAC (كان مفقوداً بالكامل) |
| `api/delete_task.php` | 🔧 إضافة دعم POST + CSRF Header مع إبقاء GET للتوافق العكسي مع `tasks.php` |
| `project_dashboard.php` | 🔧 تحويل `handlePhaseAction`/`handleTaskAction` delete إلى Fetch POST (`handlePhaseDelete`/`handleTaskDelete`) + إزالة CSRF من URLs |

### 🟢 جميع مشاكل SECURITY_REVIEW.md أُصلحت (25/25)
✅详见 `SECURITY_REVIEW.md` للتفاصيل الكاملة.

### 🟠 ميزات غير مكتملة / مستقبلية
| الميزة | الملف المستهدف | الحالة |
|--------|---------------|--------|
| نظام التقارير المتقدمة | `reports.php` | 🟤 مخطط (مذكور في sidebar) |
| أتمتة الوثائق والعقود | `documents.php` | 🟤 مخطط (مذكور في sidebar) |
| أرشيف الإشعارات | `notifications_archive.php` | 🟤 مخطط (مذكور في sidebar) |
| الإعدادات العامة V2 | `settings.php` | 🟤 مخطط (super_admin فقط) |
| سجلات الخادم الحية | `system_logs.php` | 🟤 مخطط (super_admin فقط) |

### 🟢 جميع ثغرات SECURITY_REVIEW.md أُصلحت (23/23)
✅详见 `SECURITY_REVIEW.md` للحصول على القائمة الكاملة.

### 🟡 تحسينات مستقبلية
| الميزة | المستوى |
|--------|---------|
| فصل PHP Logic عن HTML (اعتماد MVC) | 🟡 Low |
| تدقيق صلاحيات member عند إنشاء مشروع | 🟡 Low |
| لا 2FA / MFA | 🟡 Low |
| تغيير كلمات المرور الافتراضية في الإنتاج | 🟡 Low |

---

## [DATA_MODEL]

```
users (1)───< project_members >───(1) projects
users (1)───< notifications
projects (1)───< project_phases
projects (1)───< tasks (ON DELETE SET NULL)
tasks (1)───< sub_tasks (or sub_tasks)
users (1)───< tasks (assigned_to/user_id)
```

### الجداول الأساسية:
| الجدول | الغرض | المفاتيح الخارجية |
|--------|-------|--------------------|
| `users` | هوية المستخدمين (id, full_name, email, password_hash, global_role, is_active) | — |
| `projects` | المشاريع (title, client, weight, progress_percentage, status, creator_id) | `creator_id` → `users.id` CASCADE |
| `project_members` | ربط الأعضاء بالمشاريع (project_id, user_id, project_role) | `project_id` → `projects.id` CASCADE, `user_id` → `users.id` CASCADE |
| `project_phases` | مراحل المشاريع (project_id, phase_name, status, order_index) | `project_id` → `projects.id` CASCADE |
| `tasks` | المهام (project_id, user_id/assigned_to, title, description, status, priority, due_date) | `project_id` → `projects.id` SET NULL, `user_id` → `users.id` CASCADE |
| `subtasks` / `sub_tasks` | المهام الفرعية (task_id, title, is_completed) | `task_id` → `tasks.id` CASCADE |
| `notifications` | الإشعارات (user_id, title, message, action_url, is_read) | `user_id` → `users.id` CASCADE |

---

##  [SECURITY_LAYER]

```
Session:
  ✅ session.cookie_httponly = 1
  ✅ session.use_only_cookies = 1
  ✅ session_regenerate_id() after login
  ✅ Idle Timeout 1800s (في SecurityFilter::startSecureSession)
  ✅ CSRF Token يتجدد بعد كل استخدام (في SecurityFilter::verifyCsrf)

CSRF:
  ✅ Token in <meta name="csrf-token">
  ✅ X-CSRF-TOKEN header via Fetch API
  ✅ hash_equals() comparison
  ✅ Token يتجدد بعد كل استخدام

Auth:
  ✅ bcrypt password hashing (cost 10-12)
  ✅ Prepared Statements everywhere (SQLi protection)
  ✅ htmlspecialchars() on all output (XSS protection)
  ✅ SanitizeInput helper (SecurityFilter::sanitizeInput)
  ✅ Random bytes for remember_me token (bin2hex(random_bytes(32)))
  ✅ Login Rate Limiting (5 attempts / 15 min lockout, session-based)
  ✅ .htaccess in public/ protects .env, config/, src/, database/, logs/, .archive/
  ❌ لا 2FA / MFA

RBAC:
  ✅ super_admin vs member roles
  ✅ project_members table for per-project access
  ✅ middleware موحد (SecurityFilter) في 9 نقاط API (+ update_project, delete_project, delete_phase)
  ✅ فحص creator_id + super_admin في update_project.php و delete_project.php و delete_phase.php
  ✅ فحص creator_id + super_admin في project_dashboard.php لعرض أزرار التحكم
```

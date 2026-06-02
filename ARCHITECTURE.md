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
│   │   │
│   │   ├── 📁 api/                  # 🔌 RESTful JSON APIs
│   │   │   ├── 📄 dashboard.php     # GET - بيانات لوحة التحكم (RBAC filtered)
│   │   │   ├── 📄 add_project.php   # POST - إنشاء مشروع (SecurityFilter)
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

---

# Project Architecture

## Overview
This project is a PHP-based task/project management application with a simple MVC-like structure. It serves a web UI from the `public/` folder, exposes API endpoints under `public/api/`, and contains reusable backend code in `src/`.

## High-level components
- public/: Frontend PHP pages and the single-page entry points.
- public/api/: REST-like API endpoints used by the frontend JavaScript and external clients.
- assets/: Static files (CSS, JS, images) used by the frontend.
- src/: PHP classes and helpers (business logic, response helpers, middleware).
- config/: Configuration files (database, environment-specific settings).
- database/: DB dumps and schema resources.
- logs/: Runtime logs for debugging and auditing.

## Directory layout (important files)
- `public/index.php` — main entry page.
- `public/login.php`, `public/logout.php`, `public/profile.php` — user flows.
- `public/api/*.php` — endpoints (add_task.php, add_project.php, dashboard.php, etc.).
- `src/Helpers/Response.php` — standardized API response handling.
- `src/Middleware/SecurityFilter.php` — request filtering and auth checks.
- `config/database.php` — DB connection settings.

## Data flow
1. Browser requests pages from `public/` or calls `public/api/*` via AJAX.
2. API scripts validate input, apply `SecurityFilter` middleware, and call helper classes in `src/` for business logic.
3. Helpers interact with the database using queries defined in app code.
4. Responses are returned as JSON (API) or rendered HTML (page requests).

## Authentication & Security
- Session-based authentication is handled in `public/` pages and enforced in API calls via `SecurityFilter`.
- Protect endpoints by verifying session tokens and sanitizing inputs before DB access.
- Log suspicious activity to `logs/`.

## Frontend
- Frontend assets live under `public/assets/` and include CSS and modular JS in `assets/js/`.
- API calls are made from `assets/js/core/api.js` and page-specific components in `assets/js/components/`.

## Deployment & Local setup
- Requires PHP + Apache (XAMPP suggested) and MySQL.
- Import `database/golden_dashboard_v2.sql` into MySQL.
- Configure DB credentials in `config/database.php`.
- Serve the project from the webroot pointing at `public/` (or configure Apache virtual host to `c:/xampp/htdocs/v2/public`).

## Extending the project
- Add business logic to `src/` and expose new endpoints under `public/api/`.
- Keep presentation in `public/` and assets in `public/assets/`.
- Add unit or integration tests (not present by default) to a new `tests/` folder.

## Notes and conventions
- Keep raw SQL queries centralized where possible and avoid inline HTML generation inside API endpoints.
- Use `src/Helpers/Response.php` for consistent API output format.

---
Created: 2026-06-01

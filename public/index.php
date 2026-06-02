<!-- استدعاء الترويسة العلوية وبداية المستند وقواعد الأمان -->
<?php require_once __DIR__ . '/header.php'; ?>

<!-- غلاف الهيكل العام للمنظومة (Application Shell Pattern) -->
<div class="page-shell">
    
    <!-- استدعاء واجهة الشريط الجانبي الفاخرة (Sidebar Navigation Component) -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- ====================================================================
         منطقة المحتوى المركزي (Main Dashboard Workstation Space)
         ==================================================================== -->
    <main class="content-shell">
        
        <!-- الترويسة العلوية وأزرار الأحداث (Topbar Action Bar) -->
        <header class="topbar">
            <div>
                <p class="eyebrow">المؤشرات الإستراتيجية العامة</p>
                <h1 style="margin: 4px 0 0 0; color: var(--text);">لوحة القيادة والتنفيذ</h1>
            </div>
            <div class="topbar-actions">
                <button id="openAddProjectBtn" class="primary-btn">
                    <i class="fa-solid fa-plus" style="margin-left: 6px;"></i> إضافة مشروع جديد
                </button>
            </div>
        </header>

        <!-- رسالة التنبيه في حال حدوث خطأ في ميكانيكية قاعدة البيانات -->
        <?php if (isset($dbError)): ?>
            <div style="padding: 15px; background: rgba(239,68,68,0.1); border: 1px solid var(--danger); color: var(--danger); border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
                <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $dbError; ?>
            </div>
        <?php endif; ?>

        <!-- لوحة الترحيب الإستراتيجية العامة (Hero Welcome Board) -->
        <section class="panel hero-card" style="margin-bottom: 24px;">
            <div class="hero-copy">
                <h2 style="margin:0 0 6px 0; color:var(--gold);">مرحباً بك مجدداً في الجيل الثاني</h2>
                <p class="muted" style="margin:0;">تم ربط طبقة الجلسات وتأمين الـ Hashes وتوحيد ملف الاتصال بنجاح. كافة المؤشرات أدناه مستدعاة حياً وبشكل ديناميكي وآمن.</p>
            </div>
            <div class="hero-stats">
                <div style="background: var(--gold-soft); border: 1px solid rgba(214,175,85,0.2); border-radius: var(--radius-sm); padding: 12px; min-width: 140px; text-align: center;">
                    <small class="muted" style="display:block;">متوسط الإنجاز العام</small>
                    <strong style="font-size: 1.5rem; color: var(--gold);"><?php echo $completionRate; ?>%</strong>
                </div>
            </div>
        </section>

        <!-- شبكة المؤشرات الرقمية التفاعلية الحية (Dynamic KPI Counters Grid) -->
        <section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 28px;">
            <div class="panel" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
                <div style="width:48px; height:48px; background:rgba(96,165,250,0.1); color:var(--info); border-radius:12px; display:grid; place-items:center; font-size:1.4rem;"><i class="fa-solid fa-box-archive"></i></div>
                <div>
                    <small class="muted">إجمالي المشاريع</small>
                    <h2 style="margin:4px 0 0 0; color:var(--text); font-size:1.8rem;"><?php echo $totalProjects; ?></h2>
                </div>
            </div>
            <div class="panel" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
                <div style="width:48px; height:48px; background:rgba(245,158,11,0.1); color:var(--warning); border-radius:12px; display:grid; place-items:center; font-size:1.4rem;"><i class="fa-solid fa-spinner"></i></div>
                <div>
                    <small class="muted">قيد التنفيذ والنشاط</small>
                    <h2 style="margin:4px 0 0 0; color:var(--text); font-size:1.8rem;"><?php echo $activeProjects; ?></h2>
                </div>
            </div>
            <div class="panel" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
                <div style="width:48px; height:48px; background:rgba(52,211,153,0.1); color:var(--success); border-radius:12px; display:grid; place-items:center; font-size:1.4rem;"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <small class="muted">المشاريع المكتملة</small>
                    <h2 style="margin:4px 0 0 0; color:var(--text); font-size:1.8rem;"><?php echo $completedProjects; ?></h2>
                </div>
            </div>
        </section>

        <!-- التوزيع ثنائي الأبعاد لعرض البيانات الحية (Asymmetric Two-Column Layout) -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
            
            <!-- العمود الأيمن العريض: شجرة المشاريع المحدثة بنظام الكروت الذكية (Mobile-First Cards Structure) -->
            <div class="panel" style="padding: 24px;">
                <h3 style="margin:0 0 20px 0; color:var(--text); border-bottom: 1px solid var(--line); padding-bottom: 12px;">
                    <i class="fa-solid fa-list-check" style="color:var(--gold); margin-left:8px;"></i> المشاريع الإستراتيجية الحية
                </h3>
                
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php if (empty($projectsList)): ?>
                        <p style="color: var(--muted); text-align: center; padding: 20px;">لا توجد مشاريع مسندة إليك حالياً في قاعدة البيانات.</p>
                    <?php else: ?>
                        <?php foreach ($projectsList as $project): ?>
                            <!-- كروت المشاريع فائقة التجاوب والمبنية طبقاً للقواعد الصارمة -->
                            <div style="background: var(--panel-2); border: 1px solid var(--line); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div>
                                        <h4 style="margin: 0 0 4px 0; color: var(--text); font-size: 1.1rem;"><?php echo htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                        <small style="color: var(--gold); font-weight: 500;">
                                            <i class="fa-solid fa-building" style="margin-left: 4px;"></i> العميل: <?php echo htmlspecialchars($project['client'], ENT_QUOTES, 'UTF-8'); ?>
                                        </small>
                                    </div>
                                    <span class="badge" style="background: rgba(214,175,85,0.1); color: var(--gold); padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; border: 1px solid rgba(214,175,85,0.2);">
                                        الوزن النسبي: <?php echo $project['weight']; ?>
                                    </span>
                                </div>
                                
                                <!-- تفاصيل المرحلة والوضعية البرمجية الحالية المسحوبة حياً من جدول المراحل المعتمد -->
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; color: var(--muted); background: rgba(0,0,0,0.1); padding: 8px 12px; border-radius: 8px;">
                                    <span><i class="fa-solid fa-bars-progress" style="margin-left: 6px;"></i> المرحلة النشطة: <strong style="color: var(--text);"><?php echo htmlspecialchars($project['phase_name'] ?? 'مرحلة التجهيز المبدئي', ENT_QUOTES, 'UTF-8'); ?></strong></span>
                                    <span>الحالة: <strong style="text-transform: capitalize;"><?php echo htmlspecialchars($project['status'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                                </div>

                                <!-- شريط نسبة التقدم البرمجي الميداني التفاعلي المتجاوب -->
                                <div>
                                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 4px;">
                                        <span class="muted">مستوى التنفيذ الميداني</span>
                                        <strong style="color: var(--success);"><?php echo $project['progress_percentage']; ?>%</strong>
                                    </div>
                                    <div style="width: 100%; height: 6px; background: var(--line); border-radius: 4px; overflow: hidden;">
                                        <div style="width: <?php echo $project['progress_percentage']; ?>%; height: 100%; background: linear-gradient(90deg, var(--gold), #10b981); transition: width 0.4s ease;"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- العمود الأيسر الضيق: خط التغذية الإخباري للتنبيهات الإدارية الحية (Notification Component Feed) -->
            <div class="panel" style="padding: 24px;">
                <h3 style="margin:0 0 20px 0; color:var(--text); border-bottom: 1px solid var(--line); padding-bottom: 12px;">
                    <i class="fa-solid fa-bell" style="color:var(--gold); margin-left:8px;"></i> التنبيهات الإدارية الحية
                </h3>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php if (empty($notificationsList)): ?>
                        <p style="color: var(--muted); text-align: center; font-size: 0.9rem; padding: 10px;">✔ لا توجد تنبيهات جديدة غير مقروءة.</p>
                    <?php else: ?>
                        <?php foreach ($notificationsList as $notif): ?>
                            <div style="padding: 12px; background: linear-gradient(135deg, rgba(214,175,85,0.05), transparent); border-right: 3px solid var(--gold); border-radius: 4px 12px 12px 4px; border-bottom: 1px solid var(--line);">
                                <strong style="display: block; color: var(--text); font-size: 0.9rem; margin-bottom: 4px;"><?php echo htmlspecialchars($notif['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <p style="margin: 0; color: var(--muted); font-size: 0.85rem; line-height: 1.4;"><?php echo htmlspecialchars($notif['message'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <small class="muted" style="display: block; text-align: left; font-size: 0.75rem; margin-top: 4px;"><i class="fa-regular fa-clock"></i> <?php echo date('H:i', strtotime($notif['created_at'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- ====================================================================
     نافذة إضافة مشروع منبثقة مع تفعيل حماية النموذج (Secure Creation Modal)
     ==================================================================== -->
<div id="projectModal" class="modal-overlay hidden">
    <div class="modal-card">
        <div class="modal-header">
            <h3 style="margin:0; color:var(--text); font-size:1.3rem;">تثبيت مشروع استراتيجي جديد</h3>
            <button type="button" id="closeModalBtn" class="icon-btn">&times;</button>
        </div>
        
        <form id="addProjectForm" class="project-form" method="POST" action="api/add_project.php">
            <div style="margin-bottom: 16px;">
                <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">عنوان المشروع البرمجي</label>
                <input name="title" type="text" placeholder="مثال: منصة التواصل التعليمية..." style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:12px; color:var(--text);" required>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">الجهة المستفيدة (العميل)</label>
                <input name="client" type="text" placeholder="اسم الشركة أو العميل المستهدف..." style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:12px; color:var(--text);" required>
            </div>
            
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">المرحلة الإستراتيجية</label>
                    <select name="phase" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:12px; color:var(--text);">
                        <option value="المرحلة الأولى (تحليل والنماذج)">المرحلة الأولى (تحليل والنماذج)</option>
                        <option value="المرحلة الثانية (هندسة وتصميم)">المرحلة الثانية (هندسة وتصميم)</option>
                        <option value="المرحلة الثالثة (التنفيذ البرمجي)">المرحلة الثالثة (التنفيذ البرمجي)</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">نسبة الإنجاز المبدئية</label>
                    <input name="progress" type="number" min="0" max="100" step="5" value="0" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:12px; color:var(--text);">
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display:block; margin-bottom:6px; color:var(--text); font-size:0.9rem;">الوزن النسبي للمشروع (1-10)</label>
                <input name="weight" type="number" min="1" max="10" step="0.1" value="5" style="width:100%; padding:12px; background:var(--panel-2); border:1px solid var(--line); border-radius:12px; color:var(--text);">
            </div>

            <!-- مساحة مخصصة لعرض ردود الأخطاء أو التنبيهات المنبثقة من خادم الـ API -->
            <p id="projectFormFeedback" class="form-feedback" aria-live="polite" style="margin:0 0 16px 0; font-size:0.9rem; color:var(--info); font-weight:700;"></p>

            <div style="display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" id="cancelProjectBtn" class="ghost-btn" style="background:transparent; border:1px solid var(--line); color:var(--muted);">إلغاء الأمر</button>
                <button type="submit" class="primary-btn">حفظ وتثبيت البيانات</button>
            </div>
        </form>
    </div>
</div>

<!-- موديول التحكم الحركي والأمان البرمجي عبر الجافاسكريبت (Frontend Controller) -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal     = document.getElementById('projectModal');
        const openBtn   = document.getElementById('openAddProjectBtn');
        const closeBtn  = document.getElementById('closeModalBtn');
        const cancelBtn = document.getElementById('cancelProjectBtn');
        const form      = document.getElementById('addProjectForm');
        const feedback  = document.getElementById('projectFormFeedback');

        if(openBtn) openBtn.onclick = () => { modal.classList.remove('hidden'); feedback.innerText = ''; };
        if(closeBtn) closeBtn.onclick = () => modal.classList.add('hidden');
        if(cancelBtn) cancelBtn.onclick = () => modal.classList.add('hidden');

        form.onsubmit = async (e) => {
            e.preventDefault(); 
            feedback.style.color = "var(--gold)";
            feedback.innerText = "جاري الحفظ والمزامنة مع قاعدة البيانات...";

            const formData = new FormData(form);
            
            // قراءة توكن الحماية الحية المحقون في الترويسة العليا للمستند للتصدي لهجمات الـ CSRF
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    feedback.style.color = "var(--success)";
                    feedback.innerText = "✔ " + result.message;
                    
                    setTimeout(() => {
                        modal.classList.add('hidden');
                        window.location.reload(); 
                    }, 1200);
                } else {
                    feedback.style.color = "var(--danger)";
                    feedback.innerText = "❌ " + result.message;
                }
            } catch (error) {
                feedback.style.color = "var(--danger)";
                feedback.innerText = "❌ فشل الاتصال بخادم الـ API للـ Backend أو الجلسة انتهت.";
            }
        };
    });
</script>
</body>
</html>
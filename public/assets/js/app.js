import { SecureAPI } from './core/api.js';
import { SummaryComponent } from './components/summary.js';

class DashboardApp {
    constructor() {
        this.projectsContainer = document.getElementById('projectsContainer');
        this.notificationsContainer = document.getElementById('notificationsContainer');
        this.profileNameEl = document.getElementById('user-profile-name');
        this.addProjectForm = document.getElementById('addProjectForm');
    }

    async init() {
        await this.syncData();
        this.setupForm();
        setInterval(() => this.syncData(), 60000); // التحديث التلقائي الصامت الذكي
    }

    async syncData() {
        try {
            const data = await SecureAPI.request('/api/dashboard.php', 'GET');
            if (!data) return;

            if (this.profileNameEl && data.user) this.profileNameEl.textContent = data.user.name;
            if (data.metrics) SummaryComponent.update(data.metrics);
            if (data.projects) this.renderProjects(data.projects);
            if (data.notifications) this.renderNotifications(data.notifications);
        } catch (err) {
            console.error("[SYNC CRASH]:", err);
        }
    }

    renderProjects(projects) {
        if (!this.projectsContainer) return;
        if (projects.length === 0) {
            this.projectsContainer.innerHTML = '<p class="muted" style="text-align:center; padding:20px;">لا توجد مشاريع حالية.</p>';
            return;
        }
        this.projectsContainer.innerHTML = projects.map(p => `
            <div style="padding:16px; background:rgba(255,255,255,0.01); border:1px solid var(--line); border-radius:12px; border-right:4px solid var(--gold);">
                <h4 style="margin:0; color:var(--text);">${p.title}</h4>
                <small class="muted">العميل: ${p.client}</small>
                <div style="margin-top:10px; background:rgba(255,255,255,0.05); height:6px; border-radius:99px; overflow:hidden;">
                    <div style="width:${p.progress_percentage}%; height:100%; background:var(--gold);"></div>
                </div>
            </div>
        `).join('');
    }

    renderNotifications(notifications) {
        if (!this.notificationsContainer) return;
        if (notifications.length === 0) {
            this.notificationsContainer.innerHTML = '<p class="muted" style="text-align:center; font-size:0.85rem;">لا توجد تنبيهات.</p>';
            return;
        }
        this.notificationsContainer.innerHTML = notifications.map(n => `
            <div style="padding:10px; background:rgba(255,255,255,0.02); border:1px solid var(--line); border-radius:8px; font-size:0.85rem;">
                <strong style="color:var(--gold); display:block;">${n.title}</strong>
                <span class="muted">${n.message}</span>
            </div>
        `).join('');
    }

    setupForm() {
        if (!this.addProjectForm) return;
        this.addProjectForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const feedback = document.getElementById('projectFormFeedback');
            if (feedback) feedback.textContent = 'جاري الحفظ والتوثيق الآمن...';
            
            try {
                const response = await SecureAPI.request('/api/add_project.php', 'POST', new FormData(this.addProjectForm));
                if (response && response.status === 'success') {
                    if (feedback) feedback.textContent = 'تم إطلاق وتثبيت المشروع بنجاح!';
                    this.addProjectForm.reset();
                    setTimeout(() => {
                        document.getElementById('projectModal').classList.add('hidden');
                        if (feedback) feedback.textContent = '';
                        this.syncData();
                    }, 1500);
                } else {
                    if (feedback) feedback.textContent = response.message || 'فشل الإجراء.';
                }
            } catch (err) {
                if (feedback) feedback.textContent = 'خطأ اتصال حرج بالسيرفر الخلفي.';
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => { new DashboardApp().init(); });
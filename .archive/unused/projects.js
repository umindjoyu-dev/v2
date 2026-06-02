// public/assets/js/components/projects.js

export class ProjectsComponent {
    /**
     * بناء شبكة المشاريع ديناميكياً بناءً على كلاسات components.css المرفوعة
     * @param {Array} projects 
     * @param {HTMLElement} container 
     */
    static render(projects, container) {
        if (!container) return;
        
        if (!projects || projects.length === 0) {
            container.innerHTML = `
                <div style="padding: 40px; text-align: center; color: var(--muted);">
                    <i class="fa-solid fa-folder-open" style="font-size: 2rem; display: block; margin-bottom: 12px;"></i>
                    لا توجد مشاريع مسجلة حالياً في النظام. استخدم زر الإضافة بالأعلى لإطلاق أول مشروع.
                </div>
            `;
            return;
        }

        container.innerHTML = projects.map(project => {
            // تحديد لون الحافة بناءً على حالة المشروع الاحترافية
            let statusColor = 'var(--warning)';
            if (project.status === 'completed') statusColor = 'var(--success)';
            if (project.status === 'planning') statusColor = 'var(--info)';

            return `
                <div class="panel" style="padding: 18px; border-right: 4px solid ${statusColor}; transition: transform 0.2s;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div>
                            <h4 style="margin: 0; font-size: 1.1rem; color: var(--text);">${project.title}</h4>
                            <small class="muted">الجهة المستفيدة: ${project.client || 'غير محدد'}</small>
                        </div>
                        <span style="font-size: 0.8rem; padding: 4px 10px; background: rgba(255,255,255,0.04); border-radius: 999px; color: ${statusColor};">
                            ${project.status_label || project.status}
                        </span>
                    </div>
                    
                    <div style="margin-top: 14px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 4px;">
                            <span class="muted">معدل التنفيذ</span>
                            <span style="color: var(--gold); font-weight: 700;">${parseFloat(project.progress_percentage).toFixed(0)}%</span>
                        </div>
                        <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.06); border-radius: 999px; overflow: hidden;">
                            <div style="width: ${project.progress_percentage}%; height: 100%; background: var(--gold); border-radius: 999px;"></div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
}
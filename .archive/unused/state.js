// public/assets/js/core/state.js

export const AppState = {
    // الحالة الحية للتطبيق
    store: {
        summary: {
            total_projects: 0,
            active_projects: 0,
            completed_projects: 0,
            completion_rate: 0
        },
        projects: [],
        notifications: [],
        user: { name: 'جاري التحميل...', role: 'team_member' }
    },

    // البيانات الاحتياطية الاستراتيجية (Fallback) لضمان استقرار العرض
    fallback: {
        summary: { total_projects: 1, active_projects: 1, completed_projects: 0, completion_rate: 0 },
        projects: [{
            id: 1,
            title: "مشروع البوابة الذهبية (وضع احتياطي)",
            description: "الجهة/العميل: النظام الداخلي | تعذر الاتصال اللحظي بخادم البيانات.",
            status: "active",
            progress_percentage: 45
        }],
        notifications: [{ id: 1, title: "تنبيه النظام", message: "أنت تعمل حالياً بالوضع الاحتياطي التلقائي.", type: "system_update" }],
        user: { name: "مستكشف البوابة", role: "team_member" }
    },

    set(newData) {
        this.store = { ...this.store, ...newData };
    },

    get() {
        return this.store;
    }
};